<?php

namespace Tests\Feature;

use App\Jobs\AnalyzeReportEvidence;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseMigrations;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Bus;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Illuminate\Testing\TestResponse;
use Tests\TestCase;

class WebReportSubmissionIdempotencyTest extends TestCase
{
    use DatabaseMigrations;

    private const KEY = '8b831193-a096-4ad3-9ab9-79ca9dd2c5a6';

    public function runDatabaseMigrations(): void
    {
        $this->assertIsolatedTestStorage();
        $this->assertSame('sqlite', DB::connection()->getDriverName());
        $this->assertSame(':memory:', DB::connection()->getDatabaseName());
        $this->refreshTestDatabase();
    }

    public function test_the_browser_form_cannot_bypass_idempotency_without_a_key(): void
    {
        $user = $this->prepareBrowser();
        $payload = $this->payload($user, [$this->image()]);
        $statuses = [
            $this->submitBrowser($payload, null)->getStatusCode(),
            $this->submitBrowser($payload, null)->getStatusCode(),
        ];

        self::assertSame([
            'statuses' => [422, 422],
            'reports' => 0,
            'keys' => 0,
            'files' => 0,
            'dispatches' => 0,
        ], [
            'statuses' => $statuses,
            'reports' => DB::table('disaster_reports')->count(),
            'keys' => DB::table('report_submission_keys')->count(),
            'files' => count(Storage::disk('local')->allFiles()),
            'dispatches' => Bus::dispatched(AnalyzeReportEvidence::class)->count(),
        ]);
    }

    public function test_a_retried_multipart_submission_reuses_the_receipt_evidence_and_dispatch(): void
    {
        $user = $this->prepareBrowser();
        $payload = $this->payload($user, [$this->image()]);
        $first = $this->submitBrowser($payload)->assertCreated()
            ->assertJsonPath('submission_outcome', 'committed')
            ->assertJsonPath('idempotency_replayed', false);
        $files = Storage::disk('local')->allFiles();
        $retry = $this->submitBrowser($payload)->assertOk()
            ->assertJsonPath('submission_outcome', 'committed')
            ->assertJsonPath('idempotency_replayed', true)
            ->assertJsonPath('data.id', $first->json('data.id'))
            ->assertJsonMissingPath('data.ai_analysis')
            ->assertJsonMissingPath('data.evidence_paths');
        self::assertSame($files, Storage::disk('local')->allFiles());
        self::assertCount(1, $files);
        self::assertSame('submitted', $retry->json('data.status'));
        $this->assertDatabaseHas('disaster_reports', [
            'id' => $first->json('data.id'),
            'user_id' => $user->id,
            'occurred_at' => '2025-12-31 16:15:00',
            'injured' => null,
            'deceased' => 0,
        ]);
        $this->assertDatabaseCount('disaster_reports', 1);
        $this->assertDatabaseCount('report_submission_keys', 1);
        Bus::assertDispatchedTimes(AnalyzeReportEvidence::class, 1);
    }

    public function test_changed_fields_and_file_bytes_or_order_cannot_reuse_a_committed_key(): void
    {
        $user = $this->prepareBrowser();
        $first = $this->image(10);
        $second = $this->image(20);
        $payload = $this->payload($user, [$first, $second]);
        $this->submitBrowser($payload)->assertCreated();

        foreach ([
            ['description' => 'Keterangan berbeda.'],
            ['evidence' => [$this->image(30), $second]],
            ['evidence' => [$second, $first]],
        ] as $change) {
            $this->submitBrowser(array_replace($payload, $change))->assertConflict()
                ->assertJsonPath('code', 'idempotency_conflict')
                ->assertJsonMissingPath('data.id');
        }
        $this->assertDatabaseCount('disaster_reports', 1);
        $this->assertDatabaseCount('report_submission_keys', 1);
        self::assertCount(2, Storage::disk('local')->allFiles());
        Bus::assertDispatchedTimes(AnalyzeReportEvidence::class, 1);
    }

    public function test_corrected_validation_and_recovered_configuration_can_reuse_the_key(): void
    {
        $user = $this->prepareBrowser();
        $payload = $this->payload($user);
        $this->submitBrowser($payload, 'invalid')->assertUnprocessable()->assertJsonValidationErrors('idempotency_key');
        $this->submitBrowser(array_replace($payload, ['title' => '']))->assertUnprocessable()
            ->assertJsonValidationErrors('title');
        $keys = config('report_idempotency.keys');
        config(['report_idempotency.keys' => []]);
        $this->submitBrowser($payload)->assertServiceUnavailable()
            ->assertJsonPath('submission_outcome', 'unconfirmed')->assertJsonMissingPath('data.id');
        $this->assertDatabaseCount('disaster_reports', 0);
        $this->assertDatabaseCount('report_submission_keys', 0);
        Bus::assertNotDispatched(AnalyzeReportEvidence::class);
        config(['report_idempotency.keys' => $keys]);
        $this->submitBrowser($payload)->assertCreated()->assertJsonPath('idempotency_replayed', false);
        $this->assertDatabaseCount('report_submission_keys', 1);
    }

