<?php

namespace Tests\Feature;

use App\Jobs\AnalyzeReportEvidence;
use App\Models\AdminRole;
use App\Models\DisasterReport;
use App\Models\User;
use Illuminate\Contracts\Bus\Dispatcher;
use Illuminate\Filesystem\FilesystemAdapter;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Bus;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Laravel\Sanctum\Sanctum;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class ReportEvidenceIntegrityTest extends TestCase
{
    use RefreshDatabase;

    public function test_false_from_production_upload_path_does_not_commit_report(): void
    {
        $disk = $this->faultDisk([1=>'false']);
        $this->authenticate();
        Bus::fake();

        $post = $this->postJson('/api/reports',$this->payload(1));
        $this->record($this->state('first_false',$post->getStatusCode(),$disk));

        $post->assertInternalServerError();
        $this->assertDatabaseCount('disaster_reports',0);
        $this->assertDatabaseCount('report_ai_analyses',0);
        $this->assertSame([], $disk->allFiles());
        Bus::assertNotDispatched(AnalyzeReportEvidence::class);
    }

    #[DataProvider('writeFailures')]
    public function test_upload_failures_compensate_only_attempt_files(int $failedIndex, string $mode): void
    {
        $disk = $this->faultDisk([$failedIndex=>$mode]);
        $actor = $this->authenticate();
        $other = User::factory()->create();
        $ownedExisting = "disaster-reports/{$actor->id}/prior.jpg";
        $otherExisting = "disaster-reports/{$other->id}/prior.jpg";
        $disk->put($ownedExisting,'owned previous evidence');
        $disk->put($otherExisting,'other previous evidence');
        $this->enableFakeAnalysis();
        Bus::fake();
        Log::spy();

        $post = $this->postJson('/api/reports',$this->payload(2))->assertInternalServerError()
            ->assertDontSee('private_path_canary')->assertDontSee('deskripsi_sintetis_jangan_log');
        Log::shouldHaveReceived('warning')->with('Penyimpanan laporan gagal',[
            'stage'=>'evidence_store','reason'=>'submission_failed',
        ])->once();
        $this->assertDatabaseCount('disaster_reports',0);
        $this->assertDatabaseCount('report_ai_analyses',0);
        $this->assertEqualsCanonicalizing([$ownedExisting,$otherExisting],$disk->allFiles());
        $this->assertSame('owned previous evidence',$disk->get($ownedExisting));
        $this->assertSame('other previous evidence',$disk->get($otherExisting));
        Bus::assertNotDispatched(AnalyzeReportEvidence::class);
        $this->record($this->state("write_{$failedIndex}_{$mode}",$post->getStatusCode(),$disk)
            + ['preserved_unrelated_files'=>2,'dispatches'=>0]);
    }

    public static function writeFailures(): array
    {
        return [
            'second false'=>[2,'false'],
            'second writes partial then false'=>[2,'partial_false'],
            'first exception'=>[1,'throw'],
            'second exception'=>[2,'throw'],
            'invalid returned path'=>[2,'invalid_path'],
        ];
    }

    #[DataProvider('insertFailures')]
    public function test_database_insert_failure_rolls_back_rows_and_compensates_storage(string $table): void
    {
        $this->assertSame('sqlite',DB::connection()->getDriverName());
        $this->assertSame(':memory:',DB::connection()->getDatabaseName());
        $disk = $this->faultDisk([]);
        $this->authenticate();
        $this->enableFakeAnalysis();
        Bus::fake();
        DB::unprepared("CREATE TEMP TRIGGER synthetic_reject_evidence_insert BEFORE INSERT ON {$table}
            BEGIN SELECT RAISE(ABORT, 'private_path_canary'); END");
        try {
            $post = $this->postJson('/api/reports',$this->payload(2))->assertInternalServerError()
                ->assertDontSee('private_path_canary');
        } finally {
            DB::unprepared('DROP TRIGGER IF EXISTS temp.synthetic_reject_evidence_insert');
        }

        $this->assertDatabaseCount('disaster_reports',0);
        $this->assertDatabaseCount('report_ai_analyses',0);
        $this->assertSame([], $disk->allFiles());
        Bus::assertNotDispatched(AnalyzeReportEvidence::class);
        $this->record($this->state("reject_{$table}",$post->getStatusCode(),$disk)+['dispatches'=>0]);
    }

    public static function insertFailures(): array
    {
        return [['disaster_reports'],['report_ai_analyses']];
    }

    #[DataProvider('cleanupFailures')]
    public function test_cleanup_failure_is_counted_without_masking_original_error(string $mode): void
    {
        $disk = $this->faultDisk([2=>'throw'],$mode);
        $this->authenticate();
        $this->enableFakeAnalysis();
        Bus::fake();
        Log::spy();
        $post = $this->postJson('/api/reports',$this->payload(2))->assertInternalServerError()
            ->assertJsonPath('message','Laporan belum berhasil disimpan. Periksa koneksi lalu coba lagi.')
            ->assertDontSee('private_path_canary');
        $this->assertCount(1,$disk->allFiles());
        $this->assertDatabaseCount('disaster_reports',0);
        Bus::assertNotDispatched(AnalyzeReportEvidence::class);
        Log::shouldHaveReceived('warning')->with('Pembersihan bukti laporan gagal',[
            'stage'=>'evidence_cleanup','reason'=>'compensation_failed','count'=>1,
        ])->once();
        Log::shouldHaveReceived('warning')->with('Penyimpanan laporan gagal',[
            'stage'=>'evidence_store','reason'=>'submission_failed',
        ])->once();
        $this->record($this->state("cleanup_{$mode}",$post->getStatusCode(),$disk)
            + ['dispatches'=>0,'safe_cleanup_diagnostic_count'=>1]);
    }

    public static function cleanupFailures(): array
    {
        return [['false'],['throw']];
    }

    public function test_after_transaction_event_failure_does_not_delete_committed_evidence(): void
    {
        $disk = $this->faultDisk([]);
        $this->authenticate();
        Bus::fake();
        app('events')->listen(\Illuminate\Database\Events\TransactionCommitted::class,
            fn () => throw new \RuntimeException('private_path_canary/after-commit'));
        $post = $this->postJson('/api/reports',$this->payload(1))->assertCreated()
            ->assertDontSee('private_path_canary');
        $this->assertDatabaseCount('disaster_reports',1);
        $this->assertDatabaseCount('report_ai_analyses',1);
        $report = DisasterReport::sole();
        $disk->assertExists($report->evidence_paths[0]);
        Bus::assertNotDispatched(AnalyzeReportEvidence::class);
        $this->record($this->state('transaction_committed_callback',$post->getStatusCode(),$disk)+['dispatches'=>0]);
    }

    public function test_dispatch_failure_after_persistence_keeps_committed_evidence(): void
    {
        $disk = $this->faultDisk([]);
        $this->authenticate();
        $this->enableFakeAnalysis();
        $outerLevel = DB::transactionLevel();
        $attempts = 0;
        $this->mock(Dispatcher::class)->shouldReceive('dispatch')->once()->andReturnUsing(
            function (AnalyzeReportEvidence $job) use ($outerLevel,&$attempts) {
                $this->assertSame($outerLevel,DB::transactionLevel());
                $this->assertSame(DisasterReport::sole()->id,$job->reportId);
                $attempts++;
                throw new \RuntimeException('private_path_canary/dispatch');
            }
        );

        $post = $this->postJson('/api/reports',$this->payload(1))->assertCreated()
            ->assertJsonMissingPath('data.ai_analysis')->assertDontSee('private_path_canary');
        $this->assertDatabaseCount('disaster_reports',1);
        $this->assertDatabaseCount('report_ai_analyses',1);
        $disk->assertExists(DisasterReport::sole()->evidence_paths[0]);
        $this->assertSame(1,$attempts);
        $this->record($this->state('dispatch_failure',$post->getStatusCode(),$disk)+['dispatch_attempts'=>$attempts]);
    }

    #[DataProvider('successfulFiles')]
    public function test_successful_private_evidence_retains_receipt_timestamp_casualties_and_access(int $count): void
    {
        $disk = $this->faultDisk([]);
        $owner = $this->authenticate();
        $this->enableFakeAnalysis();
        Bus::fake();

        $post = $this->postJson('/api/reports',$this->payload($count))->assertCreated()
            ->assertJsonPath('data.status','submitted')->assertJsonPath('data.status_url',route('report.status'));
        $report = DisasterReport::sole();
        $this->assertSame('2025-12-31 16:15:00',$report->getRawOriginal('occurred_at'));
        $this->assertNull($report->injured);
        $this->assertSame(0,$report->deceased);
        $this->assertCount($count,$report->evidence_paths ?? []);
        $this->assertCount($count,$disk->allFiles());
        $this->getJson('/api/reports?per_page=1')->assertOk()
            ->assertJsonPath('data.0.id',$report->id)->assertJsonMissingPath('data.0.evidence_paths');
        foreach ($report->evidence_paths ?? [] as $path) {
            $this->assertStringStartsWith("disaster-reports/{$owner->id}/",$path);
            $disk->assertExists($path);
        }
        if ($count > 0) {
            Bus::assertDispatchedTimes(AnalyzeReportEvidence::class,1);
            $this->actingAs($owner,'web')->get(route('admin.reports.evidence',[$report,0]))->assertForbidden();
            $admin = User::factory()->create();
            $admin->adminRoles()->attach(AdminRole::where('slug','super-admin')->sole()->id);
            $this->actingAs($admin,'web')->get(route('admin.reports.evidence',[$report,0]))
                ->assertOk()->assertDownload(basename($report->evidence_paths[0]));
            $this->get(route('admin.reports.evidence-preview',[$report,0]))->assertOk();
        } else {
            Bus::assertNotDispatched(AnalyzeReportEvidence::class);
        }
        $this->record($this->state("success_{$count}",$post->getStatusCode(),$disk)+['dispatches'=>(int)($count>0)]);
    }

    public static function successfulFiles(): array
    {
        return [[0],[1],[3]];
    }

    public function test_web_submission_uses_the_same_failure_handling(): void
    {
        $disk = $this->faultDisk([2=>'false']);
        $this->actingAs(User::factory()->create(),'web');
        Bus::fake();
        $post = $this->post('/report',$this->payload(2),['Accept'=>'application/json'])->assertInternalServerError();
        $this->assertDatabaseCount('disaster_reports',0);
        $this->assertSame([],$disk->allFiles());
        Bus::assertNotDispatched(AnalyzeReportEvidence::class);
        $this->record($this->state('web_second_false',$post->getStatusCode(),$disk)+['dispatches'=>0]);
    }

    public function test_attempt_directory_collision_never_overwrites_existing_evidence(): void
    {
        $disk = $this->faultDisk([]);
        $user = $this->authenticate();
        Bus::fake();
        $id = \Ramsey\Uuid\Uuid::fromString('ac070100-c000-4000-8000-000000000001');
        $prior = "disaster-reports/{$user->id}/{$id}/prior.jpg";
        $disk->put($prior,'preserve existing attempt');
        Str::createUuidsUsing(fn () => $id);
        try {
            $post = $this->postJson('/api/reports',$this->payload(1))->assertInternalServerError();
        } finally {
            Str::createUuidsNormally();
        }
        $this->assertSame([$prior],$disk->allFiles());
        $this->assertSame('preserve existing attempt',$disk->get($prior));
        $this->assertDatabaseCount('disaster_reports',0);
        Bus::assertNotDispatched(AnalyzeReportEvidence::class);
        $this->record($this->state('attempt_collision',$post->getStatusCode(),$disk)
            + ['preserved_unrelated_files'=>1,'dispatches'=>0]);
    }

    private function enableFakeAnalysis(): void
    {
        config([
            'services.yolo_reports.enabled'=>true,'services.yolo_reports.url'=>'https://analysis.example.test',
            'services.yolo_reports.token'=>'test-only',
        ]);
    }

    private function authenticate(): User
    {
        $user = User::factory()->create();
        Sanctum::actingAs($user, ['mobile']);

        return $user;
    }

    private function payload(int $count): array
    {
        $payload = [
            'title'=>'Laporan sintetis','latitude'=>-5,'longitude'=>105,'event_type'=>'Banjir',
            'event_date'=>'2026-01-01','event_time'=>'00:15','event_utc_offset'=>'+08:00',
            'damage_level'=>'Rendah','description'=>'deskripsi_sintetis_jangan_log','deceased'=>0,
        ];
        if ($count > 0) {
            $payload['evidence'] = array_map(fn (int $i) => UploadedFile::fake()->image("bukti-{$i}.jpg"), range(1,$count));
        }

        return $payload;
    }

    private function faultDisk(array $failures, ?string $deleteFailure = null): FilesystemAdapter
    {
        $real = Storage::fake('local');
        $disk = new class($real,$failures,$deleteFailure) extends FilesystemAdapter {
            private int $writes = 0;
            public function __construct(FilesystemAdapter $base, private array $failures, private ?string $deleteFailure)
            {
                parent::__construct($base->getDriver(), $base->getAdapter(), $base->getConfig());
            }

            public function putFileAs($path, $file, $name = null, $options = [])
            {
                return match ($this->failures[++$this->writes] ?? 'normal') {
                    'false' => false,
                    'partial_false' => $this->partialWrite($path,$name),
                    'throw' => throw new \RuntimeException('private_path_canary/raw-exception'),
                    'invalid_path' => 'unrelated/material.jpg',
                    default => parent::putFileAs($path,$file,$name,$options),
                };
            }

            public function delete($paths)
            {
                return match ($this->deleteFailure) {
                    'false' => false,
                    'throw' => throw new \RuntimeException('private_path_canary/cleanup'),
                    default => parent::delete($paths),
                };
            }

            private function partialWrite(string $path,string $name): bool
            {
                $this->put($path.'/'.$name,'incomplete synthetic bytes');

                return false;
            }
        };
        Storage::set('local',$disk);

        return $disk;
    }

    private function state(string $fixture,int $http,FilesystemAdapter $disk): array
    {
        $report = DisasterReport::first();

        return [
            'fixture'=>$fixture,'http'=>$http,'reports'=>DisasterReport::count(),
            'analysis'=>DB::table('report_ai_analyses')->count(),'files'=>count($disk->allFiles()),
            'evidence_path_types'=>array_map(get_debug_type(...),$report?->evidence_paths ?? []),
            'all_referenced_files_exist'=>collect($report?->evidence_paths ?? [])->every(
                fn ($path) => is_string($path) && $disk->fileExists($path)),
        ];
    }

    private function record(array $data): void
    {
        if ($path = getenv('IMP_REPORT_STORAGE_EVIDENCE')) {
            file_put_contents($path,json_encode($data)."\n",FILE_APPEND | LOCK_EX);
        }
    }
}
