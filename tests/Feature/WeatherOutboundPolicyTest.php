<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\Support\UsesIsolatedNowcastStorage;
use Tests\TestCase;

class WeatherOutboundPolicyTest extends TestCase
{
    use RefreshDatabase, UsesIsolatedNowcastStorage;

    private const FEED = 'https://www.bmkg.go.id/alerts/nowcast/id';

    private const DETAIL = 'https://www.bmkg.go.id/cap/synthetic-detail.xml';

    private const UNAPPROVED = 'https://unapproved.example.test/synthetic-detail.xml';

    private const TIME = '2026-01-01T00:00:00+00:00';

    public function test_unapproved_origin_is_never_requested_or_persisted(): void
    {
        Http::preventStrayRequests()->fake([
            self::FEED => Http::response($this->feed(self::UNAPPROVED)),
            self::UNAPPROVED => Http::response($this->cap()),
        ]);

        $this->lookup()->assertServiceUnavailable()
            ->assertJsonPath('status', 'unknown')->assertJsonPath('completeness', 'partial')
            ->assertJsonPath('failures', [['code' => 'rss_entry_unresolved', 'count' => 1]])
            ->assertJsonPath('fetched_at', self::TIME)->assertJsonPath('checked_at', self::TIME);

        $this->assertDispatches(self::FEED);
        $this->assertDatabaseCount('weather_warnings', 0);
    }

    #[DataProvider('rejectedDestinations')]
    public function test_rejected_representations_do_not_dispatch(string $destination): void
    {
        Http::preventStrayRequests()->fake([self::FEED => Http::response($this->feed($destination))]);

        $this->lookup()->assertServiceUnavailable()->assertJsonPath('completeness', 'partial')
            ->assertJsonPath('failures.0.code', 'rss_entry_unresolved')->assertJsonCount(0, 'warnings');
        $this->assertDispatches(self::FEED);
        $this->assertDatabaseCount('weather_warnings', 0);
    }

    public static function rejectedDestinations(): array
    {
        return [
            'other BMKG subdomain' => ['https://data.bmkg.go.id/detail.xml'],
            'hostname boundary' => ['https://www.bmkg.go.id.example.test/detail.xml'],
            'HTTP' => ['http://www.bmkg.go.id/detail.xml'],
            'credentials' => ['https://fixture@www.bmkg.go.id/detail.xml'],
            'nondefault port' => ['https://www.bmkg.go.id:444/detail.xml'],
            'ambiguous port' => ['https://www.bmkg.go.id:0443/detail.xml'],
            'IPv4 literal' => ['https://192.0.2.1/detail.xml'],
            'IPv6 literal' => ['https://[2001:db8::1]/detail.xml'],
            'trailing host dot' => ['https://www.bmkg.go.id./detail.xml'],
            'relative' => ['/cap/detail.xml'],
            'invalid percent escape' => ['https://www.bmkg.go.id/%xx'],
            'fragment' => ['https://www.bmkg.go.id/detail.xml#part'],
        ];
    }

    public function test_approved_detail_survives_a_rejected_sibling(): void
    {
        $sent = [];
        Http::preventStrayRequests()->fake(function (Request $request, array $options) use (&$sent) {
            $sent[] = [$request->url(), $options['allow_redirects'] ?? null, $options['verify'] ?? null, $options['timeout']];
            return match ($request->url()) {
                self::FEED => Http::response($this->feed(self::DETAIL, self::UNAPPROVED)),
                self::DETAIL => Http::response($this->cap()),
                default => null,
            };
        });

        $this->lookup()->assertOk()->assertJsonPath('status', 'warning_found')
            ->assertJsonPath('completeness', 'partial')->assertJsonPath('warnings.0.id', 'synthetic-outbound')
            ->assertJsonPath('failures', [['code' => 'rss_entry_unresolved', 'count' => 1]]);
        $this->assertSame([[self::FEED, false, true, 12], [self::DETAIL, false, true, 8]], $sent);
        $this->assertDispatches(self::FEED, self::DETAIL);
        $this->assertDatabaseHas('weather_warnings', ['external_id' => 'synthetic-outbound', 'detail_url' => self::DETAIL]);
        $this->assertDatabaseCount('weather_warnings', 1);
    }