    public function test_another_logical_report_gets_a_new_claim_and_deleted_receipts_cannot_be_replayed(): void
    {
        $user = $this->prepareBrowser();
        $payload = $this->payload($user);
        $first = $this->submitBrowser($payload)->assertCreated()->json('data.id');
        $second = $this->submitBrowser($payload, 'a49da988-f130-4532-8182-0a726f14f799')->assertCreated()->json('data.id');
        self::assertNotSame($first, $second);
        DB::table('disaster_reports')->where('id', $first)->delete();
        $this->submitBrowser($payload)->assertGone()->assertJsonPath('code', 'idempotency_report_gone')
            ->assertJsonMissingPath('data.id');
        $this->assertDatabaseCount('disaster_reports', 1);
        $this->assertDatabaseCount('report_submission_keys', 2);
    }

    public function test_the_stale_browser_form_cannot_submit_for_another_account_or_after_logout(): void
    {
        $owner = $this->prepareBrowser();
        $payload = $this->payload($owner);
        $first = $this->submitBrowser($payload)->assertCreated()->json('data.id');
        $other = User::factory()->create();
        $this->actingAs($other, 'web');
        $this->submitBrowser($payload)->assertConflict()->assertJsonPath('code', 'report_account_changed')
            ->assertJsonMissingPath('data.id');
        $secondPayload = $this->payload($other);
        $second = $this->submitBrowser($secondPayload)->assertCreated()->json('data.id');
        self::assertNotSame($first, $second);
        $this->assertDatabaseHas('disaster_reports', ['id' => $second, 'user_id' => $other->id]);
        $this->post('/logout')->assertRedirect();
        $this->submitBrowser($secondPayload)->assertUnauthorized();
        $this->assertDatabaseCount('disaster_reports', 2);
        $this->assertDatabaseCount('report_submission_keys', 2);
    }

    public function test_browser_form_is_bound_to_its_authenticated_account_and_requires_csrf(): void
    {
        $user = $this->prepareBrowser();
        $this->get('/report')->assertOk()
            ->assertSee('name="_report_account" value="'.$user->id.'"', false)
            ->assertSee('id="submit-report" class="btn min-w-40" disabled', false)
            ->assertSee('js/report-submission.js');

        // Re-enable the web middleware's CSRF check inside the isolated application.
        $this->app->instance('env', 'csrf-fixture');
        try {
            $this->withSession(['_token' => 'synthetic-csrf']);
            $this->submitBrowser($this->payload($user))->assertStatus(419);
            $this->assertDatabaseCount('disaster_reports', 0);
            $this->submitBrowser($this->payload($user) + ['_token' => 'synthetic-csrf'])->assertCreated();
        } finally {
            $this->app->instance('env', 'testing');
        }
    }

    private function prepareBrowser(): User
    {
        Storage::fake('local');
        Bus::fake();
        Http::preventStrayRequests();
        config([
            'report_idempotency.active_key_id' => 'fixture',
            'report_idempotency.keys' => ['fixture' => base64_encode(str_repeat('A', 32))],
            'services.yolo_reports.enabled' => true,
            'services.yolo_reports.url' => 'https://analysis.example.test',
            'services.yolo_reports.token' => 'synthetic',
        ]);
        $user = User::factory()->create();
        $this->actingAs($user, 'web');

        return $user;
    }

    private function image(int $size = 10): UploadedFile
    {
        return UploadedFile::fake()->image('evidence.jpg', $size, 10);
    }

    private function payload(User $user, array $evidence = []): array
    {
        return [
            '_report_account' => (string) $user->getAuthIdentifier(),
            'title' => 'Laporan sintetis web',
            'latitude' => '-0.95',
            'longitude' => '100.4',
            'event_date' => '2026-01-01',
            'event_time' => '00:15',
            'event_utc_offset' => '+08:00',
            'event_type' => 'Banjir',
            'damage_level' => 'Rendah',
            'description' => 'Keterangan pengujian sintetis.',
            'injured' => '',
            'deceased' => '0',
            'evidence' => $evidence,
        ];
    }

    private function submitBrowser(array $payload, ?string $key = self::KEY): TestResponse
    {
        $headers = ['Accept' => 'application/json', 'Content-Type' => 'multipart/form-data'];
        if ($key !== null) {
            $headers['Idempotency-Key'] = $key;
        }

        return $this->post('/report', $payload, $headers);
    }
}
