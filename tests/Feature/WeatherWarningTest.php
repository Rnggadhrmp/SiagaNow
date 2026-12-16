<?php

namespace Tests\Feature;

use App\Models\WeatherWarning;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Testing\TestResponse;
use Monolog\Handler\TestHandler;
use Monolog\Logger as MonologLogger;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\Support\UsesIsolatedNowcastStorage;
use Tests\TestCase;

class WeatherWarningTest extends TestCase
{
    use RefreshDatabase, UsesIsolatedNowcastStorage;

    private const OUTSIDE = '10,10 10,11 11,11 11,10 10,10';

    private const INSIDE = '-1,-1 -1,1 1,1 1,-1 -1,-1';

    private const INSIDE_WIDE = '-2,-2 -2,2 2,2 2,-2 -2,-2';

    private const FIRST_START = '2026-01-01T00:00:00+00:00';

    private const FIRST_END = '2026-01-01T02:00:00+00:00';

    private const SECOND_START = '2026-01-01T03:00:00+00:00';

    private const SECOND_END = '2026-01-01T04:00:00+00:00';

    private const PRIVACY_LAT = '0.1234567';

    private const PRIVACY_LNG = '0.7654321';

    private const PRIVACY_CANARY = 'synthetic-privacy-secret';

    public function test_active_outside_area_does_not_activate_future_inside_area(): void
    {
        $this->checkCap('aud11-before-effective', $this->aud11Cap(), '2026-01-01T01:00:00Z')
            ->assertOk()->assertJsonPath('status', 'no_warning_found')->assertJsonCount(0, 'warnings');
        $this->assertDatabaseCount('weather_warnings', 0);
    }

    public function test_later_active_info_returns_its_own_metadata(): void
    {
        $this->checkCap('aud11-after-effective', $this->aud11Cap(), '2026-01-01T03:30:00Z')
            ->assertOk()->assertJsonPath('status', 'warning_found')->assertJsonCount(1, 'warnings')
            ->assertJsonPath('warnings.0.id', 'synthetic')
            ->assertJsonPath('warnings.0.area', 'Inside future')
            ->assertJsonPath('warnings.0.effective_at', self::SECOND_START)
            ->assertJsonPath('warnings.0.expires_at', self::SECOND_END);
        $this->assertDatabaseCount('weather_warnings', 0);
    }

    public function test_two_areas_in_one_info_retain_their_own_polygons_and_descriptions(): void
    {
        $info = $this->info('Met', self::FIRST_START, self::FIRST_END, [
            $this->area('Outside', [self::OUTSIDE]),
            $this->area('Inside', [self::INSIDE]),
        ]);

        $this->checkCap('two-areas', $this->alert('two-areas', $info))
            ->assertOk()->assertJsonPath('status', 'warning_found')->assertJsonCount(1, 'warnings')
            ->assertJsonPath('warnings.0.id', 'two-areas')
            ->assertJsonPath('warnings.0.area', 'Inside')
            ->assertJsonPath('warnings.0.effective_at', self::FIRST_START)
            ->assertJsonPath('warnings.0.expires_at', self::FIRST_END);
        $this->assertDatabaseCount('weather_warnings', 0);
    }

    public function test_namespaced_single_area_retains_multiple_polygons_and_persists_its_own_metadata(): void
    {
        $cap = $this->alert('namespaced', $this->info('Met', self::FIRST_START, self::FIRST_END, [
            $this->area('Area namespaced', [self::OUTSIDE, self::INSIDE, self::INSIDE_WIDE]),
        ]));
        $cap = preg_replace('/<(\/?)([A-Za-z]+)/', '<$1cap:$2', $cap);
        $cap = str_replace('<cap:alert>', '<cap:alert xmlns:cap="urn:oasis:names:tc:emergency:cap:1.2">', $cap);

        $this->checkCap('namespaced', $cap)->assertOk()
            ->assertJsonPath('status', 'warning_found')->assertJsonCount(1, 'warnings')
            ->assertJsonPath('warnings.0.id', 'namespaced')
            ->assertJsonPath('warnings.0.area', 'Area namespaced')
            ->assertJsonPath('warnings.0.effective_at', self::FIRST_START)
            ->assertJsonPath('warnings.0.expires_at', self::FIRST_END);

        $warning = WeatherWarning::query()->sole();
        $this->assertSame('namespaced', $warning->external_id);
        $this->assertSame('Area namespaced', $warning->area_description);
        $this->assertSame('Met', $warning->category);
        $this->assertSame(self::FIRST_START, $warning->effective_at->toIso8601String());
        $this->assertSame(self::FIRST_END, $warning->expires_at->toIso8601String());
        $this->assertSame([self::OUTSIDE, self::INSIDE, self::INSIDE_WIDE], $warning->polygons);
    }

    public function test_distinct_overlapping_groups_keep_the_alert_id_without_duplicate_entries_or_overwrite(): void
    {
        $existing = WeatherWarning::create([
            'external_id' => 'overlap', 'title' => 'Stored snapshot', 'area_description' => 'Stored area',
            'detail_url' => 'https://audit.test/previous', 'polygons' => [self::OUTSIDE],
        ]);
        $storedSnapshot = $existing->fresh()->getRawOriginal();
        $first = $this->info('Met', self::FIRST_START, self::FIRST_END, [
            $this->area('First match', [self::INSIDE, self::INSIDE_WIDE]),
            $this->area('First match', [self::INSIDE]),
            $this->area('Second area', [self::INSIDE]),
        ]);
        $second = $this->info('Safety', self::FIRST_START, self::SECOND_END, [
            $this->area('Later expiry', [self::INSIDE]),
        ]);

        $this->checkCap('overlap', $this->alert('overlap', $first.$second))
            ->assertOk()->assertJsonPath('status', 'warning_found')->assertJsonCount(3, 'warnings')
            ->assertJsonPath('warnings.0.id', 'overlap')->assertJsonPath('warnings.0.area', 'First match')
            ->assertJsonPath('warnings.0.effective_at', self::FIRST_START)->assertJsonPath('warnings.0.expires_at', self::FIRST_END)
            ->assertJsonPath('warnings.1.id', 'overlap')->assertJsonPath('warnings.1.area', 'Second area')
            ->assertJsonPath('warnings.1.effective_at', self::FIRST_START)->assertJsonPath('warnings.1.expires_at', self::FIRST_END)
            ->assertJsonPath('warnings.2.id', 'overlap')->assertJsonPath('warnings.2.area', 'Later expiry')
            ->assertJsonPath('warnings.2.effective_at', self::FIRST_START)->assertJsonPath('warnings.2.expires_at', self::SECOND_END);
        $this->assertDatabaseCount('weather_warnings', 1);
        $this->assertSame($storedSnapshot, $existing->fresh()->getRawOriginal());
    }

