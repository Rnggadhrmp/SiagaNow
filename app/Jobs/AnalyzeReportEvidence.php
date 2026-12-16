<?php

namespace App\Jobs;

use App\Models\DisasterReport;
use App\Models\ReportAiAnalysis;
use App\Services\ReportAnalysisBudget;
use App\Services\YoloReportAnalysisService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\RequestException;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\Jobs\SqsJob;
use Illuminate\Queue\Jobs\SyncJob;
use Illuminate\Queue\SerializesModels;
use Illuminate\Queue\TimeoutExceededException;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use RuntimeException;
use Throwable;

class AnalyzeReportEvidence implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 2;
    public int $timeout = 150;
    public bool $failOnTimeout = true;

    public function __construct(public int $reportId)
    {
        $this->onQueue('ai');
    }

    public function handle(YoloReportAnalysisService $service, ?ReportAnalysisBudget $budget = null): void
    {
        $budget ??= new ReportAnalysisBudget;
        $claim = $this->deliveryClaim() ?? ReportAiAnalysis::CLAIM_PREFIX.Str::uuid();
        try {
            $this->runAnalysis($service, $budget, $claim);
        } catch (QueryException) {
            $this->recoverFailedPersistence($claim);
            throw new RuntimeException('analysis_database_error');
        }
    }

    private function runAnalysis(YoloReportAnalysisService $service, ReportAnalysisBudget $budget, string $claim): void
    {
        $report = DisasterReport::query()->useWritePdo()->find($this->reportId);
        if ($report === null) {
            return;
        }

        if ($this->unverified()->where('status', 'pending')->update([
            'status' => 'processing', 'started_at' => now(), 'analyzed_at' => null, 'error_code' => $claim,
        ]) !== 1) {
            return;
        }

        try {
            $result = $this->analyzeImages($report, $service, $budget);
        } catch (Throwable $exception) {
            $this->handleExecutionFailure($claim, $exception);

            return;
        }

        $this->owned($claim)->where('status', 'processing')->update([
            'status' => 'completed', ...$result, 'error_code' => null, 'analyzed_at' => now(),
        ]);
    }

    public function failed(Throwable $exception): void
    {
        // A failed callback gets a new command instance with the original queue delivery.
        $claim = $this->deliveryClaim();
        if ($claim !== null) {
            try {
                $this->markFailed($claim, $exception instanceof TimeoutExceededException
                    ? 'analysis_worker_timeout'
                    : 'analysis_job_failed');
            } catch (QueryException) {
                Log::warning('Report analysis failure state could not be persisted');
            }
        }
    }

    private function analyzeImages(DisasterReport $report, YoloReportAnalysisService $service, ReportAnalysisBudget $budget): array
    {
        if (! $service->isConfigured()) {
            throw new RuntimeException('yolo_service_not_configured');
        }

        $merged = [];
        $indices = [];
        $expectedModel = null;
        foreach ($report->evidence_paths ?? [] as $index => $path) {
            if (! is_string($path) || ! preg_match('/\.(jpe?g|png|webp)$/i', $path)) {
                continue;
            }

            $budget->ensureWorkTimeRemains();
            $result = $service->analyze($report->id, $index, $path, $budget);
            $budget->ensureWorkTimeRemains();
            $model = [$result['model_name'], $result['model_version']];
            if ($expectedModel !== null && $model !== $expectedModel) {
                throw new RuntimeException('analysis_model_mismatch');
            }
            $expectedModel ??= $model;
            foreach ($result['detections'] as $detection) {
                $merged[] = $detection + ['evidence_index' => $index];
            }
            $indices[] = $index;
        }
        if ($indices === []) {
            throw new RuntimeException('no_supported_image');
        }

        $result = [
            'model_name' => $expectedModel[0],
            'model_version' => $expectedModel[1],
            'detections' => json_encode($merged, JSON_THROW_ON_ERROR),
            'source_evidence_indices' => json_encode($indices, JSON_THROW_ON_ERROR),
        ];
        $budget->ensureWorkTimeRemains();

        return $result;
    }

    private function handleExecutionFailure(string $claim, Throwable $exception): void
    {
        $async = $this->isAsyncDelivery();
        $providerStatus = $exception instanceof RequestException ? $exception->response->status() : null;
        $transient = $exception instanceof ConnectionException
            || ($providerStatus !== null && ($providerStatus >= 500 || in_array($providerStatus, [408, 429], true)));
        if ($async && $transient && $this->attempts() < $this->tries) {
            if ($this->owned($claim)->where('status', 'processing')->update(['status' => 'pending']) === 1) {
                // Release the claim for the next delivery while retaining its fence for terminal recovery.
                throw new RuntimeException('yolo_service_error');
            }

            return;
        }

        $code = match (true) {
            $exception instanceof ConnectionException, $exception instanceof RequestException => 'yolo_service_error',
            $exception instanceof RuntimeException && in_array($exception->getMessage(), [
                'yolo_service_not_configured', 'evidence_missing', 'no_supported_image',
                'analysis_budget_exhausted', 'invalid_yolo_response', 'invalid_yolo_detection',
                'analysis_model_metadata_invalid', 'analysis_model_mismatch',
            ], true) => $exception->getMessage(),
            default => 'analysis_internal_error',
        };
        if ($this->markFailed($claim, $code) && $async && $transient) {
            $this->fail(new RuntimeException($code));
        }
    }

    private function recoverFailedPersistence(string $claim): void
    {
        try {
            if ($this->isAsyncDelivery() && $this->attempts() < $this->tries) {
                $this->owned($claim)->where('status', 'processing')->update(['status' => 'pending']);
            } else {
                $this->markFailed($claim, 'analysis_database_error');
            }
        } catch (QueryException) {
            Log::warning('Report analysis failure state could not be persisted');
        }
    }

    private function isAsyncDelivery(): bool
    {
        return $this->job !== null && ! ($this->job instanceof SyncJob);
    }

    private function markFailed(string $claim, string $code): bool
    {
        $changed = $this->owned($claim)->update([
            'status' => 'failed', 'error_code' => $code, 'analyzed_at' => now(),
        ]) === 1;
        if ($changed) {
            Log::warning('Report evidence analysis failed', ['reason' => $code]);
        }

        return $changed;
    }

    private function unverified(): Builder
    {
        return ReportAiAnalysis::query()
            ->where('disaster_report_id', $this->reportId)
            ->where('verification_status', 'pending');
    }

    private function owned(string $claim): Builder
    {
        return $this->unverified()->whereIn('status', ['processing', 'pending'])->where('error_code', $claim);
    }

    private function deliveryClaim(): ?string
    {
        $uuid = $this->job?->uuid();
        if ($uuid === null || $uuid === '') {
            return null;
        }

        // SQS carries a receipt handle unique to this receive, independently of its approximate attempt count.
        $delivery = $this->job instanceof SqsJob
            ? $this->job->getSqsJob()['ReceiptHandle']
            : $this->attempts();

        return ReportAiAnalysis::CLAIM_PREFIX.hash('sha256', $uuid.':'.$delivery);
    }
}
