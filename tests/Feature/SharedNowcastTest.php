<?php

namespace Tests\Feature;

use App\Services\BmkgNowcastDestination;
use App\Services\BmkgNowcastSnapshot;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Support\Facades\Artisan;
use Tests\Support\UsesIsolatedNowcastStorage;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class SharedNowcastTest extends TestCase
{
    use RefreshDatabase, UsesIsolatedNowcastStorage;

    private int $snapshotReads = 0;

    public function test_shared_snapshot_measurements(): void
    {
        $this->travelTo(now()->startOfMinute());
        $store = app(BmkgNowcastSnapshot::class);
        $this->partialMock(BmkgNowcastSnapshot::class)->shouldReceive('read')->andReturnUsing(function () use ($store) {
            $this->snapshotReads++;

            return $store->read();
        });

        $this->measure('missing', fn () => $this->lookup(0)->assertServiceUnavailable()
            ->assertJsonPath('completeness', 'unavailable'));
        $this->fakeSource(0, 1, 10, 30);
        foreach ([0, 1, 10, 30] as $count) {
            $this->travel(1)->seconds();
            $this->measure("refresh_{$count}", function () {
                $this->assertSame(0, Artisan::call('weather:refresh-nowcast'));
            }, $count + 1, $count);
            $this->assertDatabaseCount('weather_warnings', $count);
            if ($count === 10) {
                foreach (['cold' => 0, 'distinct_1' => 1, 'distinct_2' => 2, 'warm' => 0] as $label => $lat) {
                    $this->measure($label, fn () => $this->lookup($lat)->assertOk()
                        ->assertJsonPath('status', 'warning_found')->assertJsonCount(10, 'warnings'));
                }
                $this->measure('outside', fn () => $this->lookup(6)->assertOk()->assertJsonPath('status', 'no_warning_found'));
                $this->travel(2)->minutes();
                $this->measure('expired', fn () => $this->lookup(0)->assertServiceUnavailable()
                    ->assertJsonPath('fetched_at', null)->assertJsonPath('completeness', 'unavailable'));
            }
        }
    }

    public function test_failed_refresh_preserves_previous_snapshot_freshness_and_recovers(): void
    {
        $this->travelTo(now()->startOfMinute());
        $start = now()->toIso8601String();
        Http::preventStrayRequests()->fake([
            BmkgNowcastDestination::FEED_URL => Http::sequence()
                ->push('<rss><channel/></rss>')->push('', 503)->push('<rss><channel/></rss>'),
        ]);
        $this->assertSame(0, Artisan::call('weather:refresh-nowcast'));
        $this->travel(1)->minutes();
        $this->assertSame(1, Artisan::call('weather:refresh-nowcast'));
        $this->lookup(0)->assertOk()->assertJsonPath('fetched_at', $start);
        $this->travel(1)->minutes();
        $this->lookup(0)->assertServiceUnavailable()->assertJsonPath('fetched_at', null);
        Http::assertSentCount(2);
        $this->assertSame(0, Artisan::call('weather:refresh-nowcast'));
        $this->lookup(0)->assertOk()->assertJsonPath('fetched_at', now()->toIso8601String());
        Http::assertSentCount(3);
    }

    public function test_scheduler_registration_and_refresh_lock_prevent_overlap(): void
    {
        $events = collect(app(Schedule::class)->events());
        $event = $events->sole(fn ($event) => str_contains($event->command ?? '', 'weather:refresh-nowcast'));
        $this->assertSame('* * * * *', $event->expression);
        $this->assertTrue($event->withoutOverlapping);
        $this->assertSame(10, $event->expiresAt);

        Http::preventStrayRequests()->fake();
        app(BmkgNowcastSnapshot::class)->withRefreshLock(function () {
            $this->assertSame(1, Artisan::call('weather:refresh-nowcast'));
            $this->assertStringContainsString('overlapping', Artisan::output());

            return 'complete';
        });
        Http::assertNothingSent();
        $this->assertDatabaseCount('weather_warnings', 0);
    }

    public function test_snapshot_publication_failure_returns_failure_and_get_stays_read_only(): void
    {
        $this->fakeSource(0);
        $this->partialMock(BmkgNowcastSnapshot::class)->shouldReceive('publish')->once()
            ->andThrow(new \RuntimeException('synthetic write failure'));
        $this->assertSame(1, Artisan::call('weather:refresh-nowcast'));
        Http::assertSentCount(1);
        $this->lookup(0)->assertServiceUnavailable()->assertJsonPath('completeness', 'unavailable');
        Http::assertSentCount(1);
        $this->assertDatabaseCount('weather_warnings', 0);
    }

    public function test_get_rejects_bad_coordinates_without_reading_snapshot(): void
    {
        $this->mock(BmkgNowcastSnapshot::class)->shouldNotReceive('read');
        Http::preventStrayRequests()->fake();
        $this->getJson('/api/weather-warning?lat=91&lng=0')->assertUnprocessable();
        Http::assertNothingSent();
    }

    private function fakeSource(int ...$counts): void
    {
        $items = [];
        $responses = [];
        for ($i = 0; $i < max($counts); $i++) {
            $url = "https://www.bmkg.go.id/cap/shared-{$i}";
            $items[] = "<item><link>{$url}</link></item>";
            $start = now()->subMinute()->toIso8601String();
            $end = now()->addMinutes(10)->toIso8601String();
            $responses[$url] = Http::response("<alert><identifier>shared-{$i}</identifier><info><effective>{$start}</effective><expires>{$end}</expires><area><areaDesc>Fixture</areaDesc><polygon>-5,-5 -5,5 5,5 5,-5 -5,-5</polygon></area></info></alert>");
        }
        $feed = Http::sequence();
        foreach ($counts as $count) {
            $body = implode('', array_slice($items, 0, $count));
            $feed->push("<rss><channel>{$body}</channel></rss>");
        }
        Http::preventStrayRequests()->fake([BmkgNowcastDestination::FEED_URL => $feed] + $responses);
    }

    private function lookup(int $lat): \Illuminate\Testing\TestResponse
    {
        return $this->getJson("/api/weather-warning?lat={$lat}&lng=0");
    }

    private function measure(string $label, callable $callback, int $expectedHttp = 0, int $expectedWrites = 0): void
    {
        DB::enableQueryLog();
        DB::flushQueryLog();
        $start = hrtime(true);
        $reads = $this->snapshotReads;
        $before = Http::recorded()->count();
        $response = $callback();
        $elapsed = (hrtime(true) - $start) / 1e6;
        $queries = array_column(DB::getQueryLog(), 'query');
        DB::disableQueryLog();
        $writes = array_values(array_filter($queries, fn ($sql) => preg_match('/^(insert|update|delete)\b.*weather_warnings/i', $sql)));
        $requests = Http::recorded()->slice($before)->map(fn ($pair) => $pair[0]->url())->values()->all();
        $data = ['label' => $label, 'http' => count($requests), 'sql' => count($queries),
            'writes' => count($writes), 'reads' => $this->snapshotReads - $reads, 'ms' => round($elapsed, 3), 'dispatches' => $requests,
            'mutation_sql' => array_values(array_unique($writes))];
        if ($response instanceof \Illuminate\Testing\TestResponse) {
            $data['response'] = array_intersect_key($response->json(), array_flip(['status', 'completeness', 'fetched_at', 'checked_at', 'failures']));
            $data['response_http'] = $response->getStatusCode();
        }
        $this->assertSame($expectedHttp, $data['http']);
        $this->assertSame($expectedWrites, $data['writes']);
        if ($response instanceof \Illuminate\Testing\TestResponse) {
            $this->assertSame(0, $data['sql']);
            $this->assertSame(1, $data['reads']);
        }
        if ($path = getenv('IMP_NOWCAST_MEASURE')) {
            file_put_contents($path, json_encode($data)."\n", FILE_APPEND | LOCK_EX);
        }
    }
}

