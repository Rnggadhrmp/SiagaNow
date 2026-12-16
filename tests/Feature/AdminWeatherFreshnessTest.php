<?php

namespace Tests\Feature;

use App\Models\AdminRole;
use App\Models\User;
use App\Services\BmkgNowcastDestination;
use App\Services\BmkgNowcastSnapshot;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Testing\TestResponse;
use LogicException;
use PDOException;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\Support\UsesIsolatedNowcastStorage;
use Tests\TestCase;

class AdminWeatherFreshnessTest extends TestCase
{
    use RefreshDatabase, UsesIsolatedNowcastStorage;

    private const ADM4 = '13.71.01.1001';
    private const FORECAST = 'https://www.bmkg.go.id/publik/cuaca/*';

    protected function setUp(): void
    {
        parent::setUp();
        $this->travelTo(Carbon::parse('2026-01-15T12:00:00Z'));
        config([
            'app.debug' => false,
            'siaganow.bmkg_adm4' => '',
            'siaganow.demo_mode' => false,
        ]);
        Http::preventStrayRequests()->fake([]);
    }

    public function test_dashboard_renders_expiry_and_classifies_historical_warnings(): void
    {
        $this->signIn();
        $this->warning('Fixture expired', '2026-01-15 11:55:00', '2026-01-15 11:59:59');
        $this->warning('Fixture valid', '2026-01-15 11:59:59', '2026-01-15 12:00:01');
        $this->warning('Fixture future', '2026-01-15 12:00:01', '2026-01-15 12:05:00');
        $this->snapshot(now()->subSecond());
        $response = $this->page('expired')->assertOk();
        $this->assertText($response, 'Fixture expired', 'Fixture valid', 'Fixture future', 'Waktu kedaluwarsa',
            '15 Jan 2026 11:59:59 UTC', 'Kedaluwarsa', 'Dalam masa berlaku', 'Terjadwal', 'Segar', 'Lengkap');
        $this->assertStringContainsString('Kedaluwarsa', $this->row($response, 'Fixture expired'));
        $this->assertStringContainsString('Dalam masa berlaku', $this->row($response, 'Fixture valid'));
        $this->assertStringContainsString('Terjadwal', $this->row($response, 'Fixture future'));
    }

    #[DataProvider('validityCases')]
    public function test_inventory_validity_uses_inclusive_bounds_and_strict_metadata(?string $start, ?string $end, string $state): void
    {
        $this->signIn();
        $this->warning('Fixture validity', $start, $end);
        $fixture = str_replace(' ', '-', $this->dataName());
        $response = $this->page('validity-'.$fixture)->assertOk();
        $this->assertStringContainsString($state, $this->row($response, 'Fixture validity'));
    }

    public static function validityCases(): array
    {
        return [
            'before effective' => ['2026-01-15 12:00:01', '2026-01-15 12:01:00', 'Terjadwal'],
            'at effective' => ['2026-01-15 12:00:00', '2026-01-15 12:01:00', 'Dalam masa berlaku'],
            'after effective and before expiry' => ['2026-01-15 11:59:59', '2026-01-15 12:00:01', 'Dalam masa berlaku'],
            'at expiry' => ['2026-01-15 11:59:00', '2026-01-15 12:00:00', 'Dalam masa berlaku'],
            'after expiry' => ['2026-01-15 11:59:00', '2026-01-15 11:59:59', 'Kedaluwarsa'],
            'missing effective' => [null, '2026-01-15 12:01:00', 'Tidak diketahui'],
            'missing expiry' => ['2026-01-15 11:59:00', null, 'Tidak diketahui'],
            'inverted' => ['2026-01-15 12:01:00', '2026-01-15 11:59:00', 'Tidak diketahui'],
            'unparseable' => ['2026-01-15 11:59:00', 'invalid', 'Tidak diketahui'],
            'invalid calendar' => ['2026-02-30 11:59:00', '2026-03-03 12:01:00', 'Tidak diketahui'],
        ];
    }

    public function test_snapshot_age_and_completeness_are_independent_of_historical_validity(): void
    {
        $this->signIn();
        $this->warning('Fixture historical only', '2026-01-15 11:30:00', '2026-01-15 12:30:00');
        $this->snapshot(now()->subSeconds(119), ['cap_detail_failed' => 1]);
        $partial = $this->page('partial')->assertOk();
        $this->assertText($partial, 'Segar', 'Parsial', 'Dalam masa berlaku', '15 Jan 2026 11:58:01 UTC');
        $this->travel(1)->second();
        $stale = $this->page('stale')->assertOk();
        $this->assertText($stale, 'Kedaluwarsa', 'Tidak tersedia', 'Dalam masa berlaku', '15 Jan 2026 11:58:01 UTC');
        $this->assertFalse(str_contains($stale->getContent(), '>Parsial<'));
        $this->assertDatabaseCount('weather_warnings', 1);
    }