    public function test_single_info_keeps_the_public_response_and_storage_shape(): void
    {
        $info = $this->info('Met', self::FIRST_START, self::FIRST_END, [
            $this->area('Single CAP area', [self::INSIDE]),
        ]);
        $this->checkCap('single', $this->alert('single', $info))->assertOk()
            ->assertJsonPath('status', 'warning_found')->assertJsonPath('source', 'BMKG')
            ->assertJsonPath('location.lat', 0)->assertJsonPath('location.lng', 0)
            ->assertJsonPath('checked_at', '2026-01-01T01:00:00+00:00')
            ->assertJsonPath('warnings', [[
                'id' => 'single', 'title' => 'Fixture', 'description' => 'Synthetic alert',
                'area' => 'Single CAP area', 'published_at' => null,
                'effective_at' => self::FIRST_START, 'expires_at' => self::FIRST_END,
                'detail_url' => 'https://www.bmkg.go.id/cap/single',
            ]]);
        $warning = WeatherWarning::query()->sole();
        $this->assertSame('single', $warning->external_id);
        $this->assertSame([self::INSIDE], $warning->polygons);
    }

    #[DataProvider('unsupportedAreas')]
    public function test_unsupported_structure_is_unknown_without_a_verified_match(string $fixture, string $unsupported): void
    {
        $supported = $this->info('Met', self::FIRST_START, self::FIRST_END, [
            $this->area('Outside', [self::OUTSIDE]),
        ]);
        $this->checkCap($fixture, $this->alert($fixture, $supported.$unsupported))
            ->assertServiceUnavailable()->assertJsonPath('status', 'unknown')->assertJsonCount(0, 'warnings');
        $this->assertDatabaseCount('weather_warnings', 0);
    }

    public static function unsupportedAreas(): array
    {
        return [
            'info without area' => ['missing-area', '<info><category>Met</category></info>'],
            'polygon misplaced under info' => ['misplaced', '<info><polygon>'.self::INSIDE.'</polygon><area><areaDesc>Misplaced</areaDesc></area></info>'],
            'unsupported circle next to outside polygon' => ['circle', '<info><area><areaDesc>Circle</areaDesc><polygon>'.self::OUTSIDE.'</polygon><circle>0,0 10</circle></area></info>'],
        ];
    }

    #[DataProvider('invalidValidityWindows')]
    public function test_unverifiable_validity_is_unknown_and_not_persisted(string $fixture, ?string $effective, ?string $expires): void
    {
        $info = $this->info('Met', $effective, $expires, [$this->area('Unverified area', [self::INSIDE])]);

        $this->checkCap($fixture, $this->alert($fixture, $info), '2026-01-01T00:30:00Z')
            ->assertServiceUnavailable()->assertJsonPath('status', 'unknown')->assertJsonCount(0, 'warnings');
        $this->assertDatabaseCount('weather_warnings', 0);
    }

    public static function invalidValidityWindows(): array
    {
        return [
            'AUD-10 malformed expiry' => ['malformed-expiry', '2026-01-01T00:00:00Z', 'not-a-timestamp'],
            'missing effective' => ['missing-effective', null, self::FIRST_END],
            'missing expiry' => ['missing-expiry', self::FIRST_START, null],
            'blank expiry' => ['blank-expiry', self::FIRST_START, '   '],
            'relative effective' => ['relative-effective', 'yesterday', self::FIRST_END],
            'impossible calendar date' => ['impossible-date', '2025-02-29T00:00:00Z', self::FIRST_END],
            'missing timezone' => ['no-timezone', '2026-01-01T00:00:00', self::FIRST_END],
            'unknown offset' => ['unknown-offset', '2026-01-01T00:00:00-00:00', self::FIRST_END],
            'invalid offset hours' => ['offset-hours', '2026-01-01T00:00:00+25:00', self::FIRST_END],
            'invalid offset minutes' => ['offset-minutes', '2026-01-01T00:00:00+07:60', self::FIRST_END],
            'offset outside civil range' => ['offset-range', '2026-01-01T00:00:00+14:01', self::FIRST_END],
            'invalid hour' => ['invalid-hour', '2025-12-31T24:00:00Z', self::FIRST_END],
            'inverted instants with different offsets' => ['inverted', self::FIRST_START, '2026-01-01T06:59:59+07:00'],
        ];
    }

    #[DataProvider('equivalentTimezoneWindows')]
    public function test_equivalent_offsets_match_at_expiry_and_store_utc(string $fixture, string $effective, string $expires): void
    {
        $info = $this->info('Met', $effective, $expires, [$this->area('Matched at expiry', [self::INSIDE])]);

        $this->checkCap($fixture, $this->alert($fixture, $info), self::FIRST_END)
            ->assertOk()->assertJsonPath('status', 'warning_found')->assertJsonCount(1, 'warnings')
            ->assertJsonPath('warnings.0.effective_at', Carbon::parse($effective)->toIso8601String())
            ->assertJsonPath('warnings.0.expires_at', Carbon::parse($expires)->toIso8601String());

        $warning = WeatherWarning::query()->sole();
        $this->assertSame(self::FIRST_START, $warning->effective_at->toIso8601String());
        $this->assertSame(self::FIRST_END, $warning->expires_at->toIso8601String());
    }

    public static function equivalentTimezoneWindows(): array
    {
        return [
            'UTC' => ['utc-expiry', '2026-01-01T00:00:00Z', '2026-01-01T02:00:00Z'],
            'plus seven' => ['plus-seven', '2026-01-01T07:00:00+07:00', '2026-01-01T09:00:00+07:00'],
            'plus eight' => ['plus-eight', '2026-01-01T08:00:00+08:00', '2026-01-01T10:00:00+08:00'],
            'plus nine' => ['plus-nine', '2026-01-01T09:00:00+09:00', '2026-01-01T11:00:00+09:00'],
        ];
    }

    #[DataProvider('windowBoundaries')]
    public function test_valid_window_boundaries(string $fixture, string $at, string $status, int $count): void
    {
        $info = $this->info('Met', self::FIRST_START, self::FIRST_END, [$this->area('Boundary area', [self::INSIDE])]);

        $this->checkCap($fixture, $this->alert($fixture, $info), $at)
            ->assertOk()->assertJsonPath('status', $status)->assertJsonCount($count, 'warnings');
    }

    public static function windowBoundaries(): array
    {
        return [
            'before effective' => ['future', '2025-12-31T23:59:59Z', 'no_warning_found', 0],
            'exact effective' => ['at-effective', self::FIRST_START, 'warning_found', 1],
            'after expiry' => ['expired', '2026-01-01T02:00:01Z', 'no_warning_found', 0],
        ];
    }

    public function test_invalid_info_does_not_borrow_validity_from_an_outside_area(): void
    {
        $outside = $this->info('Met', self::FIRST_START, self::FIRST_END, [$this->area('Outside valid', [self::OUTSIDE])]);
        $invalid = $this->info('Met', self::FIRST_START, null, [$this->area('Inside invalid', [self::INSIDE])]);

        $this->checkCap('mixed-no-match', $this->alert('mixed-no-match', $outside.$invalid))
            ->assertServiceUnavailable()->assertJsonPath('status', 'unknown')->assertJsonCount(0, 'warnings');
        $this->assertDatabaseCount('weather_warnings', 0);
    }

