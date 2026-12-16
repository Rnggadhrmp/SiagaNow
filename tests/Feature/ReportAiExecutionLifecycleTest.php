<?php

namespace Tests\Feature;

use App\Jobs\AnalyzeReportEvidence;
use App\Models\DisasterReport;
use App\Models\ReportAiAnalysis;
use App\Models\User;
use App\Services\ReportAnalysisBudget;
use App\Services\YoloReportAnalysisService;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Queue\CallQueuedHandler;
use Illuminate\Queue\TimeoutExceededException;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ReportAiExecutionLifecycleTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->travelTo(Carbon::parse('2026-01-01T00:00:00Z'));
        Storage::fake('local');
        config([
            'services.yolo_reports.enabled' => true,
            'services.yolo_reports.url' => 'https://ai.example.test/analyze',
            'services.yolo_reports.token' => 'synthetic-only',
        ]);
    }

    public function test_five_supported_images_fit_within_worker_timeout(): void
    {
        $report = $this->report(['a.jpg', 'b.jpeg', 'c.png', 'd.webp', 'e.JPG']);
        $timeouts = [];
        Http::fake(function ($request, $options) use (&$timeouts) {
            $timeouts[] = $options['timeout'];

            return Http::response(['model' => ['name' => 'fixture', 'version' => 'v1'], 'detections' => []]);
        });

        $job = new AnalyzeReportEvidence($report->id);
        $job->handle(app(YoloReportAnalysisService::class));
        $this->record('budget', $report, ['timeouts' => $timeouts, 'job_timeout' => $job->timeout]);
        $this->assertCount(5, $timeouts);
        $this->assertLessThan($job->timeout, array_sum($timeouts));
        $this->assertSame([20, 20, 20, 20, 20], $timeouts);
        $this->assertSame([0, 1, 2, 3, 4], $report->aiAnalysis()->sole()->source_evidence_indices);
        $this->assertSame([], $report->aiAnalysis()->sole()->detections);
    }

    public function test_nested_duplicate_and_existing_processing_do_not_reclaim(): void
    {
        $report = $this->report(['a.jpg']);
        $calls = 0;
        $service = app(YoloReportAnalysisService::class);
        Http::fake(function () use (&$calls, $report, $service) {
            if (++$calls === 1) {
                (new AnalyzeReportEvidence($report->id))->handle($service);
            }

            return Http::response(['model' => ['name' => 'fixture', 'version' => 'v1'], 'detections' => []]);
        });
        (new AnalyzeReportEvidence($report->id))->handle($service);
        $this->record('duplicates', $report, ['calls' => $calls]);

        $report->aiAnalysis()->update(['status' => 'processing', 'started_at' => now()->subHours(2)]);
        (new AnalyzeReportEvidence($report->id))->handle($service);
        $this->record('stale_processing', $report, ['calls' => $calls]);

        $this->assertSame(1, $calls);
        $this->assertSame('processing', $report->aiAnalysis()->sole()->status);
    }

    public function test_single_supported_image_keeps_its_original_index_and_validated_detections(): void
    {
        $report = $this->report(['clip.mp4', 'a.png', 'clip.webm']);
        Http::fake(['ai.example.test/*' => Http::response([
            'model' => ['name' => 'fixture', 'version' => '1'],
            'detections' => [['class_name' => 'fixture', 'confidence' => 0.8,
                'bbox' => ['x' => 0, 'y' => 0, 'width' => 0.3, 'height' => 0.4]]],
        ])]);

        (new AnalyzeReportEvidence($report->id))->handle(app(YoloReportAnalysisService::class));
        Http::assertSentCount(1);
        $state = $report->aiAnalysis()->sole();
        $this->assertSame('completed', $state->status);
        $this->assertSame('fixture', $state->model_name);
        $this->assertSame('1', $state->model_version);
        $this->assertSame([1], $state->source_evidence_indices);
        $this->assertSame(1, $state->detections[0]['evidence_index']);
        $this->assertSame(0.8, $state->detections[0]['confidence']);
        $this->assertSame('2026-01-01T00:00:00+00:00', $state->analyzed_at->toIso8601String());
        Storage::disk('local')->assertExists('clip.mp4');
    }

    public function test_remaining_budget_caps_http_and_stops_before_third_image(): void
    {
        $report = $this->report(['a.jpg', 'b.jpg', 'c.jpg']);
        $elapsed = 0;
        $trace = [];
        $budget = new ReportAnalysisBudget(static function () use (&$elapsed): int {
            return $elapsed * 1_000_000_000;
        });
        Http::fake(function ($request, $options) use (&$elapsed, &$trace) {
            $trace[] = ['elapsed' => $elapsed, 'timeout' => $options['timeout'], 'connect' => $options['connect_timeout']];
            $elapsed += count($trace) === 1 ? 95 : 14;

            return Http::response(['model' => ['name' => 'fixture', 'version' => 'v1'], 'detections' => []]);
        });

        (new AnalyzeReportEvidence($report->id))->handle(app(YoloReportAnalysisService::class), $budget);
        $this->assertSame([
            ['elapsed' => 0, 'timeout' => 20, 'connect' => 5],
            ['elapsed' => 95, 'timeout' => 15, 'connect' => 5],
        ], $trace);
        Http::assertSentCount(2);
        $this->assertFailedAnalysis($report, 'analysis_budget_exhausted');
        $this->record('budget_exhausted', $report, ['trace' => $trace, 'end_elapsed' => $elapsed, 'calls' => count($trace)]);
    }

    public function test_invalid_response_after_first_valid_image_publishes_no_partial_result(): void
    {
        $report = $this->report(['a.jpg', 'b.jpg']);
        Http::fake(['ai.example.test/*' => Http::sequence()->push(['model' => ['name' => 'fixture', 'version' => 'v1'], 'detections' => []])->push(['unexpected' => true])]);

        (new AnalyzeReportEvidence($report->id))->handle(app(YoloReportAnalysisService::class));
        Http::assertSentCount(2);
        $this->assertFailedAnalysis($report, 'invalid_yolo_response');
        $this->record('invalid_after_first', $report, ['calls' => 2]);
    }

    public function test_database_queue_retries_transient_failure_then_completes(): void
    {
        $report = $this->report(['a.jpg']);
        Http::fake(['ai.example.test/*' => Http::sequence()->pushStatus(503)->push(['model' => ['name' => 'fixture', 'version' => 'v1'], 'detections' => []])]);
        Queue::connection('database')->push(new AnalyzeReportEvidence($report->id), '', 'ai');

        $this->runDatabaseWorker();
        $first = $report->aiAnalysis()->sole();
        $this->assertSame('pending', $first->status);
        $this->assertStringStartsWith(ReportAiAnalysis::CLAIM_PREFIX, $first->error_code);
        $this->assertNull($first->analyzed_at);
        $this->record('retry_pending', $report, ['calls' => 1]);
        $this->assertDatabaseHas('jobs', ['queue' => 'ai', 'attempts' => 1, 'reserved_at' => null]);

        $this->travel(2)->seconds();
        $this->runDatabaseWorker();
        $second = $report->aiAnalysis()->sole();
        $this->assertSame('completed', $second->status);
        $this->assertNull($second->error_code);
        $this->assertTrue($second->started_at->gt($first->started_at));
        $this->assertSame($second->started_at->toIso8601String(), $second->analyzed_at->toIso8601String());
        $this->assertDatabaseCount('jobs', 0);
        Http::assertSentCount(2);
        $this->record('retry_completed', $report, ['calls' => 2]);
    }

    public function test_database_queue_exhaustion_preserves_evidence_and_stores_safe_failure(): void
    {
        $report = $this->report(['a.jpg']);
        $requests = 0;
        Http::fake(function () use (&$requests) {
            if (++$requests === 1) {
                throw new ConnectionException('synthetic private connection detail');
            }

            return Http::response(['private' => 'provider-body-canary'], 408);
        });
        Queue::connection('database')->push(new AnalyzeReportEvidence($report->id), '', 'ai');

        $this->runDatabaseWorker();
        $this->assertSame('pending', $report->aiAnalysis()->sole()->status);
        $this->runDatabaseWorker();
        $this->assertSame(2, $requests);
        $this->assertFailedAnalysis($report, 'yolo_service_error');
        $this->assertDatabaseCount('jobs', 0);
        $this->assertDatabaseCount('failed_jobs', 1);
        $logged = DB::table('failed_jobs')->value('exception');
        $this->assertStringNotContainsString('synthetic private connection detail', $logged);
        $this->assertStringNotContainsString('provider-body-canary', $logged);
        Storage::disk('local')->assertExists('a.jpg');
        $this->record('attempts_exhausted', $report, ['calls' => $requests]);
    }

    public function test_final_persistence_failure_can_retry_without_exposing_query_details(): void
    {
        $report = $this->report(['a.jpg']);
        Http::fake(['ai.example.test/*' => Http::response(['model' => ['name' => 'fixture', 'version' => 'v1'], 'detections' => []])]);
        $failedOnce = false;
        DB::connection()->beforeExecuting(function (string $query, array $bindings) use (&$failedOnce): void {
            if (! $failedOnce && str_contains($query, 'report_ai_analyses') && in_array('completed', $bindings, true)) {
                $failedOnce = true;
                throw new QueryException('sqlite', 'synthetic persistence SQL', ['synthetic bindings'],
                    new \PDOException('synthetic persistence detail'));
            }
        });
        Queue::connection('database')->push(new AnalyzeReportEvidence($report->id), '', 'ai');
        $this->runDatabaseWorker();
        $this->assertTrue($failedOnce);
        $this->assertSame('pending', $report->aiAnalysis()->sole()->status);
        $this->assertNull($report->aiAnalysis()->sole()->detections);

        $this->runDatabaseWorker();
        $this->assertSame('completed', $report->aiAnalysis()->sole()->status);
        $this->assertSame([0], $report->aiAnalysis()->sole()->source_evidence_indices);
        Http::assertSentCount(2);
        $this->record('persistence_retry', $report, ['calls' => 2]);
    }

    public function test_serialized_timeout_callback_owns_only_its_current_delivery(): void
    {
        // Laravel rolls back the DB failed-job connection on a timeout. Preserve this test's enclosing transaction.
        config(['queue.failed.driver' => 'null']);
        $report = $this->report(['a.jpg']);
        $queue = Queue::connection('database');
        $queue->push(new AnalyzeReportEvidence($report->id), '', 'ai');
        $delivery = $queue->pop('ai');
        $timeout = TimeoutExceededException::forJob($delivery);
        Http::fake(function () use ($delivery, $timeout) {
            $delivery->fail($timeout);

            return Http::response(['model' => ['name' => 'fixture', 'version' => 'v1'], 'detections' => []]);
        });

        $delivery->fire();
        $this->assertFailedAnalysis($report, 'analysis_worker_timeout');
        $this->record('terminal_callback', $report, ['calls' => 1]);
    }

    public function test_stale_worker_and_callback_cannot_overwrite_newer_worker(): void
    {
        $report = $this->report(['a.jpg']);
        $queue = Queue::connection('database');
        $queue->push(new AnalyzeReportEvidence($report->id), '', 'ai');
        $old = $queue->pop('ai');
        $calls = 0;
        Http::fake(function () use (&$calls, $report, $old) {
            if (++$calls === 1) {
                // Reproduce a retry release followed by a second claimant at the same wall-clock second.
                $report->aiAnalysis()->update(['status' => 'pending']);
                (new AnalyzeReportEvidence($report->id))->handle(app(YoloReportAnalysisService::class));

                return Http::response(['detections' => [], 'model' => ['name' => 'old worker', 'version' => 'v1']]);
            }

            $payload = $old->payload();
            app(CallQueuedHandler::class)->failed($payload['data'], TimeoutExceededException::forJob($old), $payload['uuid'], $old);
            $this->assertSame('processing', $report->aiAnalysis()->sole()->status);

            return Http::response(['detections' => [], 'model' => ['name' => 'new worker', 'version' => 'v1']]);
        });

        $old->fire();
        $this->assertSame(2, $calls);
        $this->assertSame('completed', $report->aiAnalysis()->sole()->status);
        $this->assertSame('new worker', $report->aiAnalysis()->sole()->model_name);
        $this->record('stale_worker', $report, ['calls' => $calls]);
    }

    public function test_reconciliation_is_bounded_and_protects_completed_verified_and_unowned_rows(): void
    {
        $cohort = $this->report(['a.jpg']);
        $old = now()->subMinutes(11);
        $claim = ReportAiAnalysis::CLAIM_PREFIX.'fixture';
        $cohort->aiAnalysis()->update(['status' => 'processing', 'started_at' => $old, 'error_code' => $claim]);
        $legacy = $this->report([]);
        $legacy->aiAnalysis()->update(['status' => 'processing', 'started_at' => $old]);
        $verified = $this->report([]);
        $verified->aiAnalysis()->update([
            'status' => 'completed', 'started_at' => $old, 'verification_status' => 'verified',
            'verification_notes' => 'fixture note',
        ]);
        $recent = $this->report([]);
        $recent->aiAnalysis()->update(['status' => 'processing', 'started_at' => now()->subMinutes(9), 'error_code' => $claim]);
        $retry = $this->report([]);
        $retry->aiAnalysis()->update(['status' => 'pending', 'started_at' => $old, 'error_code' => $claim]);
        $fillReports = [];
        for ($i = 0; $i < 99; $i++) {
            $copy = $cohort->replicate();
            $copy->save();
            $fillReports[] = [
                'disaster_report_id' => $copy->id, 'status' => 'processing', 'started_at' => $old,
                'verification_status' => 'pending', 'error_code' => $claim,
            ];
        }
        ReportAiAnalysis::insert($fillReports);

        $this->artisan('reports:reconcile-ai-analysis')->expectsOutput('Interrupted report analyses marked failed: 100')->assertSuccessful();
        $this->assertDatabaseCount('jobs', 0);
        $this->assertFailedAnalysis($cohort, 'analysis_worker_interrupted');
        $this->assertFailedAnalysis($retry, 'analysis_worker_interrupted');
        $this->assertSame(1, ReportAiAnalysis::reconcileInterrupted());
        $this->assertSame('processing', $legacy->aiAnalysis()->sole()->status);
        $this->assertSame('processing', $recent->aiAnalysis()->sole()->status);
        $this->assertSame('fixture note', $verified->aiAnalysis()->sole()->verification_notes);
        $this->record('reconciled', $cohort, ['batch' => 100, 'following_batch' => 1]);
    }

    public function test_no_image_missing_configuration_and_deleted_records_do_not_call_provider(): void
    {
        Http::fake();
        $service = app(YoloReportAnalysisService::class);
        $video = $this->report(['clip.webm']);
        (new AnalyzeReportEvidence($video->id))->handle($service);
        $this->assertFailedAnalysis($video, 'no_supported_image');

        $missingConfig = $this->report(['a.jpg']);
        config(['services.yolo_reports.enabled' => false]);
        (new AnalyzeReportEvidence($missingConfig->id))->handle($service);
        $this->assertFailedAnalysis($missingConfig, 'yolo_service_not_configured');

        $deleted = $this->report(['a.jpg']);
        $deletedId = $deleted->id;
        $deleted->aiAnalysis()->delete();
        (new AnalyzeReportEvidence($deletedId))->handle($service);
        $this->assertFalse($deleted->aiAnalysis()->exists());
        $deleted->delete();
        (new AnalyzeReportEvidence($deletedId))->handle($service);
        Http::assertNothingSent();
    }

    public function test_duplicate_job_leaves_already_verified_result_untouched(): void
    {
        Http::fake();
        $report = $this->report(['a.jpg']);
        $report->aiAnalysis()->update([
            'status' => 'completed', 'verification_status' => 'verified', 'verification_notes' => 'fixture note',
        ]);
        $expected = $report->aiAnalysis()->sole()->getAttributes();

        (new AnalyzeReportEvidence($report->id))->handle(app(YoloReportAnalysisService::class));
        $this->assertSame($expected, $report->aiAnalysis()->sole()->getAttributes());
        Http::assertNothingSent();
    }

    private function runDatabaseWorker(): void
    {
        $this->artisan('queue:work', [
            'connection' => 'database', '--queue' => 'ai', '--once' => true, '--sleep' => 0,
            '--timeout' => 150, '--tries' => 2,
        ])->assertSuccessful();
    }

    private function assertFailedAnalysis(DisasterReport $report, string $code): void
    {
        $state = $report->aiAnalysis()->sole();
        $this->assertSame('failed', $state->status);
        $this->assertSame($code, $state->error_code);
        $this->assertNotNull($state->analyzed_at);
        $this->assertNull($state->detections);
        $this->assertNull($state->source_evidence_indices);
    }

    private function report(array $paths): DisasterReport
    {
        foreach ($paths as $path) {
            Storage::disk('local')->put($path, 'synthetic evidence bytes');
        }
        $report = DisasterReport::create([
            'user_id' => User::factory()->create()->id,
            'title' => 'Synthetic report',
            'latitude' => -1,
            'longitude' => 100,
            'event_type' => 'banjir',
            'occurred_at' => now(),
            'damage_level' => 'ringan',
            'description' => 'Synthetic fixture',
            'evidence_paths' => $paths,
        ]);
        $report->aiAnalysis()->create();

        return $report;
    }

    private function record(string $fixture, DisasterReport $report, array $extra): void
    {
        if ($path = getenv('IMP_AI_EVIDENCE')) {
            $row = $report->aiAnalysis()->sole();
            file_put_contents($path, json_encode([
                'fixture' => $fixture, 'status' => $row->status, 'indices' => $row->source_evidence_indices,
                'error_code' => $row->status === 'failed' ? $row->error_code : null,
                'started_at' => $row->started_at?->toIso8601String(), 'analyzed_at' => $row->analyzed_at?->toIso8601String(),
            ] + $extra)."\n", FILE_APPEND | LOCK_EX);
        }
    }
}