    public function test_missing_and_malformed_snapshots_are_unknown_without_a_false_all_clear(): void
    {
        $this->signIn();
        $this->assertUnavailable($this->page('unavailable')->assertOk());
        $this->snapshot(now(), [], [['untrusted' => 'private snapshot body']]);
        Log::spy();
        $malformed = $this->page('malformed')->assertOk();
        $this->assertUnavailable($malformed);
        $this->assertFalse(str_contains($malformed->getContent(), 'private snapshot body'));
        Log::shouldHaveReceived('warning', ['Admin weather source unavailable', ['component' => 'nowcast_snapshot']])->once();
    }

    public function test_cap_offsets_normalize_and_multi_group_snapshot_is_not_reconstructed_from_rows(): void
    {
        $this->signIn();
        $feed = BmkgNowcastDestination::FEED_URL;
        $single = 'https://www.bmkg.go.id/cap/fixture-single';
        $multi = 'https://www.bmkg.go.id/cap/fixture-multi';
        $first = $this->capInfo('2026-01-15T19:00:00+07:00', '2026-01-15T20:00:00+08:00', 'Fixture offset');
        $second = $this->capInfo('2026-01-15T12:00:00Z', '2026-01-15T12:03:00Z', 'Fixture second area');
        Http::fake([
            $feed => Http::response("<rss><channel><item><title>Fixture canonical</title><link>{$single}</link></item><item><title>Fixture multi</title><link>{$multi}</link></item></channel></rss>"),
            $single => Http::response("<alert><identifier>fixture-single</identifier>{$first}</alert>"),
            $multi => Http::response("<alert><identifier>fixture-multi</identifier>{$first}{$second}</alert>"),
        ]);
        $this->assertSame('complete', $this->refreshNowcast());
        $snapshot = app(BmkgNowcastSnapshot::class)->read();
        $this->assertCount(3, $snapshot['candidates']);
        $this->assertDatabaseCount('weather_warnings', 1);
        $response = $this->page('offset', 0)->assertOk();
        $this->assertText($response, 'Fixture canonical', 'Dalam masa berlaku', '15 Jan 2026 12:00:00 UTC', 'Lengkap');
        $this->assertFalse(str_contains($response->getContent(), 'Fixture multi'));
        $this->assertSame(2, substr_count($this->row($response, 'Fixture canonical'), '<time datetime="2026-01-15T12:00:00+00:00">'));
        Http::assertSentCount(3);
    }

    public function test_warm_forecast_cache_becomes_unavailable_without_refetch_or_demo_substitution(): void
    {
        $this->signIn();
        config(['siaganow.bmkg_adm4' => self::ADM4, 'siaganow.demo_mode' => true]);
        Http::fake([self::FORECAST => Http::response([
            'lokasi' => ['adm4' => self::ADM4, 'desa' => 'Fixture forecast'],
            'data' => [['cuaca' => [[[
                'utc_datetime' => '2026-01-15 12:00:01', 'analysis_date' => '2026-01-15 11:00:00', 't' => 26,
            ]]]]],
        ])]);
        $this->assertText($this->page('forecast-actual', 1)->assertOk(), 'Data aktual BMKG', '1 periode', 'Fixture forecast');
        $this->travel(1)->second();
        $this->assertText($this->page('forecast-boundary')->assertOk(), 'Data aktual BMKG', '1 periode');
        $this->travel(1)->second();
        $expired = $this->page('forecast-expired')->assertOk();
        $this->assertText($expired, 'Tidak ada periode prakiraan BMKG yang masih dapat digunakan', '2026-01-15T12:00:00+00:00', '2026-01-15T12:00:02+00:00');
        $this->assertFalse(str_contains($expired->getContent(), 'Data aktual BMKG'));
        $this->assertFalse(str_contains($expired->getContent(), 'Data demonstrasi'));
        Http::assertSentCount(1);
    }

    public function test_demo_provenance_and_unrelated_source_failures_are_distinguishable(): void
    {
        $this->signIn();
        config(['siaganow.bmkg_adm4' => self::ADM4, 'siaganow.demo_mode' => true]);
        Http::fake([self::FORECAST => Http::response('private provider response', 503)]);
        $this->snapshot(now());
        DB::connection()->beforeExecuting(static function (string $sql): void {
            if (str_contains($sql, '"weather_warnings"')) {
                throw new QueryException('sqlite', 'private SQL', ['private binding'], new PDOException('private detail'));
            }
        });
        Log::spy();
        $response = $this->page('demo', 1)->assertOk();
        $this->assertText($response, 'Data demonstrasi', 'Contoh Data SiagaNow', 'Segar', 'Lengkap', 'Riwayat peringatan tidak tersedia');
        foreach (['private provider response', 'private SQL', 'private binding', 'private detail'] as $private) {
            $this->assertFalse(str_contains($response->getContent(), $private));
        }
        Log::shouldHaveReceived('warning', ['Admin weather source unavailable', ['component' => 'warning_inventory']])->once();
    }