    public function test_invalid_info_does_not_suppress_independent_match_or_change_rss_publication_time(): void
    {
        $invalid = $this->info('Met', null, self::FIRST_END, [$this->area('Inside invalid', [self::INSIDE])]);
        $valid = $this->info('Met', self::FIRST_START, self::FIRST_END, [$this->area('Inside valid', [self::INSIDE])]);

        $this->checkCap('mixed-match', $this->alert('mixed-match', $invalid.$valid), pubDate: 'Thu, 01 Jan 2026 07:30:00 +0700')
            ->assertOk()->assertJsonPath('status', 'warning_found')->assertJsonCount(1, 'warnings')
            ->assertJsonPath('warnings.0.id', 'mixed-match')->assertJsonPath('warnings.0.area', 'Inside valid')
            ->assertJsonPath('warnings.0.effective_at', self::FIRST_START)
            ->assertJsonPath('warnings.0.expires_at', self::FIRST_END)
            ->assertJsonPath('warnings.0.published_at', '2026-01-01T07:30:00+07:00');
        $this->assertDatabaseCount('weather_warnings', 0);
    }

    public function test_invalid_update_leaves_historical_record_untouched(): void
    {
        $existing = WeatherWarning::create([
            'external_id' => 'invalid-update', 'title' => 'Prior record', 'area_description' => 'Prior area',
            'detail_url' => 'https://audit.test/previous', 'polygons' => [self::OUTSIDE],
        ]);
        $snapshot = $existing->fresh()->getRawOriginal();
        $invalid = $this->info('Met', self::FIRST_START, null, [$this->area('Inside invalid', [self::INSIDE])]);

        $this->checkCap('invalid-update', $this->alert('invalid-update', $invalid))
            ->assertServiceUnavailable()->assertJsonPath('status', 'unknown');
        $this->assertSame($snapshot, $existing->fresh()->getRawOriginal());
    }

    public function test_cache_rechecks_warning_at_and_after_expiry_without_http_or_writes(): void
    {
        $fixture = 'cache-expiry';
        $this->fakeCacheFeed($fixture, $this->cacheAlert($fixture));
        DB::enableQueryLog();

        $this->refreshAt('00:00:00');
        $this->cacheCheck($fixture, '00:00:00')->assertOk()->assertJsonPath('status', 'warning_found');
        Http::assertSentCount(2);
        $this->assertCount(1, $this->warningWrites());
        DB::flushQueryLog();

        $this->cacheCheck($fixture, '00:00:29')->assertOk()->assertJsonPath('status', 'warning_found')
            ->assertJsonPath('warnings.0.expires_at', '2026-01-01T00:00:30+00:00');
        $this->cacheCheck($fixture, '00:00:30')->assertOk()->assertJsonPath('status', 'warning_found');
        $this->cacheCheck($fixture, '00:01:00')->assertOk()->assertJsonPath('status', 'no_warning_found')
            ->assertJsonCount(0, 'warnings')->assertJsonPath('fetched_at', self::FIRST_START)
            ->assertJsonPath('checked_at', '2026-01-01T00:01:00+00:00');
        Http::assertSentCount(2);
        $this->assertSame([], $this->warningWrites());
    }

    public function test_cache_preserves_future_candidates_and_evaluates_distinct_windows(): void
    {
        $fixture = 'cache-mixed-windows';
        $active = $this->info('Met', self::FIRST_START, '2026-01-01T00:00:30Z', [$this->area('First', [self::INSIDE])]);
        $future = $this->info('Met', '2026-01-01T07:00:20+07:00', '2026-01-01T08:00:50+08:00', [$this->area('Second', [self::INSIDE])]);
        $expired = $this->info('Met', '2025-12-31T22:00:00Z', '2026-01-01T08:59:59+09:00', [$this->area('Expired', [self::INSIDE])]);
        $this->fakeCacheFeed($fixture, $this->alert($fixture, $active.$future.$expired));

        $this->refreshAt('00:00:00');
        $this->cacheCheck($fixture, '00:00:00')->assertOk()->assertJsonCount(1, 'warnings')
            ->assertJsonPath('warnings.0.area', 'First');
        $this->cacheCheck($fixture, '00:00:19')->assertOk()->assertJsonCount(1, 'warnings')
            ->assertJsonPath('warnings.0.area', 'First');
        $this->cacheCheck($fixture, '00:00:20')->assertOk()->assertJsonCount(2, 'warnings')
            ->assertJsonPath('warnings.0.area', 'First')->assertJsonPath('warnings.1.area', 'Second')
            ->assertJsonPath('warnings.1.effective_at', '2026-01-01T07:00:20+07:00')
            ->assertJsonPath('warnings.1.expires_at', '2026-01-01T08:00:50+08:00')
            ->assertJsonPath('fetched_at', self::FIRST_START)->assertJsonPath('checked_at', '2026-01-01T00:00:20+00:00');
        $this->cacheCheck($fixture, '00:00:31')->assertOk()->assertJsonCount(1, 'warnings')
            ->assertJsonPath('warnings.0.area', 'Second');
        Http::assertSentCount(2);
    }

    #[DataProvider('unresolvedCacheFixtures')]
    public function test_expiring_last_match_in_an_incomplete_snapshot_yields_unknown(string $fixture, string $variant, int $httpCount): void
    {
        $valid = $this->info('Met', self::FIRST_START, '2026-01-01T00:00:30Z', [$this->area('Verified', [self::INSIDE])]);
        $cap = match ($variant) {
            'repeated-validity' => $this->alert($fixture, $valid.str_replace(
                '</expires>', '</expires><expires>'.self::FIRST_END.'</expires>', $valid
            )),
            'geometry' => $this->alert($fixture, $this->info('Met', self::FIRST_START, '2026-01-01T00:00:30Z', [
                $this->area('Verified', [self::INSIDE, 'invalid-polygon']),
            ])),
            default => $this->alert($fixture, $valid),
        };
        $this->fakeCacheFeed($fixture, $cap, repeats: $variant === 'truncated' ? 31 : 1, failedDetail: $variant === 'detail');

        $this->refreshAt('00:00:00');
        $this->cacheCheck($fixture, '00:00:00')->assertOk()->assertJsonPath('status', 'warning_found')
            ->assertJsonCount(1, 'warnings')->assertJsonPath('warnings.0.area', 'Verified');
        $this->cacheCheck($fixture, '00:01:00')->assertServiceUnavailable()
            ->assertJsonPath('status', 'unknown')->assertJsonCount(0, 'warnings')
            ->assertJsonPath('fetched_at', self::FIRST_START);
        Http::assertSentCount($httpCount);
    }

    public static function unresolvedCacheFixtures(): array
    {
        return [
            'repeated CAP expiry' => ['cache-repeated-validity', 'repeated-validity', 2],
            'invalid sibling polygon' => ['cache-geometry', 'geometry', 2],
            'failed detail' => ['cache-detail-failure', 'detail', 3],
            'truncated feed' => ['cache-truncated', 'truncated', 31],
        ];
    }

    public function test_shared_snapshot_expires_and_explicit_refresh_replaces_it(): void
    {
        $fixture = 'cache-refresh';
        $this->fakeCacheFeed($fixture, $this->cacheAlert($fixture), $this->cacheAlert('refreshed', self::SECOND_END));

        $this->refreshAt('00:00:00');
        $this->cacheCheck($fixture, '00:00:00')->assertOk()->assertJsonPath('warnings.0.id', $fixture);
        $this->cacheCheck($fixture, '00:01:59')->assertOk()->assertJsonPath('status', 'no_warning_found')
            ->assertJsonPath('fetched_at', self::FIRST_START);
        Http::assertSentCount(2);

        $this->cacheCheck($fixture, '00:02:00')->assertServiceUnavailable()
            ->assertJsonPath('fetched_at', null);
        Http::assertSentCount(2);
        $this->refreshAt('00:02:00');
        $this->cacheCheck($fixture, '00:02:00')->assertOk()->assertJsonPath('warnings.0.id', 'refreshed')
            ->assertJsonPath('fetched_at', '2026-01-01T00:02:00+00:00')
            ->assertJsonPath('checked_at', '2026-01-01T00:02:00+00:00');
        Http::assertSentCount(4);
    }

