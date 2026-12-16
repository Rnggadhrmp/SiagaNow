<?php

namespace Tests\Feature;

use App\Jobs\AnalyzeReportEvidence;
use App\Models\DisasterReport;
use App\Models\ReportAiAnalysis;
use App\Models\User;
use App\Services\YoloReportAnalysisService;
use Illuminate\Contracts\Bus\Dispatcher;
use Illuminate\Database\Events\TransactionCommitted;
use Illuminate\Foundation\Testing\DatabaseMigrations;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Bus;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Illuminate\Testing\TestResponse;
use Laravel\Sanctum\Sanctum;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class ReportPostCommitReceiptTest extends TestCase
{
    use DatabaseMigrations;

    public function runDatabaseMigrations(): void
    {
        $this->beforeRefreshingDatabase();
        $this->refreshTestDatabase();
        // Each case has its own in-memory database, without a surrounding test transaction.
    }

    protected function beforeRefreshingDatabase(): void
    {
        $this->assertSame('sqlite',DB::connection()->getDriverName());
        $this->assertSame(':memory:',DB::connection()->getDatabaseName());
    }

    public function test_dispatch_exception_after_actual_commit_keeps_201_receipt(): void
    {
        $this->prepareRequest();
        $this->enableAnalysis();
        $attempts = 0;
        $this->mock(Dispatcher::class)->shouldReceive('dispatch')->once()->andReturnUsing(function (AnalyzeReportEvidence $job) use (&$attempts) {
            $this->assertFalse(DB::connection()->getPdo()->inTransaction());
            $this->assertSame(DisasterReport::sole()->id,$job->reportId);
            $attempts++;
            throw new \RuntimeException('private_dispatch_canary');
        });

        $response = $this->postJson('/api/reports',$this->payload());
        $this->record('dispatcher_throw',$response,$attempts);
        $this->assertReceipt($response,'pending')
            ->assertDontSee('private_dispatch_canary');
        $this->assertSame(1,$attempts);
    }

    public function test_committed_observer_exception_cannot_erase_confirmed_receipt(): void
    {
        $this->prepareRequest();
        Bus::fake();
        app('events')->listen(TransactionCommitted::class, function () {
            $this->assertFalse(DB::connection()->getPdo()->inTransaction());
            throw new \RuntimeException('private_observer_canary');
        });
        $response = $this->postJson('/api/reports',$this->payload());
        $this->record('committed_observer_throw',$response,0);
        $this->assertReceipt($response,'pending')
            ->assertDontSee('private_observer_canary');
        Bus::assertNotDispatched(AnalyzeReportEvidence::class);
    }

    public function test_unavailable_configuration_still_saves_and_returns_a_usable_receipt(): void
    {
        $this->prepareRequest();
        Bus::fake();
        $this->mock(YoloReportAnalysisService::class)->shouldReceive('isConfigured')->once()
            ->andThrow(new \RuntimeException('configuration_canary'));
        $response = $this->postJson('/api/reports',$this->payload());
        $this->assertReceipt($response,'pending')->assertDontSee('configuration_canary');
        Bus::assertNotDispatched(AnalyzeReportEvidence::class);
        $this->record('configuration_unavailable',$response,0);
    }

    #[DataProvider('unsupportedMedia')]
    public function test_no_supported_image_returns_receipt_without_dispatch(string $media): void
    {
        $this->prepareRequest();
        $this->enableAnalysis();
        Bus::fake();
        $response = $this->postJson('/api/reports',$this->payload($media));
        $this->assertReceipt($response,'failed');
        $this->assertSame('no_supported_image',ReportAiAnalysis::sole()->error_code);
        Bus::assertNotDispatched(AnalyzeReportEvidence::class);
        $this->record('unsupported_'.$media,$response,0);
    }

    public static function unsupportedMedia(): array
    {
        return [['none'],['video']];
    }

    public function test_explicit_dispatch_rejection_is_separate_from_report_success(): void
    {
        $this->prepareRequest();
        $this->enableAnalysis();
        $this->mock(Dispatcher::class)->shouldReceive('dispatch')->once()->andReturn(false);
        $response = $this->postJson('/api/reports',$this->payload());
        $this->assertReceipt($response,'pending');
        $this->assertSame('pending',ReportAiAnalysis::sole()->status);
        $this->record('dispatch_rejected',$response,1);
    }

    #[DataProvider('workerStates')]
    public function test_ambiguous_dispatch_preserves_known_worker_state(string $status): void
    {
        $this->prepareRequest();
        $this->enableAnalysis();
        $this->mock(Dispatcher::class)->shouldReceive('dispatch')->once()->andReturnUsing(function () use ($status) {
            ReportAiAnalysis::sole()->update(['status'=>$status,'error_code'=>null,'model_name'=>'synthetic-worker']);
            throw new \RuntimeException('simulated post-enqueue connection loss');
        });
        $response = $this->postJson('/api/reports',$this->payload());
        $this->assertReceipt($response,$status);
        $this->assertSame($status,ReportAiAnalysis::sole()->status);
        $this->assertSame('synthetic-worker',ReportAiAnalysis::sole()->model_name);
        $this->record('dispatch_unknown_'.$status,$response,1);
    }

    public static function workerStates(): array
    {
        return [['processing'],['completed']];
    }

    public function test_unsupported_image_does_not_overwrite_an_existing_analysis_result(): void
    {
        $this->prepareRequest();
        $this->enableAnalysis();
        Bus::fake();
        ReportAiAnalysis::created(fn ($row) => $row->update(['status'=>'completed','model_name'=>'synthetic-worker']));
        $response = $this->postJson('/api/reports',$this->payload('video'));
        $this->assertReceipt($response,'completed');
        $this->assertNull(ReportAiAnalysis::sole()->error_code);
        Bus::assertNotDispatched(AnalyzeReportEvidence::class);
        $this->record('unsupported_existing_completed',$response,0);
    }

    public function test_failed_analysis_status_write_does_not_invalidate_receipt(): void
    {
        $this->prepareRequest();
        $this->enableAnalysis();
        Bus::fake();
        DB::unprepared("CREATE TEMP TRIGGER fail_synthetic_analysis_update BEFORE UPDATE ON report_ai_analyses
            BEGIN SELECT RAISE(ABORT, 'private_status_canary'); END");
        $response = $this->postJson('/api/reports',$this->payload('video'));
        $this->assertReceipt($response,'pending')
            ->assertDontSee('private_status_canary');
        Bus::assertNotDispatched(AnalyzeReportEvidence::class);
        $this->record('status_update_failed',$response,0);
    }

    #[DataProvider('syncOutcomes')]
    public function test_sync_worker_runs_after_commit_and_receipt_keeps_actual_state(int $http,string $state,string $preparation): void
    {
        $this->prepareRequest();
        $this->enableAnalysis();
        Http::preventStrayRequests()->fake(function () use ($http) {
            $this->assertFalse(DB::connection()->getPdo()->inTransaction());
            return Http::response(['model'=>['name'=>'synthetic-model','version'=>'v1'],'detections'=>[]],$http);
        });
        $response = $this->postJson('/api/reports',$this->payload());
        $this->assertReceipt($response,$state);
        Http::assertSentCount(1);
        $this->record("sync_{$http}",$response,1);
    }

    public static function syncOutcomes(): array
    {
        return [
            'worker completes'=>[200,'completed','dispatch_attempted'],
            'sync provider failure is terminal without a retry'=>[503,'failed','dispatch_attempted'],
        ];
    }

    public function test_unconfirmed_commit_does_not_expose_uncommitted_report_or_delete_evidence(): void
    {
        $this->prepareRequest();
        $this->enableAnalysis();
        Bus::fake();
        app('events')->listen(\Illuminate\Database\Events\TransactionCommitting::class,
            fn () => throw new \RuntimeException('private_commit_canary'));
        try {
            $response = $this->postJson('/api/reports',$this->payload())->assertServiceUnavailable()
                ->assertJsonPath('submission_outcome','unconfirmed')->assertJsonMissingPath('data.id')
                ->assertDontSee('private_commit_canary');
            $this->assertCount(1,Storage::disk('local')->allFiles());
            $this->record('unconfirmed_commit',$response,0);
            Bus::assertNotDispatched(AnalyzeReportEvidence::class);
        } finally {
            $pdo = DB::connection()->getPdo();
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
        }
        $this->assertDatabaseCount('disaster_reports',0);
        app('events')->forget(\Illuminate\Database\Events\TransactionCommitting::class);
        DB::transaction(static fn () => null);
        Bus::assertNotDispatched(AnalyzeReportEvidence::class);
    }

    #[DataProvider('outerOutcomes')]
    public function test_nested_submission_defers_analysis_until_outer_transaction_outcome(bool $commit): void
    {
        $this->prepareRequest();
        $this->enableAnalysis();
        Bus::fake();
        DB::beginTransaction();
        try {
            $response = $this->postJson('/api/reports',$this->payload())->assertServiceUnavailable()
                ->assertJsonPath('submission_outcome','unconfirmed')->assertJsonMissingPath('data.id');
            Bus::assertNotDispatched(AnalyzeReportEvidence::class);
            if ($commit) {
                DB::commit();
                Bus::assertDispatchedTimes(AnalyzeReportEvidence::class,1);
                $this->assertDatabaseCount('disaster_reports',1);
            } else {
                DB::rollBack();
                Bus::assertNotDispatched(AnalyzeReportEvidence::class);
                $this->assertDatabaseCount('disaster_reports',0);
            }
            $this->assertCount(1,Storage::disk('local')->allFiles());
            $this->record('outer_'.($commit ? 'commit' : 'rollback'),$response,(int)$commit);
        } finally {
            if (DB::transactionLevel() > 0) {
                DB::rollBack();
            }
        }
    }

    public static function outerOutcomes(): array
    {
        return [[true],[false]];
    }

    public function test_web_success_uses_same_receipt_when_ai_is_unavailable(): void
    {
        $owner = $this->prepareRequest();
        $this->actingAs($owner,'web')->get('/report')->assertOk()->assertSee('Pemeriksaan petugas tetap tersedia.');
        $this->mock(YoloReportAnalysisService::class)->shouldReceive('isConfigured')->once()
            ->andThrow(new \RuntimeException('private_configuration_canary'));
        $response = $this->post('/report',$this->payload(),['Accept'=>'application/json']);
        $this->assertReceipt($response,'pending')->assertJsonPath('submission_outcome','committed')
            ->assertJsonMissingPath('data.ai_analysis');
        $this->record('web_configuration_unavailable',$response,0);
    }

    private function prepareRequest(): User
    {
        Storage::fake('local');
        config(['services.yolo_reports.enabled'=>false]);
        $owner = User::factory()->create();
        Sanctum::actingAs($owner,['mobile']);

        return $owner;
    }

    private function enableAnalysis(): void
    {
        config([
            'services.yolo_reports.enabled'=>true, 'services.yolo_reports.url'=>'https://analysis.example.test',
            'services.yolo_reports.token'=>'test-only',
        ]);
    }

    private function payload(string $media = 'image'): array
    {
        $body = [
            'title'=>'Laporan sintetis','latitude'=>0,'longitude'=>100,'event_type'=>'Banjir',
            'event_date'=>'2026-01-01','event_time'=>'00:15','event_utc_offset'=>'+08:00',
            'damage_level'=>'Rendah','description'=>'Keterangan sintetis','deceased'=>0,
        ];
        if ($media === 'image') {
            $body['evidence'] = [UploadedFile::fake()->image('synthetic.jpg')];
        } elseif ($media === 'video') {
            $body['evidence'] = [UploadedFile::fake()->create('synthetic.mp4',5,'video/mp4')];
        }

        return $body;
    }

    private function assertReceipt(TestResponse $response,string $status): TestResponse
    {
        $report = DisasterReport::sole();
        $this->assertDatabaseCount('report_ai_analyses',1);
        $this->assertSame($status, ReportAiAnalysis::sole()->status);
        foreach ($report->evidence_paths ?? [] as $path) {
            Storage::disk('local')->assertExists($path);
        }

        return $response->assertCreated()->assertJsonPath('data.id',$report->id)
            ->assertJsonPath('data.status','submitted')->assertJsonPath('data.created_at',$report->created_at->toIso8601String())
            ->assertJsonPath('data.status_url',route('report.status'))->assertJsonMissingPath('data.ai_analysis');
    }

    private function record(string $fixture,TestResponse $response,int $attempts): void
    {
        if ($path = getenv('IMP_POST_COMMIT_EVIDENCE')) {
            $report = DisasterReport::first();
            file_put_contents($path,json_encode([
                'fixture'=>$fixture,'http'=>$response->getStatusCode(),'response'=>$response->json(),
                'reports'=>DisasterReport::count(),'analysis_rows'=>ReportAiAnalysis::count(),
                'analysis_status'=>$report?->aiAnalysis?->status,
                'files'=>count(Storage::disk('local')->allFiles()),'dispatch_attempts'=>$attempts,
                'pdo_in_transaction'=>DB::connection()->getPdo()->inTransaction(),
            ])."\n",FILE_APPEND | LOCK_EX);
        }
    }
}
