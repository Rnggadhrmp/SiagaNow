<?php

namespace Tests\Feature;

use App\Models\AdminAlert;
use App\Models\AdminAuditLog;
use App\Models\AdminRole;
use App\Models\AiCameraSource;
use App\Models\AiDetection;
use App\Models\DisasterReport;
use App\Models\NewsArticle;
use App\Models\Shelter;
use App\Models\User;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Exceptions;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Testing\TestResponse;
use LogicException;
use PDOException;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class AdminDashboardResilienceTest extends TestCase
{
    use RefreshDatabase;

    private const STATS = [
        'users' => 2, 'reports' => 4, 'pendingReports' => 3,
        'verifiedShelters' => 1, 'news' => 2, 'activeAlerts' => 2,
    ];

    protected function setUp(): void
    {
        parent::setUp();
        $this->travelTo(Carbon::parse('2026-01-15T12:00:00Z'));
        config(['app.debug' => false, 'services.flood_ai.ingest_token' => str_repeat('x', 32)]);
        Http::fake([]);
        Http::preventStrayRequests();
        Log::spy();
        Exceptions::fake();
    }

    public function test_healthy_dashboard_preserves_inventory_alert_scope_and_ai_provenance(): void
    {
        $this->seedDashboard();
        $response = $this->dashboard('healthy')->assertOk()
            ->assertViewHas('stats', self::STATS)
            ->assertViewHas('aiCameraCount', 2)
            ->assertViewHas('recentActivity', fn ($activity) => $activity->count() === 8
                && $activity->last()->summary === 'Synthetic audit 3 <fixture>');
        $this->assertMarkup($response, [
            'SIMULASI webcam', 'confidence', 'Synthetic audit 10', e('<fixture>'), route('admin.alerts.index'),
        ], ['<fixture>']);
        $this->assertRenderedCounts($response, self::STATS);
    }

    public function test_empty_dashboard_renders_zero_counts_and_distinct_empty_sections(): void
    {
        $this->signInAdmin();
        $expected = ['users' => 1] + array_fill_keys(array_keys(self::STATS), 0);
        $response = $this->dashboard('empty')->assertOk()
            ->assertViewHas('stats', $expected)
            ->assertViewHas('aiCameraCount', 0);
        $this->assertMarkup($response, ['Menunggu data', 'Belum ada hasil observasi', 'Belum ada aktivitas admin'], ['Tidak tersedia']);
        $this->assertRenderedCounts($response, $expected);
    }

    #[DataProvider('optionalSources')]
    public function test_each_failed_source_leaves_unrelated_dashboard_data_available(string $source, string $component): void
    {
        $this->seedDashboard();
        $response = $this->dashboard($source, [$source])->assertOk();
        $this->assertMarkup($response, [route('admin.alerts.index')], [
            'Synthetic private SQL', 'Synthetic private binding', 'Synthetic private detail',
        ]);
        $this->assertComponentState($response, [$component]);
    }

    public static function optionalSources(): iterable
    {
        foreach (array_keys(self::STATS) as $name) {
            yield $name => [$name, $name];
        }
        yield 'camera count' => ['aiCameraCount', 'aiCameraCount'];
        yield 'AI summary latest detection' => ['aiDetection', 'aiSummary'];
        yield 'AI summary camera relation' => ['aiCameraRelation', 'aiSummary'];
        yield 'activity entries' => ['recentActivity', 'recentActivity'];
        yield 'activity actor relation' => ['activityActor', 'recentActivity'];
    }

    public function test_multiple_query_failures_leave_valid_zero_and_healthy_metrics_visible(): void
    {
        $this->seedDashboard();
        Shelter::query()->delete();
        $response = $this->dashboard('multiple', ['reports', 'aiDetection', 'recentActivity'])->assertOk();
        $this->assertComponentState($response, ['reports', 'aiSummary', 'recentActivity'], ['verifiedShelters' => 0]);
    }

    public function test_unexpected_errors_propagate(): void
    {
        $this->signInAdmin();
        $this->withoutExceptionHandling();
        $this->expectException(LogicException::class);
        $this->expectExceptionMessage('Synthetic application fault');
        $this->dashboard('programming-error', ['news'], programmingError: true);
    }

    public function test_dashboard_still_requires_an_active_account_with_permission(): void
    {
        $this->get(route('admin.dashboard'))->assertRedirect(route('admin.login'));
        $this->actingAs(User::factory()->create())->get(route('admin.dashboard'))->assertForbidden();
        $this->signInAdmin('suspended');
        $this->get(route('admin.dashboard'))->assertForbidden();
    }

    private function assertComponentState(TestResponse $response, array $failed, array $overrides = []): void
    {
        $expected = array_replace(self::STATS, $overrides);
        foreach ($failed as $component) {
            if (array_key_exists($component, $expected)) {
                $expected[$component] = null;
            }
            if ($component === 'aiSummary') {
                Log::shouldHaveReceived('warning', [
                    'Flood AI summary database query failed', ['exception' => QueryException::class],
                ])->once();
            } else {
                Log::shouldHaveReceived('warning', ['Admin dashboard query failed', ['component' => $component]])->once();
            }
        }
        Log::shouldHaveReceived('warning')->times(count($failed));
        $response->assertViewHas('stats', $expected)
            ->assertViewHas('aiCameraCount', fn ($count) => $count === (in_array('aiCameraCount', $failed, true) ? null : 2));
        $this->assertRenderedCounts($response, $expected);
        if (in_array('aiCameraCount', $failed, true)) {
            $this->assertMarkup($response, ['<dt>Sumber kamera terdaftar</dt><dd>Tidak tersedia</dd>']);
        }
        if (in_array('aiSummary', $failed, true)) {
            $response->assertViewHas('aiSummary', fn ($summary) => $summary['service_status'] === 'unavailable'
                && $summary['status'] === 'unknown' && $summary['latest_observation'] === null);
            $this->assertMarkup($response, ['Data observasi tidak tersedia', 'UNKNOWN'], [
                'Belum ada hasil observasi', 'confidence', '0 cm',
            ]);
        } else {
            $this->assertMarkup($response, ['SIMULASI webcam']);
        }
        if (in_array('recentActivity', $failed, true)) {
            $response->assertViewHas('recentActivity', fn ($activity) => $activity === null);
            $this->assertMarkup($response, ['Aktivitas admin tidak tersedia'], ['Belum ada aktivitas admin']);
        } else {
            $this->assertMarkup($response, ['Synthetic audit 10']);
        }
    }

    private function assertMarkup(TestResponse $response, array $required, array $forbidden = []): void
    {
        // Use marker-only failures so PHPUnit never dumps the authenticated HTML.
        $html = $response->getContent();
        foreach ($required as $marker) {
            $this->assertTrue(str_contains($html, $marker), "Missing dashboard marker: {$marker}");
        }
        foreach ($forbidden as $marker) {
            $this->assertFalse(str_contains($html, $marker), "Unexpected dashboard marker: {$marker}");
        }
    }

    private function assertRenderedCounts(TestResponse $response, array $expected): void
    {
        preg_match_all('~<strong class="stat-value">(.*?)</strong>~s', $response->getContent(), $values);
        $this->assertSame(
            array_values(array_map(fn ($count) => $count === null ? 'Tidak tersedia' : number_format($count), $expected)),
            array_map(fn ($html) => trim(strip_tags($html)), $values[1]),
        );
    }

    private function dashboard(string $case, array $failures = [], bool $programmingError = false): TestResponse
    {
        $attempts = [];
        $writes = 0;
        $capture = true;
        DB::connection()->beforeExecuting(function (string $sql) use (&$attempts, &$writes, &$capture, $failures, $programmingError): void {
            if (! $capture) {
                return;
            }
            if (! str_starts_with(strtolower($sql), 'select ')) {
                $writes++;
            }
            $source = $this->querySource($sql);
            $attempts[$source] = ($attempts[$source] ?? 0) + 1;
            if (in_array($source, $failures, true)) {
                if ($programmingError) {
                    throw new LogicException('Synthetic application fault');
                }
                throw new QueryException('sqlite', 'Synthetic private SQL', ['Synthetic private binding'], new PDOException('Synthetic private detail'));
            }
        });

        try {
            $response = $this->get(route('admin.dashboard'));
        } finally {
            $capture = false;
        }
        Http::assertNothingSent();
        $this->assertSame(0, $writes);
        foreach ($failures as $component) {
            $this->assertSame(1, $attempts[$component] ?? 0, $component);
        }
        $this->record($case, $response, $attempts, $writes);

        return $response;
    }

    private function querySource(string $sql): string
    {
        if (preg_match('/^select count\(\*\) as "?aggregate"? from "([^"]+)"/', $sql, $match)) {
            return match ($match[1]) {
                'users' => 'users',
                'disaster_reports' => str_contains($sql, '"status" in') ? 'pendingReports' : 'reports',
                'shelters' => 'verifiedShelters',
                'news_articles' => 'news',
                'admin_alerts' => 'activeAlerts',
                'ai_camera_sources' => 'aiCameraCount',
                default => 'middleware',
            };
        }

        return match (true) {
            str_starts_with($sql, 'select * from "ai_detections"') => str_contains($sql, 'exists') ? 'aiDetection' : 'unusedDetection',
            str_starts_with($sql, 'select * from "ai_camera_sources"') => 'unusedCameraRelation',
            str_contains($sql, 'from "ai_camera_sources"') => 'aiCameraRelation',
            str_contains($sql, 'from "admin_audit_logs"') => 'recentActivity',
            str_starts_with($sql, 'select * from "users" where "users"."id" in') => 'activityActor',
            default => 'middleware',
        };
    }

    private function signInAdmin(string $status = 'active'): User
    {
        $admin = User::factory()->create(['name' => 'Dashboard Fixture', 'account_status' => $status]);
        $admin->adminRoles()->attach(AdminRole::where('slug', 'super-admin')->sole()->id);
        $this->actingAs($admin);

        return $admin;
    }

    private function seedDashboard(): void
    {
        $admin = $this->signInAdmin();
        User::factory()->create(['account_status' => 'suspended']);
        foreach (['submitted', 'pending', 'under_review', 'verified'] as $status) {
            DisasterReport::create([
                'user_id' => $admin->id, 'title' => 'Report fixture', 'description' => 'Synthetic report',
                'latitude' => 0, 'longitude' => 100, 'event_type' => 'Banjir', 'occurred_at' => now(),
                'damage_level' => 'Rendah', 'status' => $status,
            ]);
        }
        Shelter::create(['name' => 'Reviewed shelter', 'verified_at' => now(), 'status' => 'closed']);
        Shelter::create(['name' => 'Unreviewed shelter']);
        foreach (['draft', 'published'] as $status) {
            NewsArticle::create([
                'title' => 'Fixture', 'slug' => $status, 'summary' => 'Synthetic article',
                'body' => 'Synthetic article', 'publication_status' => $status, 'is_simulation' => $status === 'draft',
                'published_at' => $status === 'published' ? now() : null,
            ]);
        }
        foreach ([
            [], ['starts_at' => now(), 'expires_at' => now()],
            ['starts_at' => now()->addSecond()], ['expires_at' => now()->subSecond()],
            ['status' => 'draft'], ['status' => 'closed'], ['is_simulation' => true], ['verified_at' => null],
        ] as $overrides) {
            AdminAlert::create($overrides + [
                'title' => 'Alert fixture', 'hazard_type' => 'banjir', 'risk_level' => 'waspada',
                'description' => 'Synthetic alert', 'affected_area' => 'Fixture', 'source_name' => 'Fixture',
                'source_url' => 'https://example.test/', 'status' => 'active', 'verified_at' => now(), 'is_simulation' => false,
            ]);
        }
        $enabled = AiCameraSource::create(['name' => 'Enabled fixture', 'location' => 'Fixture', 'is_enabled' => true]);
        $disabled = AiCameraSource::create(['name' => 'Disabled fixture', 'location' => 'Fixture', 'is_enabled' => false]);
        AiDetection::create([
            'camera_source_id' => $enabled->id, 'risk_status' => 'warning', 'confidence' => .8,
            'observed_at' => now()->subSecond(), 'is_simulation' => true,
        ]);
        AiDetection::create(['camera_source_id' => $disabled->id, 'risk_status' => 'normal', 'observed_at' => now()]);
        foreach (range(1, 10) as $i) {
            AdminAuditLog::create([
                'actor_user_id' => $admin->id, 'action' => 'fixture.reviewed',
                'summary' => "Synthetic audit {$i} <fixture>", 'created_at' => now()->addSeconds($i),
            ]);
        }
    }

    private function record(string $case, TestResponse $response, array $attempts, int $writes): void
    {
        if (! $folder = getenv('SIAGANOW_DASHBOARD_EVIDENCE')) {
            return;
        }
        file_put_contents($folder.'/queries.jsonl', json_encode([
            'case' => $case, 'http' => $response->getStatusCode(), 'attempts' => $attempts,
            'total' => array_sum($attempts), 'writes' => $writes, 'http_client_requests' => Http::recorded()->count(),
        ], JSON_THROW_ON_ERROR)."\n", FILE_APPEND | LOCK_EX);
        $body = $response->getContent();
        if ($response->getStatusCode() === 500) {
            file_put_contents($folder.'/'.$case.'.html', $body);

            return;
        }
        // Capture only synthetic content and unchanged layout styles, leaving session and form tokens out.
        preg_match('~<style>.*?</style>~s', $body, $styles);
        preg_match('~<section class="admin-content">.*?</section>~s', $body, $section);
        $page = '<!doctype html><html lang="id"><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">'
            .($styles[0] ?? '').'<body><main class="admin-main">'.($section[0] ?? '').'</main></body></html>';
        file_put_contents($folder.'/'.$case.'.html', $page);
    }
}