    public function test_legacy_point_response_is_ignored(): void
    {
        $fixture = 'cache-legacy';
        $this->travelTo(Carbon::parse(self::FIRST_START));
        Cache::put('bmkg_nowcast_point_'.md5('0,0'), [
            'status' => 'warning_found', 'message' => 'Legacy snapshot', 'warnings' => [['id' => 'legacy']],
        ], 120);
        $this->fakeCacheFeed($fixture, $this->cacheAlert($fixture));

        $this->refreshAt('00:01:00');
        $this->cacheCheck($fixture, '00:01:00')->assertOk()->assertJsonPath('status', 'no_warning_found')
            ->assertJsonCount(0, 'warnings')->assertJsonPath('fetched_at', '2026-01-01T00:01:00+00:00');
        Http::assertSentCount(2);
    }

    public function test_malformed_cached_candidate_cannot_become_active(): void
    {
        $this->travelTo(Carbon::parse(self::FIRST_START));
        $this->publishNowcast([
            'fetched_at' => self::FIRST_START, 'failures' => [],
            'candidates' => [[
                'id' => 'broken', 'title' => 'Broken', 'description' => '', 'area' => 'Inside',
                'published_at' => null, 'effective_at' => self::FIRST_START, 'expires_at' => 'tomorrow',
                'detail_url' => 'https://www.bmkg.go.id/cap/broken',
                'category' => null, 'geometry' => [[[0, 0], [1, 0], [0, 1]]],
            ]],
        ]);
        Http::preventStrayRequests()->fake();

        $this->cacheCheck('cache-malformed', '00:00:10')->assertServiceUnavailable()
            ->assertJsonPath('status', 'unknown')->assertJsonPath('fetched_at', null)->assertJsonCount(0, 'warnings');
        Http::assertNothingSent();
        $this->assertDatabaseCount('weather_warnings', 0);
    }

    public function test_failed_feed_does_not_report_successful_retrieval_time(): void
    {
        Http::preventStrayRequests()->fake([
            'https://www.bmkg.go.id/alerts/nowcast/id' => Http::response('', 503),
        ]);

        $this->refreshAt('00:00:00');
        $this->cacheCheck('cache-provider-failure', '00:00:00')->assertServiceUnavailable()
            ->assertJsonPath('status', 'unknown')->assertJsonPath('fetched_at', null)
            ->assertJsonPath('checked_at', self::FIRST_START);
        Http::assertSentCount(1);
        $this->assertDatabaseCount('weather_warnings', 0);
    }

    #[DataProvider('acceptedRssFeeds')]
    public function test_valid_rss_preserves_empty_and_populated_results(string $fixture, string $feed, ?string $polygon, string $status): void
    {
        $this->fakeRss($feed, $polygon);

        $this->refreshAt('00:00:00');
        $response = $this->cacheCheck($fixture, '00:00:00')->assertOk()
            ->assertJsonPath('status', $status)->assertJsonPath('fetched_at', self::FIRST_START)
            ->assertJsonCount($status === 'warning_found' ? 1 : 0, 'warnings');
        if ($status === 'warning_found') {
            $response->assertJsonPath('warnings.0.id', 'rss-cap')->assertJsonPath('warnings.0.title', 'Core title');
        } else {
            $response->assertJsonPath('message', fn (string $message) => str_contains($message, 'bukan jaminan lokasi aman'));
        }
        Http::assertSentCount($polygon === null ? 1 : 2);
        $this->assertDatabaseCount('weather_warnings', $polygon === null ? 0 : 1);
    }

    public static function acceptedRssFeeds(): array
    {
        $item = '<item><title>Core title</title><link>https://www.bmkg.go.id/cap/rss-detail</link></item>';

        return [
            'empty unversioned RSS' => ['rss-empty', '<rss><channel/></rss>', null, 'no_warning_found'],
            'matching CAP' => ['rss-match', '<rss version="2.0"><channel>'.$item.'</channel></rss>', self::INSIDE, 'warning_found'],
            'nonmatching CAP' => ['rss-nonmatch', '<rss><channel>'.$item.'</channel></rss>', self::OUTSIDE, 'no_warning_found'],
            'foreign extension items are not RSS entries' => [
                'rss-extension-empty',
                '<rss version="2.0" xmlns:x="urn:fixture:extension"><channel><x:item><x:link>https://www.bmkg.go.id/cap/rss-detail</x:link></x:item><x:wrapper>'.$item.'</x:wrapper></channel></rss>',
                null, 'no_warning_found',
            ],
            'extension metadata cannot override core names' => [
                'rss-extension-match',
                '<rss xmlns:x="urn:fixture:extension"><x:channel/><channel><item><x:title>Foreign title</x:title><title>Core title</title>'
                .'<x:link>https://www.bmkg.go.id/cap/foreign</x:link><link>https://www.bmkg.go.id/cap/rss-detail</link></item></channel></rss>',
                self::INSIDE, 'warning_found',
            ],
        ];
    }

    #[DataProvider('rejectedRssFeeds')]
    public function test_rejected_rss_is_unknown_without_trusted_freshness_cache_or_storage(string $fixture, string $feed): void
    {
        $this->fakeRss($feed, self::INSIDE);

        $this->refreshAt('00:00:00');
        $this->cacheCheck($fixture, '00:00:00')->assertServiceUnavailable()
            ->assertJsonPath('status', 'unknown')->assertJsonPath('fetched_at', null)->assertJsonCount(0, 'warnings');
        $this->refreshAt('00:00:01');
        $this->cacheCheck($fixture, '00:00:01')->assertServiceUnavailable()
            ->assertJsonPath('status', 'unknown')->assertJsonPath('fetched_at', null);
        Http::assertSentCount(2);
        $this->assertDatabaseCount('weather_warnings', 0);
    }

    public static function rejectedRssFeeds(): array
    {
        return [
            'AUD-08 wrong shape' => ['rss-audit08', '<synthetic/>'],
            'XML error' => ['rss-error', '<error><code>maintenance</code></error>'],
            'unrelated XML with an item' => ['rss-other-item', '<result><item><link>https://www.bmkg.go.id/cap/rss-detail</link></item></result>'],
            'HTML maintenance' => ['rss-html', '<html><head><title>Maintenance</title></head><body>Try later</body></html>'],
            'XHTML maintenance' => ['rss-xhtml', '<html xmlns="http://www.w3.org/1999/xhtml"><body>Try later</body></html>'],
            'empty body' => ['rss-blank', ''],
            'malformed XML' => ['rss-malformed', '<rss><channel></rss>'],
            'missing channel' => ['rss-no-channel', '<rss/>'],
            'multiple channels' => ['rss-two-channels', '<rss><channel/><channel/></rss>'],
            'misplaced channel' => ['rss-misplaced-channel', '<rss><wrapper><channel/></wrapper></rss>'],
            'duplicate channel at wrong depth' => ['rss-ambiguous-channel', '<rss><channel/><wrapper><channel/></wrapper></rss>'],
            'namespaced lookalike root' => ['rss-foreign-root', '<rss xmlns="urn:fixture:foreign"><channel/></rss>'],
            'namespaced channel without core channel' => ['rss-foreign-channel', '<rss xmlns:x="urn:fixture:foreign"><x:channel/></rss>'],
            'unsupported RSS version' => ['rss-version', '<rss version="0.91"><channel/></rss>'],
        ];
    }