    public function test_unexpected_errors_propagate(): void
    {
        $this->signIn();
        $this->mock(BmkgNowcastSnapshot::class)->shouldReceive('read')->once()->andThrow(new LogicException('Synthetic code fault'));
        $this->withoutExceptionHandling();
        $this->expectException(LogicException::class);
        $this->get(route('admin.weather'));
    }

    public function test_unexpected_forecast_errors_are_not_converted_to_demo_data(): void
    {
        $this->signIn();
        config(['siaganow.bmkg_adm4' => self::ADM4, 'siaganow.demo_mode' => true]);
        Http::fake([self::FORECAST => static fn () => throw new LogicException('Synthetic forecast code fault')]);
        $this->withoutExceptionHandling();
        $this->expectException(LogicException::class);
        $this->get(route('admin.weather'));
    }

    public function test_route_access_and_pagination_remain_compatible(): void
    {
        $this->get(route('admin.weather'))->assertRedirect(route('admin.login'));
        $this->actingAs(User::factory()->create())->get(route('admin.weather'))->assertForbidden();
        $this->signIn('suspended');
        $this->get(route('admin.weather'))->assertForbidden();
        $this->signIn();
        foreach (range(1, 16) as $id) {
            $this->warning("Fixture page {$id}", null, null);
        }
        $this->assertSame(15, substr_count($this->page('pagination-first')->assertOk()->getContent(), '<td>Fixture page '));
        $this->assertSame(1, substr_count($this->page('pagination-second', page: 2)->assertOk()->getContent(), '<td>Fixture page '));
    }

    private function signIn(string $status = 'active'): void
    {
        $admin = User::factory()->create(['name' => 'Weather Fixture', 'account_status' => $status]);
        $admin->adminRoles()->attach(AdminRole::where('slug', 'super-admin')->sole()->id);
        $this->actingAs($admin);
    }

    private function warning(string $title, ?string $effective, ?string $expires): void
    {
        DB::table('weather_warnings')->insert([
            'external_id' => $title, 'title' => $title, 'detail_url' => 'https://example.test/fixture',
            'effective_at' => $effective, 'expires_at' => $expires, 'last_fetched_at' => '2026-01-15 11:59:59',
        ]);
    }

    private function snapshot(Carbon $fetchedAt, array $failures = [], array $candidates = []): void
    {
        $this->publishNowcast(['fetched_at' => $fetchedAt->toIso8601String(), 'failures' => $failures, 'candidates' => $candidates]);
    }

    private function capInfo(string $start, string $end, string $area): string
    {
        return "<info><effective>{$start}</effective><expires>{$end}</expires><area><areaDesc>{$area}</areaDesc><polygon>-5,-5 -5,5 5,5 5,-5 -5,-5</polygon></area></info>";
    }

    private function page(string $name, int $expectedHttpCalls = 0, int $page = 1): TestResponse
    {
        $queries = [];
        $capture = true;
        DB::connection()->beforeExecuting(static function (string $sql) use (&$queries, &$capture): void {
            if ($capture) {
                $queries[] = strtolower(strtok($sql, ' '));
            }
        });
        $calls = Http::recorded()->count();
        try {
            $response = $this->get(route('admin.weather', ['page' => $page]));
        } finally {
            $capture = false;
        }
        $httpCalls = Http::recorded()->count() - $calls;
        $writes = count(array_diff($queries, ['select']));
        $this->assertSame($expectedHttpCalls, $httpCalls);
        $this->assertSame(0, $writes);

        if ($folder = getenv('SIAGANOW_WEATHER_EVIDENCE')) {
            $body = $response->getContent();
            preg_match('~<style>.*?</style>~s', $body, $styles);
            preg_match('~<section class="admin-content">.*?</section>~s', $body, $section);
            $html = '<!doctype html><html lang="id"><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">'
                .($styles[0] ?? '').'<body><main class="admin-main">'.($section[0] ?? '').'</main></body></html>';
            file_put_contents($folder.'/'.$name.'.html', $html);
            file_put_contents($folder.'/queries.jsonl', json_encode([
                'fixture' => $name, 'http' => $response->getStatusCode(), 'queries' => count($queries),
                'writes' => $writes, 'mocked_provider_calls' => $httpCalls,
            ], JSON_THROW_ON_ERROR)."\n", FILE_APPEND | LOCK_EX);
        }

        return $response;
    }

    private function assertUnavailable(TestResponse $response): void
    {
        $this->assertText($response, 'Tidak diketahui', 'Tidak tersedia');
        $this->assertFalse(str_contains($response->getContent(), 'Tidak ada peringatan aktif'));
    }

    private function assertText(TestResponse $response, string ...$markers): void
    {
        foreach ($markers as $marker) {
            $this->assertTrue(str_contains($response->getContent(), $marker), "Missing weather marker: {$marker}");
        }
    }

    private function row(TestResponse $response, string $title): string
    {
        preg_match('~<tr>\s*<td>'.preg_quote($title, '~').'</td>.*?</tr>~s', $response->getContent(), $match);

        return $match[0] ?? '';
    }
}
