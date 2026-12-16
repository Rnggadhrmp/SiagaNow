<?php

namespace Tests\Feature;

use App\Jobs\AnalyzeReportEvidence;
use App\Models\DisasterReport;
use App\Models\ReportAiAnalysis;
use App\Models\User;
use Illuminate\Contracts\Bus\Dispatcher;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Filesystem\FilesystemAdapter;
use Illuminate\Foundation\Testing\DatabaseMigrations;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Bus;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Illuminate\Testing\TestResponse;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class ReportSubmissionIdempotencyTest extends TestCase
{
    use DatabaseMigrations;

    private const KEY = '8b831193-a096-4ad3-9ab9-79ca9dd2c5a6';

    public function runDatabaseMigrations(): void
    {
        $this->assertSame('sqlite', DB::connection()->getDriverName());
        $this->assertSame(':memory:', DB::connection()->getDatabaseName());
        $this->refreshTestDatabase();
        // Each case uses a fresh in-memory database with no enclosing transaction.
    }

    public function test_lost_response_retry_replays_current_receipt_without_storage_or_dispatch(): void
    {
        $this->prepare();
        $payload = $this->payload([$this->image()]);
        $first = $this->submit($payload)->assertCreated()->assertJsonPath('idempotency_replayed', false);
        $id = $first->json('data.id');
        $this->record('first_committed', $first);
        $files = Storage::disk('local')->allFiles();
        ReportAiAnalysis::sole()->update(['status'=>'completed','verification_status'=>'verified']);
        $retry = $this->submit($payload)->assertOk()->assertJsonPath('idempotency_replayed', true)
            ->assertJsonPath('data.id', $id)->assertJsonMissingPath('data.ai_analysis')
            ->assertJsonMissingPath('data.evidence_paths');
        $this->assertSame($files,Storage::disk('local')->allFiles());
        $this->assertSame('2025-12-31 16:15:00',DisasterReport::sole()->getRawOriginal('occurred_at'));
        $this->assertNull(DisasterReport::sole()->injured);
        $this->assertSame(0,DisasterReport::sole()->deceased);
        $this->counts(1, 1, 1);
        Bus::assertDispatchedTimes(AnalyzeReportEvidence::class,1);
        $this->record('identical_replay',$retry);

        $types = DB::selectOne('select typeof(key_uuid) as key_type, length(key_uuid) as key_size,
            typeof(payload_hmac) as mac_type, length(payload_hmac) as mac_size from report_submission_keys');
        $this->assertSame(['key_type'=>'blob','key_size'=>16,'mac_type'=>'blob','mac_size'=>32], (array) $types);
    }

    public function test_material_fields_order_and_attachment_bytes_conflict_without_leaking_receipt(): void
    {
        $this->prepare();
        $a = $this->image(10);
        $b = $this->image(20);
        $payload = $this->payload([$a,$b]);
        $this->submit($payload)->assertCreated();
        foreach ([
            ['title'=>'Laporan berbeda'], ['description'=>'Deskripsi berbeda'], ['latitude'=>'0.000001'],
            ['injured'=>0], ['event_utc_offset'=>'+09:00'],
            ['evidence'=>[$this->image(30),$b]], ['evidence'=>[$b,$a]],
        ] as $index => $edit) {
            $response = $this->submit(array_replace($payload,$edit))->assertConflict()
                ->assertJsonPath('code','idempotency_conflict')->assertJsonMissingPath('data.id');
            $this->record('conflict_'.$index,$response);
        }
        $this->counts(1,1,2);
        Bus::assertDispatchedTimes(AnalyzeReportEvidence::class,1);
    }

    public function test_equivalent_explicit_instants_and_decimals_replay_but_legacy_time_mode_conflicts(): void
    {
        $this->prepare();
        $payload = $this->payload();
        $id = $this->submit($payload)->assertCreated()->json('data.id');
        $equal = $this->submit(array_replace($payload,[
            'event_date'=>'2025-12-31','event_time'=>'23:15','event_utc_offset'=>'+07:00',
            'latitude'=>'-0.00000001','longitude'=>'1e2','deceased'=>'0',
        ]))->assertOk()->assertJsonPath('data.id',$id);
        $this->record('canonical_equivalent',$equal);
        $legacy = array_replace($payload,['event_date'=>'2025-12-31','event_time'=>'16:15']);
        unset($legacy['event_utc_offset']);
        $this->submit($legacy)->assertConflict();
        $this->counts(1,1,0);
        Bus::assertNotDispatched(AnalyzeReportEvidence::class);
    }

    public function test_same_key_is_isolated_between_authenticated_owners_and_web_shares_operation(): void
    {
        $first = $this->prepare();
        $payload = $this->payload();
        $id = $this->submit($payload)->assertCreated()->json('data.id');
        $this->actingAs($first,'web')->withHeader('Idempotency-Key', self::KEY)
            ->post('/report',$payload,['Accept'=>'application/json'])->assertOk()->assertJsonPath('data.id',$id);
        $other = User::factory()->create();
        Sanctum::actingAs($other,['mobile']);
        $second = $this->submit($payload)->assertCreated();
        $this->assertNotSame($id,$second->json('data.id'));
        $this->assertSame($other->id,DisasterReport::findOrFail($second->json('data.id'))->user_id);
        $retry = $this->submit($payload)->assertOk()->assertJsonPath('data.id',$second->json('data.id'));
        $this->counts(2,2,0);
        $this->record('other_owner_replay',$retry);
    }

    public function test_invalid_keys_and_missing_secret_fail_closed_without_affecting_legacy(): void
    {
        $this->prepare();
        foreach (['', 'not-a-key', strtoupper(self::KEY), self::KEY.','.self::KEY, str_repeat('a',257)] as $key) {
            $this->submit($this->payload(), $key)->assertUnprocessable()->assertJsonValidationErrors('idempotency_key');
        }
        config(['report_idempotency.keys'=>[]]);
        $failed = $this->submit($this->payload([$this->image()]))->assertServiceUnavailable()
            ->assertJsonPath('submission_outcome','unconfirmed')->assertJsonMissingPath('data.id');
        $this->counts(0,0,0);
        Bus::assertNotDispatched(AnalyzeReportEvidence::class);
        $this->record('missing_secret',$failed);
        // A separate application request with no idempotency header uses the legacy contract.
        $this->flushHeaders()->postJson('/api/reports',$this->payload())->assertCreated()->assertJsonMissingPath('idempotency_replayed');
        $this->counts(1,0,0);
    }

    public function test_rotation_uses_the_claim_version_and_historical_secret(): void
    {
        $this->prepare();
        $payload = $this->payload();
        $id = $this->submit($payload)->assertCreated()->json('data.id');
        config(['report_idempotency.active_key_id'=>'second']);
        $this->submit($payload)->assertOk()->assertJsonPath('data.id',$id);
        $this->assertSame('first',DB::table('report_submission_keys')->value('fingerprint_key_id'));
        config(['report_idempotency.keys'=>['second'=>base64_encode(str_repeat('B',32))]]);
        $failed = $this->submit($payload)->assertServiceUnavailable()->assertJsonMissingPath('data.id');
        $this->counts(1,1,0);
        $this->record('historical_secret_unavailable',$failed);
    }

    public function test_storage_failure_releases_claim_and_identical_retry_can_win(): void
    {
        $this->prepare();
        $disk = Storage::disk('local');
        Storage::set('local',new class($disk) extends FilesystemAdapter {
            public function __construct(FilesystemAdapter $base)
            {
                parent::__construct($base->getDriver(),$base->getAdapter(),$base->getConfig());
            }
            public function putFileAs($path,$file,$name=null,$options=[])
            {
                $this->put($path.'/'.$name,'synthetic partial bytes');

                return false;
            }
        });
        $payload = $this->payload([$this->image()]);
        $failed = $this->submit($payload)->assertInternalServerError()->assertJsonMissingPath('data.id');
        $this->counts(0,0,0);
        Bus::assertNotDispatched(AnalyzeReportEvidence::class);
        $this->record('storage_rollback',$failed);
        Storage::set('local',$disk);
        $this->submit($payload)->assertCreated();
        $this->counts(1,1,1);
        Bus::assertDispatchedTimes(AnalyzeReportEvidence::class,1);
    }

    public function test_insert_rollback_releases_claim_and_compensates_private_evidence(): void
    {
        $this->prepare();
        $payload = $this->payload([$this->image()]);
        DB::unprepared("CREATE TEMP TRIGGER fail_keyed_ai BEFORE INSERT ON report_ai_analyses
            BEGIN SELECT RAISE(ABORT, 'synthetic rollback'); END");
        try {
            $failed = $this->submit($payload)->assertInternalServerError();
            $this->counts(0,0,0);
            Bus::assertNotDispatched(AnalyzeReportEvidence::class);
            $this->record('database_rollback',$failed);
        } finally {
            DB::unprepared('DROP TRIGGER IF EXISTS temp.fail_keyed_ai');
        }
        $this->submit($payload)->assertCreated();
        $this->counts(1,1,1);
    }

    public function test_confirmed_association_reconciles_commit_with_missing_observer_confirmation(): void
    {
        $this->prepare();
        $payload = $this->payload([$this->image()]);
        ReportAiAnalysis::created(static function () {
            DB::afterCommit(static fn () => throw new \RuntimeException('synthetic earlier callback failure'));
        });
        $unknown = $this->submit($payload)->assertServiceUnavailable()->assertJsonMissingPath('data.id');
        $this->counts(1,1,1);
        $this->assertFalse(DB::connection()->getPdo()->inTransaction());
        $this->record('commit_confirmation_lost',$unknown);
        $retry = $this->submit($payload)->assertOk()->assertJsonPath('data.id',DisasterReport::sole()->id);
        $this->counts(1,1,1);
        Bus::assertNotDispatched(AnalyzeReportEvidence::class);
        $this->record('commit_reconciled',$retry);
    }

    public function test_unrelated_unique_failure_is_not_treated_as_a_replay(): void
    {
        $this->prepare();
        DB::unprepared('CREATE TEMP TABLE synthetic_unique_guard (id INTEGER PRIMARY KEY)');
        DB::table('synthetic_unique_guard')->insert(['id'=>1]);
        DB::unprepared('CREATE TEMP TRIGGER fail_unrelated_claim BEFORE INSERT ON report_submission_keys
            BEGIN INSERT INTO synthetic_unique_guard (id) VALUES (1); END');
        $failed = $this->submit($this->payload([$this->image()]))->assertServiceUnavailable()
            ->assertJsonMissingPath('idempotency_replayed')->assertJsonMissingPath('data.id');
        $this->counts(0,0,0);
        Bus::assertNotDispatched(AnalyzeReportEvidence::class);
        $this->record('unrelated_unique_failure',$failed);
    }

    public function test_replay_after_ai_error_does_not_attempt_dispatch_again(): void
    {
        $this->prepare();
        $this->mock(Dispatcher::class)->shouldReceive('dispatch')->once()
            ->andThrow(new \RuntimeException('synthetic ambiguous queue outcome'));
        $payload = $this->payload([$this->image()]);
        $first = $this->submit($payload)->assertCreated()->assertJsonMissingPath('data.ai_analysis');
        $replay = $this->submit($payload)->assertOk()->assertJsonPath('data.id',$first->json('data.id'))
            ->assertJsonMissingPath('data.ai_analysis');
        $this->counts(1,1,1);
        $this->record('ai_error_replay',$replay);
    }

    public function test_tombstone_and_account_lifetime_retention(): void
    {
        $owner = $this->prepare();
        $payload = $this->payload();
        $this->submit($payload)->assertCreated();
        DisasterReport::sole()->delete();
        $claim = DB::table('report_submission_keys')->sole();
        $this->assertNull($claim->report_id);
        $this->assertNotNull($claim->committed_at);
        $this->submit(array_replace($payload,['title'=>'different']))->assertConflict();
        $gone = $this->submit($payload)->assertGone()->assertJsonPath('code','idempotency_report_gone')
            ->assertJsonMissingPath('data.id');
        $this->counts(0,1,0);
        $this->record('tombstone',$gone);
        $owner->delete();
        $this->counts(0,0,0);
    }

    public function test_migration_rollback_removes_only_the_claim_table_and_can_be_reapplied(): void
    {
        $this->prepare();
        $this->submit($this->payload())->assertCreated();
        $this->assertTrue(Schema::hasTable('report_submission_keys'));
        try {
            DB::statement('insert into report_submission_keys (user_id, operation, key_uuid, fingerprint_version,
                fingerprint_key_id, payload_hmac, created_at) select user_id, operation, key_uuid, fingerprint_version,
                fingerprint_key_id, payload_hmac, created_at from report_submission_keys');
            $this->fail('Duplicate scoped claim was accepted.');
        } catch (UniqueConstraintViolationException $exception) {
            $this->assertSame(['user_id','operation','key_uuid'],$exception->columns);
        }
        $migration = require database_path('migrations/2026_12_10_000001_create_report_submission_keys_table.php');
        $migration->down();
        $this->assertFalse(Schema::hasTable('report_submission_keys'));
        $this->assertDatabaseCount('disaster_reports',1);
        $this->assertDatabaseCount('report_ai_analyses',1);
        $migration->up();
        $this->counts(1,0,0);
        $this->record('isolated_migration_reapplied');
    }

    private function prepare(): User
    {
        Storage::fake('local');
        Bus::fake();
        config([
            'report_idempotency.active_key_id'=>'first',
            'report_idempotency.keys'=>['first'=>base64_encode(str_repeat('A',32)), 'second'=>base64_encode(str_repeat('B',32))],
            'services.yolo_reports.enabled'=>true,'services.yolo_reports.url'=>'https://analysis.example.test',
            'services.yolo_reports.token'=>'synthetic',
        ]);
        $owner = User::factory()->create();
        Sanctum::actingAs($owner,['mobile']);

        return $owner;
    }

    private function image(int $width = 10): UploadedFile
    {
        return UploadedFile::fake()->image('same-name.jpg', $width, 10);
    }

    private function payload(array $files = []): array
    {
        return [
            'title'=>'Laporan sintetis','description'=>'Keterangan sintetis','latitude'=>0,'longitude'=>100,
            'event_type'=>'Banjir','damage_level'=>'Rendah','event_date'=>'2026-01-01','event_time'=>'00:15',
            'event_utc_offset'=>'+08:00','deceased'=>0,'evidence'=>$files,
        ];
    }

    private function submit(array $payload, string $key = self::KEY): TestResponse
    {
        return $this->postJson('/api/reports',$payload,['Idempotency-Key'=>$key]);
    }

    private function counts(int $reports,int $claims,int $files): void
    {
        $this->assertDatabaseCount('disaster_reports',$reports);
        $this->assertDatabaseCount('report_ai_analyses',$reports);
        $this->assertDatabaseCount('report_submission_keys',$claims);
        $this->assertCount($files,Storage::disk('local')->allFiles());
    }

    private function record(string $fixture, ?TestResponse $response = null): void
    {
        if ($path = getenv('IMP_DURABLE_EVIDENCE')) {
            $receipt = $response?->json();
            file_put_contents($path,json_encode([
                'fixture'=>$fixture,'http'=>$response?->getStatusCode(),
                'report_id'=>$receipt['data']['id'] ?? null,'code'=>$receipt['code'] ?? null,
                'submission_outcome'=>$receipt['submission_outcome'] ?? null,
                'idempotency_replayed'=>$receipt['idempotency_replayed'] ?? null,
                'analysis_status'=>$receipt['data']['ai_analysis']['status'] ?? null,
                'preparation_status'=>$receipt['data']['ai_analysis']['preparation_status'] ?? null,
                'reports'=>DisasterReport::count(),'claim_rows'=>DB::table('report_submission_keys')->count(),
                'analysis_rows'=>ReportAiAnalysis::count(),'files'=>count(Storage::disk('local')->allFiles()),
                'dispatches'=>Bus::dispatched(AnalyzeReportEvidence::class)->count(),
            ])."\n",FILE_APPEND | LOCK_EX);
        }
    }
}