    #[DataProvider('unresolvedRssItems')]
    public function test_unresolved_items_prevent_complete_empty_result(string $fixture, string $content): void
    {
        $this->fakeRss('<rss xmlns:x="urn:fixture:extension"><channel>'.$content.'</channel></rss>', self::INSIDE);

        $this->refreshAt('00:00:00');
        $this->cacheCheck($fixture, '00:00:00')->assertServiceUnavailable()
            ->assertJsonPath('status', 'unknown')->assertJsonPath('fetched_at', self::FIRST_START)
            ->assertJsonCount(0, 'warnings');
        $this->cacheCheck($fixture, '00:00:01')->assertServiceUnavailable()
            ->assertJsonPath('status', 'unknown')->assertJsonPath('fetched_at', self::FIRST_START);
        Http::assertSentCount(1);
        $this->assertDatabaseCount('weather_warnings', 0);
    }

    public static function unresolvedRssItems(): array
    {
        return [
            'misplaced native item' => ['rss-nested-item', '<wrapper><item><link>https://www.bmkg.go.id/cap/rss-detail</link></item></wrapper>'],
            'missing link' => ['rss-missing-link', '<item><title>No link</title></item>'],
            'invalid link' => ['rss-invalid-link', '<item><link>not a URL</link></item>'],
            'unsupported link scheme' => ['rss-link-scheme', '<item><link>ftp://audit.test/cap/rss-detail</link></item>'],
            'foreign link' => ['rss-foreign-link', '<item><x:link>https://www.bmkg.go.id/cap/rss-detail</x:link></item>'],
            'ambiguous link' => ['rss-two-links', '<item><link>https://www.bmkg.go.id/cap/rss-detail</link><link>https://www.bmkg.go.id/cap/other</link></item>'],
        ];
    }

    public function test_unresolved_rss_item_does_not_hide_independent_active_match(): void
    {
        $this->fakeRss('<rss><channel><item/><item><link>https://www.bmkg.go.id/cap/rss-detail</link></item></channel></rss>', self::INSIDE);

        $this->refreshAt('00:00:00');
        $this->cacheCheck('rss-mixed', '00:00:00')->assertOk()->assertJsonPath('status', 'warning_found')
            ->assertJsonCount(1, 'warnings')->assertJsonPath('warnings.0.id', 'rss-cap')->assertJsonPath('fetched_at', self::FIRST_START);
        $this->cacheCheck('rss-mixed', '00:00:31')->assertServiceUnavailable()
            ->assertJsonPath('status', 'unknown')->assertJsonCount(0, 'warnings')->assertJsonPath('fetched_at', self::FIRST_START);
        Http::assertSentCount(2);
        $this->assertDatabaseCount('weather_warnings', 1);
    }

    public function test_rejected_feed_can_be_retried_and_old_empty_snapshot_is_not_reused(): void
    {
        $this->travelTo(Carbon::parse(self::FIRST_START));
        $legacyKey = 'bmkg_nowcast_point_v2_'.md5('0,0');
        Cache::put($legacyKey, ['fetched_at' => self::FIRST_START, 'incomplete' => false, 'candidates' => []], 120);
        Http::preventStrayRequests()->fake([
            'https://www.bmkg.go.id/alerts/nowcast/id' => Http::sequence()->push('<synthetic/>')->push('<rss><channel/></rss>'),
        ]);

        $this->refreshAt('00:00:00');
        $this->cacheCheck('rss-retry', '00:00:00')->assertServiceUnavailable()
            ->assertJsonPath('status', 'unknown')->assertJsonPath('fetched_at', null);
        $this->refreshAt('00:00:01');
        $this->cacheCheck('rss-retry', '00:00:01')->assertOk()->assertJsonPath('status', 'no_warning_found')
            ->assertJsonPath('fetched_at', '2026-01-01T00:00:01+00:00');
        $this->cacheCheck('rss-retry', '00:00:02')->assertOk()->assertJsonPath('status', 'no_warning_found')
            ->assertJsonPath('fetched_at', '2026-01-01T00:00:01+00:00');
        Http::assertSentCount(2);
        $this->assertTrue(Cache::has($legacyKey));
        $this->assertDatabaseCount('weather_warnings', 0);
    }

    private function fakeRss(string $feed, ?string $polygon): void
    {
        $responses = ['https://www.bmkg.go.id/alerts/nowcast/id' => Http::response($feed)];
        if ($polygon !== null) {
            $info = $this->info('Met', self::FIRST_START, '2026-01-01T00:00:30Z', [$this->area('RSS area', [$polygon])]);
            $responses['https://www.bmkg.go.id/cap/rss-detail'] = Http::response($this->alert('rss-cap', $info));
        }
        Http::preventStrayRequests()->fake($responses);
    }

    #[DataProvider('completeCoverageCases')]
    public function test_complete_coverage_returns_warning_or_verified_absence(string $case, string $status): void
    {
        $items = $case === 'empty' ? '' : $this->coverageItem('valid');
        $cap = $this->coverageCap($case === 'outside' ? self::OUTSIDE : self::INSIDE);
        $this->fakeCoverageFeed($items, $cap);

        $this->refreshAt('00:00:00');
        $result = $this->cacheCheck('coverage-'.$case, '00:00:00')->assertOk()
            ->assertJsonPath('status', $status)->assertJsonPath('completeness', 'complete')
            ->assertJsonPath('failures', [])->assertJsonPath('fetched_at', self::FIRST_START)
            ->assertJsonPath('checked_at', self::FIRST_START);
        if ($status === 'warning_found') {
            $result->assertJsonCount(1, 'warnings')->assertJsonPath('warnings.0.id', 'coverage-valid');
        } else {
            $result->assertJsonCount(0, 'warnings')
                ->assertJsonPath('message', fn (string $message) => str_contains($message, 'bukan jaminan lokasi aman'));
        }
        Http::assertSentCount($case === 'empty' ? 1 : 2);
    }

    public static function completeCoverageCases(): array
    {
        return [
            ['matching', 'warning_found'],
            ['outside', 'no_warning_found'],
            ['empty', 'no_warning_found'],
        ];
    }

