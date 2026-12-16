<?php

namespace Tests\Feature;

use App\Services\BmkgForecastService;
use App\Services\BmkgNowcastBudget;
use App\Services\BmkgNowcastDestination;
use App\Services\BmkgNowcastSnapshot;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\Support\UsesIsolatedNowcastStorage;
use Tests\TestCase;

class WeatherCoordinationTest extends TestCase
{
    use RefreshDatabase, UsesIsolatedNowcastStorage;

    #[DataProvider('budgetCases')]
    public function test_nowcast_budget_keeps_coverage_conservative(string $case, int $expectedHttp, int $skipped, int $status): void
    {
        $start = now()->startOfMinute();
        $this->travelTo($start);
        $elapsed = 0.0;
        $this->app->instance(BmkgNowcastBudget::class, new BmkgNowcastBudget(function () use (&$elapsed) {
            return $elapsed;
        }));
        $calls = [];
        $urls = array_map(fn ($n) => "https://www.bmkg.go.id/cap/budget-{$n}", [1, 2, 3]);
        $items = implode('', array_map(fn ($url) => "<item><link>{$url}</link></item>", $urls));
        $cap = '<alert><identifier>budget-valid</identifier><info><effective>'.$start->toIso8601String()
            .'</effective><expires>'.$start->copy()->addHour()->toIso8601String()
            .'</expires><area><areaDesc>Fixture</areaDesc><polygon>-1,-1 -1,1 1,1 1,-1 -1,-1</polygon></area></info></alert>';

        if ($case === 'expires') {
            $this->publishNowcast(['fetched_at' => $start->copy()->subMinute()->toIso8601String(), 'candidates' => [], 'failures' => []]);
        }

        Http::preventStrayRequests()->fake(function ($request, $options) use ($case, $items, $cap, $urls, &$elapsed, &$calls) {
            $calls[] = ['timeout' => $options['timeout'], 'elapsed_at_dispatch' => $elapsed];
            if ($request->url() === BmkgNowcastDestination::FEED_URL) {
                $elapsed = $case === 'before-details' ? 109.5 : 10.0;

                return Http::response("<rss><channel>{$items}</channel></rss>");
            }
            if ($request->url() === $urls[0]) {
                $elapsed = max($elapsed, $case === 'expires' ? 109.0 : 105.25);
                if ($case === 'expires') {
                    $this->travel(120)->seconds();
                }
            } else {
                $elapsed = 110.0;
            }

            return Http::response($cap);
        });

        $refresh = $this->refreshNowcast();
        $lookup = $this->getJson('/api/weather-warning?lat=0&lng=0');
        if ($path = getenv('IMP_BUDGET_MEASURE')) {
            file_put_contents($path, json_encode([
                'fixture'=>$case, 'calls'=>$calls, 'elapsed'=>$elapsed,
                'refresh'=>$refresh, 'http'=>$lookup->getStatusCode(),
                'completeness'=>$lookup->json('completeness'), 'failures'=>$lookup->json('failures'),
            ])."\n", FILE_APPEND | LOCK_EX);
        }

        $lookup->assertStatus($status);
        Http::assertSentCount($expectedHttp);
        if ($case === 'expires') {
            $this->assertSame('failed', $refresh);
            $lookup->assertJsonPath('fetched_at', null)->assertJsonPath('completeness', 'unavailable');
            $this->assertSame($start->copy()->subMinute()->toIso8601String(),
                app(BmkgNowcastSnapshot::class)->read()['fetched_at']);
            $this->assertDatabaseCount('weather_warnings', 0);

            return;
        }

        $this->assertSame('partial', $refresh);
        $lookup->assertJsonPath('completeness', 'partial')
            ->assertJsonPath('failures', [['code' => 'refresh_budget_exceeded', 'count' => $skipped]]);
        if ($status === 200) {
            $lookup->assertJsonPath('warnings.0.id', 'budget-valid');
            $this->assertSame([12, 8, 4], array_column($calls, 'timeout'));
            $this->assertDatabaseCount('weather_warnings', 1);
        } else {
            $lookup->assertJsonPath('status', 'unknown');
            $this->assertDatabaseCount('weather_warnings', 0);
        }
    }

    public static function budgetCases(): array
    {
        return [
            'budget before CAP' => ['before-details', 1, 3, 503],
            'reduced CAP timeout and partial' => ['during-detail', 3, 2, 200],
            'wall-clock expiry during CAP' => ['expires', 2, 0, 503],
        ];
    }

    public function test_older_fetch_is_not_published_and_lock_recovers(): void
    {
        $start = now()->startOfMinute();
        $this->travelTo($start);
        $this->publishNowcast(['fetched_at' => $start->toIso8601String(), 'candidates' => [], 'failures' => []]);
        Http::preventStrayRequests()->fake([BmkgNowcastDestination::FEED_URL => Http::response('<rss><channel/></rss>')]);
        $this->travelTo($start->copy()->subSecond());

        $this->assertSame('failed', $this->refreshNowcast());
        $this->assertSame($start->toIso8601String(), app(BmkgNowcastSnapshot::class)->read()['fetched_at']);
        $this->travelTo($start->copy()->addSecond());
        $this->assertSame('complete', $this->refreshNowcast());
        $this->assertSame($start->copy()->addSecond()->toIso8601String(), app(BmkgNowcastSnapshot::class)->read()['fetched_at']);
    }

    public function test_forecast_recovers_from_provider_exception_and_reuses_warm_snapshot(): void
    {
        config([
            'siaganow.bmkg_adm4' => '13.71.01.1001',
            'siaganow.demo_mode' => false,
        ]);
        $this->travelTo(now()->startOfMinute());
        Http::preventStrayRequests()->fake([
            'https://www.bmkg.go.id/publik/cuaca/*' => Http::sequence()->push('', 503)->push([
                'lokasi' => ['adm4' => '13.71.01.1001'],
                'data' => [['cuaca' => [[['utc_datetime' => now('UTC')->addHour()->format('Y-m-d H:i:s')]]]]],
            ]),
        ]);

        $service = app(BmkgForecastService::class);
        $this->assertSame('unavailable', $service->getForecast()['status']);
        $this->assertSame('available', $service->getForecast()['status']);
        $this->assertSame('available', $service->getForecast()['status']);
        Http::assertSentCount(2);
    }
}
