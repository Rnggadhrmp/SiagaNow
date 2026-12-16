<?php

namespace App\Services;

use App\Jobs\AnalyzeReportEvidence;
use App\Models\DisasterReport;
use Illuminate\Contracts\Bus\Dispatcher;
use Illuminate\Support\Facades\Log;
use Throwable;

final class ReportAnalysisPreparation
{
    public const UNAVAILABLE = [
        'status' => 'pending',
        'verification_status' => 'pending',
        'service_status' => 'unavailable',
        'preparation_status' => 'configuration_unavailable',
    ];

    public function prepare(DisasterReport $report, array $paths): array
    {
        try {
            $configured = app(YoloReportAnalysisService::class)->isConfigured();
        } catch (Throwable) {
            $this->diagnostic('configuration_unavailable');

            return $this->withCurrentStatus($report, self::UNAVAILABLE);
        }

        $preparation = $configured
            ? $this->prepareConfiguredAnalysis($report, $paths)
            : 'not_configured';

        return $this->withCurrentStatus($report, [
            'status' => 'pending',
            'verification_status' => 'pending',
            'service_status' => $configured ? 'configured' : 'not_configured',
            'preparation_status' => $preparation,
        ]);
    }

    private function prepareConfiguredAnalysis(DisasterReport $report, array $paths): string
    {
        if (!collect($paths)->contains(fn ($path) => preg_match('/\.(jpe?g|png|webp)$/i', $path))) {
            try {
                $report->aiAnalysis()->where('status', 'pending')->update([
                    'status' => 'failed', 'error_code' => 'no_supported_image', 'analyzed_at' => now(),
                ]);

                return 'no_supported_image';
            } catch (Throwable) {
                $this->diagnostic('status_update_failed');

                return 'status_update_failed';
            }
        }

        try {
            $dispatcher = app(Dispatcher::class);
        } catch (Throwable) {
            $this->diagnostic('dispatch_rejected');

            return 'dispatch_rejected';
        }

        try {
            // This method runs in the application's after-commit callback.
            if ($dispatcher->dispatch(new AnalyzeReportEvidence($report->id)) !== false) {
                return 'dispatch_attempted';
            }
        } catch (Throwable) {
            $this->diagnostic('dispatch_unknown');

            return 'dispatch_unknown';
        }

        $this->diagnostic('dispatch_rejected');

        return 'dispatch_rejected';
    }

    private function withCurrentStatus(DisasterReport $report, array $receipt): array
    {
        try {
            $analysis = $report->aiAnalysis()->useWritePdo()->first(['status', 'verification_status']);
            if ($analysis !== null) {
                $receipt['status'] = $analysis->status;
                $receipt['verification_status'] = $analysis->verification_status;
            }
        } catch (Throwable) {
            $this->diagnostic('analysis_status_unavailable');
        }

        return $receipt;
    }

    private function diagnostic(string $reason): void
    {
        Log::warning('Penyiapan analisis laporan memerlukan perhatian', [
            'stage' => 'post_commit_analysis', 'reason' => $reason,
        ]);
    }
}