    #[DataProvider('partialCoverageCases')]
    public function test_partial_coverage_reports_bounded_reason_counts_and_retains_verified_warning(
        string $case, string $reason, int $count, int $httpCalls
    ): void {
        $valid = $this->info('Met', self::FIRST_START, '2026-01-01T00:00:30Z', [$this->area('Verified', [self::INSIDE])]);
        $cap = match ($case) {
            'invalid-info' => $this->alert('coverage-valid', $valid.$this->info('Met', null, self::FIRST_END, [
                $this->area('Unknown one', [self::INSIDE]), $this->area('Unknown two', [self::INSIDE]),
            ])),
            'invalid-polygons' => $this->alert('coverage-valid', $this->info('Met', self::FIRST_START, self::FIRST_END, [
                $this->area('Verified', [self::INSIDE, 'broken-polygon', 'another-invalid-polygon']),
            ])),
            'unsupported-geometry' => $this->alert('coverage-valid', $valid.$this->info('Met', self::FIRST_START, self::FIRST_END, [
                '<area><areaDesc>Circle</areaDesc><circle>0,0 1</circle></area>',
            ])),
            default => $this->alert('coverage-valid', $valid),
        };
        $items = match ($case) {
            'failed-detail', 'invalid-cap' => $this->coverageItem('valid').$this->coverageItem('redacted-detail?trace=private-fixture-marker'),
            'invalid-rss-item' => $this->coverageItem('valid').'<item/><item><link>not a URL</link></item>',
            'truncated' => str_repeat($this->coverageItem('valid'), 32),
            default => $this->coverageItem('valid'),
        };
        $failed = match ($case) {
            'failed-detail' => Http::response('private-fixture-marker said unavailable', 503),
            'invalid-cap' => Http::response('<not-alert>private-fixture-marker</not-alert>'),
            default => null,
        };
        $this->fakeCoverageFeed($items, $cap, $failed);

        $this->refreshAt('00:00:00');
        $this->cacheCheck('coverage-'.$case, '00:00:00')->assertOk()
            ->assertJsonPath('status', 'warning_found')->assertJsonPath('completeness', 'partial')
            ->assertJsonPath('failures', [['code' => $reason, 'count' => $count]])
            ->assertJsonCount(1, 'warnings')->assertJsonPath('warnings.0.id', 'coverage-valid')
            ->assertJsonPath('warnings.0.area', 'Verified')->assertJsonPath('fetched_at', self::FIRST_START)
            ->assertJsonPath('checked_at', self::FIRST_START)
            ->assertSee('Sebagian data peringatan belum dapat diperiksa.')
            ->assertDontSee('private-fixture-marker');
        Http::assertSentCount($httpCalls);
    }

    public static function partialCoverageCases(): array
    {
        return [
            ['failed-detail', 'cap_detail_failed', 1, 3],
            ['invalid-cap', 'cap_detail_failed', 1, 3],
            ['invalid-info', 'cap_validity_invalid', 1, 2],
            ['invalid-polygons', 'cap_geometry_unresolved', 1, 2],
            ['unsupported-geometry', 'cap_geometry_unresolved', 1, 2],
            ['invalid-rss-item', 'rss_entry_unresolved', 2, 2],
            ['truncated', 'detail_limit_exceeded', 2, 31],
        ];
    }

    public function test_truncated_feed_without_a_match_is_unknown_partial(): void
    {
        $this->fakeCoverageFeed(str_repeat($this->coverageItem('valid'), 31), $this->coverageCap(self::OUTSIDE));

        $this->refreshAt('00:00:00');
        $this->cacheCheck('coverage-truncated-outside', '00:00:00')->assertServiceUnavailable()
            ->assertJsonPath('status', 'unknown')->assertJsonPath('completeness', 'partial')
            ->assertJsonPath('failures', [['code' => 'detail_limit_exceeded', 'count' => 1]])
            ->assertJsonCount(0, 'warnings')->assertJsonPath('fetched_at', self::FIRST_START)
            ->assertJsonPath('checked_at', self::FIRST_START);
        Http::assertSentCount(31);
    }

    public function test_partial_cache_preserves_reasons_across_effective_and_expiry_boundaries_without_writes(): void
    {
        $this->fakeCoverageFeed('<item/>'.$this->coverageItem('valid'), $this->coverageCap(effective: '2026-01-01T00:00:20Z'));
        $failure = [['code' => 'rss_entry_unresolved', 'count' => 1]];
        DB::enableQueryLog();

        $this->refreshAt('00:00:00');
        $this->cacheCheck('coverage-cache-boundaries', '00:00:00')->assertServiceUnavailable()
            ->assertJsonPath('status', 'unknown')->assertJsonPath('completeness', 'partial')
            ->assertJsonPath('failures', $failure)->assertJsonCount(0, 'warnings')->assertJsonPath('fetched_at', self::FIRST_START);
        $this->assertCount(1, $this->warningWrites());
        DB::flushQueryLog();

        $this->cacheCheck('coverage-cache-boundaries', '00:00:20')->assertOk()
            ->assertJsonPath('completeness', 'partial')->assertJsonPath('failures', $failure)
            ->assertJsonPath('warnings.0.id', 'coverage-valid')->assertJsonPath('fetched_at', self::FIRST_START)
            ->assertJsonPath('checked_at', '2026-01-01T00:00:20+00:00');
        $this->cacheCheck('coverage-cache-boundaries', '00:00:31')->assertServiceUnavailable()
            ->assertJsonPath('status', 'unknown')->assertJsonPath('completeness', 'partial')
            ->assertJsonPath('failures', $failure)->assertJsonCount(0, 'warnings')
            ->assertJsonPath('fetched_at', self::FIRST_START)->assertJsonPath('checked_at', '2026-01-01T00:00:31+00:00');
        Http::assertSentCount(2);
        $this->assertSame([], $this->warningWrites());
    }

    #[DataProvider('unavailableCoverageSources')]
    public function test_unavailable_source_returns_flag_only_reason_without_internal_details(string $case, int $http, string $reason): void
    {
        Http::preventStrayRequests()->fake([
            'https://www.bmkg.go.id/alerts/nowcast/id' => Http::response('<synthetic>private-fixture-marker</synthetic>', $http),
        ]);

        $this->refreshAt('00:00:00');
        $this->cacheCheck('coverage-'.$case, '00:00:00')->assertServiceUnavailable()
            ->assertJsonPath('status', 'unknown')->assertJsonPath('completeness', 'unavailable')
            ->assertJsonPath('failures', [['code' => $reason, 'count' => null]])->assertJsonCount(0, 'warnings')
            ->assertJsonPath('fetched_at', null)->assertJsonPath('checked_at', self::FIRST_START)
            ->assertDontSee('private-fixture-marker');
        Http::assertSentCount(1);
        $this->assertDatabaseCount('weather_warnings', 0);
    }

    public static function unavailableCoverageSources(): array
    {
        return [
            ['outage', 503, 'feed_retrieval_failed'],
            ['invalid-feed', 200, 'feed_structure_invalid'],
        ];
    }

    public function test_untrusted_cache_does_not_claim_complete_coverage(): void
    {
        $this->travelTo(Carbon::parse(self::FIRST_START));
        $this->publishNowcast([
            'fetched_at' => self::FIRST_START, 'candidates' => [],
            'failures' => ['rss_entry_unresolved' => -1],
        ]);
        Http::preventStrayRequests()->fake();

        $this->cacheCheck('coverage-untrusted-cache', '00:00:00')->assertServiceUnavailable()
            ->assertJsonPath('status', 'unknown')->assertJsonPath('completeness', 'unavailable')
            ->assertJsonPath('failures', [['code' => 'cache_untrusted', 'count' => null]])
            ->assertJsonCount(0, 'warnings')->assertJsonPath('fetched_at', null);
        Http::assertNothingSent();
        $this->assertDatabaseCount('weather_warnings', 0);
    }