    #[DataProvider('redirectCases')]
    public function test_redirect_responses_are_unresolved_and_never_followed(bool $feedRedirect): void
    {
        $sent = [];
        Http::preventStrayRequests()->fake(function (Request $request, array $options) use ($feedRedirect, &$sent) {
            $sent[] = [$request->url(), $options['allow_redirects'] ?? null, $options['verify'] ?? null];
            $location = ['Location' => 'https://www.bmkg.go.id/cap/synthetic-next.xml'];
            return match ($request->url()) {
                self::FEED => Http::response($this->feed(self::DETAIL), $feedRedirect ? 302 : 200, $feedRedirect ? $location : []),
                self::DETAIL => Http::response($this->cap(), 307, $location),
                default => null,
            };
        });

        $this->lookup()->assertServiceUnavailable()->assertJsonPath('status', 'unknown')
            ->assertJsonPath('completeness', $feedRedirect ? 'unavailable' : 'partial')
            ->assertJsonPath('failures', [$feedRedirect
                ? ['code' => 'feed_retrieval_failed', 'count' => null]
                : ['code' => 'cap_detail_failed', 'count' => 1]])
            ->assertJsonPath('checked_at', self::TIME)->assertJsonPath('fetched_at', $feedRedirect ? null : self::TIME);
        $this->assertSame($feedRedirect ? [[self::FEED, false, true]] : [[self::FEED, false, true], [self::DETAIL, false, true]], $sent);
        $this->assertSame($feedRedirect ? [self::FEED] : [self::FEED, self::DETAIL], $this->dispatchedUrls());
        $this->assertDatabaseCount('weather_warnings', 0);
    }

    public static function redirectCases(): array
    {
        return ['feed' => [true], 'detail' => [false]];
    }

    public function test_pre_policy_cache_snapshot_is_not_used(): void
    {
        $this->travelTo(Carbon::parse(self::TIME));
        Cache::put('bmkg_nowcast_point_v4_'.md5('0,0'), [
            'fetched_at' => self::TIME, 'failures' => [],
            'candidates' => [[
                'id' => 'legacy', 'title' => 'Synthetic', 'description' => '', 'area' => 'Synthetic',
                'published_at' => null, 'effective_at' => self::TIME, 'expires_at' => '2026-01-01T01:00:00+00:00',
                'detail_url' => self::UNAPPROVED,
            ]],
        ], 120);
        Http::preventStrayRequests()->fake([self::FEED => Http::response($this->feed())]);

        $this->lookup()->assertOk()->assertJsonPath('status', 'no_warning_found')
            ->assertJsonPath('completeness', 'complete')->assertJsonCount(0, 'warnings');
        $this->assertDispatches(self::FEED);
    }

    private function lookup()
    {
        $this->travelTo(Carbon::parse(self::TIME));
        $this->refreshNowcast();

        return $this->getJson('/api/weather-warning?lat=0&lng=0');
    }

    private function feed(string ...$links): string
    {
        return '<rss><channel>'.implode('', array_map(fn ($link) =>
            '<item><link>'.htmlspecialchars($link, ENT_XML1).'</link></item>', $links)).'</channel></rss>';
    }

    private function cap(): string
    {
        return '<alert><identifier>synthetic-outbound</identifier><info><effective>2026-01-01T00:00:00Z</effective>'
            .'<expires>2026-01-01T01:00:00Z</expires><area><areaDesc>Area sintetis</areaDesc>'
            .'<polygon>-1,-1 -1,1 1,1 1,-1 -1,-1</polygon></area></info></alert>';
    }

    private function assertDispatches(string ...$urls): void
    {
        $this->assertSame($urls, $this->dispatchedUrls());
    }

    private function dispatchedUrls(): array
    {
        return Http::recorded()->map(fn ($entry) => $entry[0]->url())->all();
    }
}