    public function test_legacy_cache_without_reason_metadata_is_not_treated_as_complete(): void
    {
        $this->travelTo(Carbon::parse(self::FIRST_START));
        $legacy = 'bmkg_nowcast_point_v3_'.md5('0,0');
        Cache::put($legacy, ['fetched_at' => self::FIRST_START, 'candidates' => [], 'incomplete' => false], 120);
        $this->fakeCoverageFeed($this->coverageItem('valid'), $this->coverageCap());

        $this->refreshAt('00:00:00');
        $this->cacheCheck('coverage-legacy-cache', '00:00:00')->assertOk()
            ->assertJsonPath('status', 'warning_found')->assertJsonPath('completeness', 'complete')
            ->assertJsonPath('failures', [])->assertJsonPath('warnings.0.id', 'coverage-valid');
        Http::assertSentCount(2);
        $this->assertTrue(Cache::has($legacy));
    }

    private function coverageItem(string $name): string
    {
        return '<item><link>https://www.bmkg.go.id/cap/'.$name.'</link></item>';
    }

    private function coverageCap(string $polygon = self::INSIDE, string $effective = self::FIRST_START): string
    {
        return $this->alert('coverage-valid', $this->info('Met', $effective, '2026-01-01T00:00:30Z', [
            $this->area('Verified', [$polygon]),
        ]));
    }

    private function fakeCoverageFeed(string $items, string $cap, mixed $failedDetail = null): void
    {
        $responses = [
            'https://www.bmkg.go.id/alerts/nowcast/id' => Http::response('<rss><channel>'.$items.'</channel></rss>'),
            'https://www.bmkg.go.id/cap/valid' => Http::response($cap),
        ];
        if ($failedDetail !== null) {
            $responses['https://www.bmkg.go.id/cap/redacted-detail?trace=private-fixture-marker'] = $failedDetail;
        }
        Http::preventStrayRequests()->fake($responses);
    }

    #[DataProvider('privacyFeedFailures')]
    public function test_weather_feed_diagnostics_do_not_log_location_or_secrets(string $scenario, array $context): void
    {
        $handler = $this->capturePrivacyLogs();
        $response = match ($scenario) {
            'feed-http' => Http::response('Synthetic provider failure '.self::PRIVACY_CANARY, 503),
            'feed-connection' => Http::failedConnection('Synthetic transport error '.self::PRIVACY_LAT.','.self::PRIVACY_LNG.' '.self::PRIVACY_CANARY),
            default => Http::response('<synthetic>'.self::PRIVACY_CANARY.'</synthetic>'),
        };
        Http::preventStrayRequests()->fake(['https://www.bmkg.go.id/alerts/nowcast/id' => $response]);

        $this->refreshAt('00:00:00');
        $this->privacyCheck($scenario)->assertServiceUnavailable()
            ->assertJsonPath('status', 'unknown')->assertJsonPath('completeness', 'unavailable')
            ->assertJsonPath('failures', [['code' => $context['reason'], 'count' => null]])
            ->assertJsonPath('fetched_at', null)->assertJsonPath('checked_at', self::FIRST_START);
        $this->assertPrivacyLog($handler, 'warning', 'Gagal mengambil peringatan BMKG', $context);
    }

    public static function privacyFeedFailures(): array
    {
        return [
            ['feed-http', ['stage' => 'feed_fetch', 'reason' => 'feed_retrieval_failed', 'http_status' => 503]],
            ['feed-connection', ['stage' => 'feed_fetch', 'reason' => 'feed_retrieval_failed']],
            ['feed-invalid-rss', ['stage' => 'feed_parse', 'reason' => 'feed_structure_invalid']],
        ];
    }

    #[DataProvider('privacyCapFailures')]
    public function test_weather_cap_diagnostics_do_not_log_detail_urls_or_secrets(string $scenario, array $context): void
    {
        $handler = $this->capturePrivacyLogs();
        $url = 'https://www.bmkg.go.id/cap/privacy-detail?session='.self::PRIVACY_CANARY;
        $items = '<item><link>'.$url.'</link></item>';
        $partialMatch = $scenario === 'cap-partial';
        if ($partialMatch) {
            $items = $this->coverageItem('valid').$items;
        }
        $detail = match ($scenario) {
            'cap-invalid-xml' => Http::response('<alert>'.self::PRIVACY_CANARY),
            'cap-invalid-validity' => Http::response($this->alert('invalid-validity', $this->info('Met', self::FIRST_START,
                self::PRIVACY_CANARY, [$this->area('Synthetic area', [self::INSIDE])]))),
            default => Http::response('Synthetic detail failure '.self::PRIVACY_CANARY, 502),
        };
        Http::preventStrayRequests()->fake([
            'https://www.bmkg.go.id/alerts/nowcast/id' => Http::response('<rss><channel>'.$items.'</channel></rss>'),
            'https://www.bmkg.go.id/cap/valid' => Http::response($this->coverageCap()),
            $url => $detail,
        ]);

        $this->refreshAt('00:00:00');
        $response = $this->privacyCheck($scenario)->assertStatus($partialMatch ? 200 : 503)
            ->assertJsonPath('status', $partialMatch ? 'warning_found' : 'unknown')
            ->assertJsonPath('completeness', 'partial')
            ->assertJsonPath('failures', [['code' => $context['reason'], 'count' => 1]])
            ->assertJsonCount($partialMatch ? 1 : 0, 'warnings')
            ->assertJsonPath('fetched_at', self::FIRST_START)->assertJsonPath('checked_at', self::FIRST_START);
        if ($partialMatch) {
            $response->assertJsonPath('warnings.0.id', 'coverage-valid');
        }
        $message = $scenario === 'cap-invalid-validity'
            ? 'Masa berlaku info CAP BMKG tidak dapat diverifikasi'
            : 'Detail CAP BMKG tidak dapat diperiksa';
        $this->assertPrivacyLog($handler, 'notice', $message, $context);
    }

    public static function privacyCapFailures(): array
    {
        return [
            ['cap-http', ['stage' => 'cap_fetch', 'reason' => 'cap_detail_failed', 'http_status' => 502]],
            ['cap-invalid-xml', ['stage' => 'cap_parse', 'reason' => 'cap_detail_failed']],
            ['cap-invalid-validity', ['stage' => 'cap_validity', 'reason' => 'cap_validity_invalid']],
            ['cap-partial', ['stage' => 'cap_fetch', 'reason' => 'cap_detail_failed', 'http_status' => 502]],
        ];
    }

    public function test_untrusted_cache_diagnostic_does_not_log_location_or_payload(): void
    {
        $handler = $this->capturePrivacyLogs();
        $this->travelTo(Carbon::parse(self::FIRST_START));
        $this->publishNowcast([
            'fetched_at' => self::FIRST_START, 'candidates' => [],
            'failures' => [self::PRIVACY_CANARY => 1],
        ]);
        Http::preventStrayRequests()->fake();

        $this->privacyCheck('cache')->assertServiceUnavailable()->assertJsonPath('status', 'unknown')
            ->assertJsonPath('completeness', 'unavailable')
            ->assertJsonPath('failures', [['code' => 'cache_untrusted', 'count' => null]])
            ->assertJsonPath('fetched_at', null)->assertJsonPath('checked_at', self::FIRST_START);
        Http::assertNothingSent();
        $this->assertPrivacyLog($handler, 'warning', 'Gagal mengambil peringatan BMKG', [
            'stage' => 'cache_evaluate', 'reason' => 'cache_untrusted',
        ]);
    }

    public function test_unexpected_evaluation_failure_logs_a_bounded_diagnostic(): void
    {
        $handler = $this->capturePrivacyLogs();
        $this->mock(\App\Services\BmkgNowcastSnapshot::class)->shouldReceive('read')->once()
            ->andThrow(new \RuntimeException(self::PRIVACY_CANARY));
        Http::preventStrayRequests()->fake();

        $this->privacyCheck('evaluation')->assertServiceUnavailable()->assertJsonPath('status', 'unknown')
            ->assertJsonPath('completeness', 'unavailable')
            ->assertJsonPath('failures', [['code' => 'evaluation_unavailable', 'count' => null]]);
        Http::assertNothingSent();
        $this->assertPrivacyLog($handler, 'warning', 'Gagal mengambil peringatan BMKG', [
            'stage' => 'point_evaluate', 'reason' => 'evaluation_unavailable',
        ]);
    }

    public function test_successful_warning_lookup_preserves_response_without_diagnostic_logging(): void
    {
        $handler = $this->capturePrivacyLogs();
        $this->fakeCoverageFeed($this->coverageItem('valid'), $this->coverageCap());

        $this->refreshAt('00:00:00');
        $this->privacyCheck('success')->assertOk()->assertJsonPath('status', 'warning_found')
            ->assertJsonPath('completeness', 'complete')->assertJsonPath('failures', [])
            ->assertJsonPath('warnings.0.id', 'coverage-valid')->assertJsonPath('location.lat', (float) self::PRIVACY_LAT)
            ->assertJsonPath('location.lng', (float) self::PRIVACY_LNG)
            ->assertJsonPath('fetched_at', self::FIRST_START)->assertJsonPath('checked_at', self::FIRST_START);
        Http::assertSentCount(2);
        $this->assertSame([], $handler->getRecords());
    }

    private function capturePrivacyLogs(): TestHandler
    {
        $handler = new TestHandler;
        Log::swap(new \Illuminate\Log\Logger(new MonologLogger('weather-privacy-test', [$handler]), app('events')));

        return $handler;
    }

    private function privacyCheck(string $scenario): TestResponse
    {
        $this->travelTo(Carbon::parse(self::FIRST_START));

        return $this->getJson('/api/weather-warning?lat='.self::PRIVACY_LAT.'&lng='.self::PRIVACY_LNG, [
            'X-Test-Fixture' => 'privacy-'.$scenario,
        ]);
    }

    private function assertPrivacyLog(TestHandler $handler, string $level, string $message, array $context): void
    {
        $records = $handler->getRecords();
        $this->assertCount(1, $records);
        $record = $records[0];
        $serialized = serialize([$record->message, $record->context]);
        $this->assertFalse(str_contains($serialized, self::PRIVACY_LAT) || str_contains($serialized, self::PRIVACY_LNG), 'Diagnostic included a synthetic coordinate.');
        $this->assertFalse(str_contains($serialized, self::PRIVACY_CANARY), 'Diagnostic included a synthetic secret.');
        $this->assertSame($level, strtolower($record->level->name));
        $this->assertSame($message, $record->message);
        $this->assertSame($context, $record->context);
    }

    private function warningWrites(): array
    {
        return array_values(array_filter(DB::getQueryLog(), fn ($query) => preg_match('/^(insert|update|delete)\b/i', $query['query'])));
    }

    private function refreshAt(string $time): void
    {
        $this->travelTo(Carbon::parse('2026-01-01T'.$time.'Z'));
        $this->refreshNowcast();
    }

    private function cacheCheck(string $fixture, string $time): TestResponse
    {
        $this->travelTo(Carbon::parse('2026-01-01T'.$time.'Z'));

        return $this->getJson('/api/weather-warning?lat=0&lng=0', ['X-Test-Fixture' => $fixture]);
    }

    private function cacheAlert(string $id, string $expires = '2026-01-01T00:00:30Z'): string
    {
        return $this->alert($id, $this->info('Met', self::FIRST_START, $expires, [$this->area('Verified', [self::INSIDE])]));
    }

    private function fakeCacheFeed(string $fixture, string $cap, ?string $nextCap = null, int $repeats = 1, bool $failedDetail = false): void
    {
        $url = 'https://www.bmkg.go.id/cap/'.$fixture;
        $items = str_repeat('<item><title>Fixture</title><link>'.$url.'</link></item>', $repeats);
        if ($failedDetail) {
            $items .= '<item><link>https://www.bmkg.go.id/cap/unavailable-detail</link></item>';
        }
        $detail = $nextCap === null ? Http::response($cap) : Http::sequence()->push($cap)->push($nextCap);
        Http::preventStrayRequests()->fake([
            'https://www.bmkg.go.id/alerts/nowcast/id' => Http::response('<rss><channel>'.$items.'</channel></rss>'),
            $url => $detail,
            'https://www.bmkg.go.id/cap/unavailable-detail' => Http::response('', 503),
        ]);
    }

    private function aud11Cap(): string
    {
        return $this->alert('synthetic',
            $this->info('First', self::FIRST_START, self::FIRST_END, [$this->area('Outside', [self::OUTSIDE])])
            .$this->info('Second', self::SECOND_START, self::SECOND_END, [$this->area('Inside future', [self::INSIDE])])
        );
    }

    private function checkCap(string $fixture, string $cap, string $at = '2026-01-01T01:00:00Z', ?string $pubDate = null): TestResponse
    {
        $this->travelTo(Carbon::parse($at));
        $url = 'https://www.bmkg.go.id/cap/'.$fixture;
        $publication = $pubDate === null ? '' : '<pubDate>'.$pubDate.'</pubDate>';
        $feed = '<rss><channel><item><title>Fixture</title><description>Synthetic alert</description><link>'.$url.'</link>'.$publication.'</item></channel></rss>';
        Http::preventStrayRequests()->fake([
            'https://www.bmkg.go.id/alerts/nowcast/id' => Http::response($feed),
            $url => Http::response($cap),
        ]);
        $this->refreshNowcast();
        $response = $this->getJson('/api/weather-warning?lat=0&lng=0');
        Http::assertSentCount(2);

        return $response;
    }

    private function alert(string $id, string $infos): string
    {
        return '<alert><identifier>'.$id.'</identifier>'.$infos.'</alert>';
    }

    private function info(string $category, ?string $effective, ?string $expires, array $areas): string
    {
        $start = $effective === null ? '' : '<effective>'.$effective.'</effective>';
        $end = $expires === null ? '' : '<expires>'.$expires.'</expires>';
        return '<info><category>'.$category.'</category>'.$start.$end.implode('', $areas).'</info>';
    }

    private function area(string $description, array $polygons): string
    {
        return '<area><areaDesc>'.$description.'</areaDesc><polygon>'.implode('</polygon><polygon>', $polygons).'</polygon></area>';
    }
}
