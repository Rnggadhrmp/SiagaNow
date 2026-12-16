<?php

namespace Tests\Feature;

use App\Services\DemoWeatherRegion;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Testing\TestResponse;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class BmkgForecastTest extends TestCase
{
    use RefreshDatabase;

    private const ADM4 = '13.71.01.1001';

    protected function setUp(): void
    {
        parent::setUp();
        config(['siaganow.bmkg_adm4' => self::ADM4]);
        Cache::store('file')->forget('bmkg_forecast_adm4_v2_13_71_01_1001');
        Cache::store('file')->forget('bmkg_forecast_adm4_v2_00_00_00_0000');
    }

    public function test_isolated_demo_profiles_have_explicit_simulation_and_unavailable_states(): void
    {
        $checkedAt = new \DateTimeImmutable('2026-12-12T05:00:00Z');
        $belakangPondok = DemoWeatherRegion::forecast(self::ADM4, $checkedAt);
        $alangLaweh = DemoWeatherRegion::forecast('13.71.01.1002', $checkedAt);
        $unavailable = DemoWeatherRegion::forecast('00.00.00.0000', $checkedAt);

        $this->assertFalse(DemoWeatherRegion::enabled());
        $this->assertSame('simulation', $belakangPondok['data_type']);
        $this->assertSame('simulation', $alangLaweh['data_type']);
        $this->assertNotSame($belakangPondok['current']['condition'], $alangLaweh['current']['condition']);
        $this->assertCount(3, $belakangPondok['forecasts']);
        $this->assertNull($belakangPondok['updated_at']);
        $this->assertNull($belakangPondok['source_url']);
        $this->assertSame('unavailable', $unavailable['status']);
        $this->assertNull($unavailable['current']);
        $this->assertSame([], $unavailable['forecasts']);
    }

    public function test_bmkg_forecast_is_parsed_attribution_is_preserved_and_result_is_cached(): void
    {
        $forecastTime = now('Asia/Jakarta')->addHours(2)->format('Y-m-d H:i:s');
        Http::fake([
            'https://www.bmkg.go.id/publik/cuaca/*' => Http::response([
                'lokasi' => [
                    'adm4' => self::ADM4,
                    'provinsi' => 'Sumatera Barat',
                    'kotkab' => 'Kota Padang',
                    'kecamatan' => 'Padang Selatan',
                    'desa' => 'Belakang Pondok',
                ],
                'data' => [[
                    'cuaca' => [[[
                        'local_datetime' => $forecastTime,
                        't' => 26,
                        'hu' => 84,
                        'tp' => 1.5,
                        'ws' => 8.2,
                        'wd' => 'NW',
                        'weather_desc' => 'Hujan Ringan',
                        'analysis_date' => now('UTC')->toIso8601String(),
                    ]]],
                ]],
            ]),
        ]);

        $response = $this->getJson('/api/weather-forecast')
            ->assertOk()
            ->assertJsonPath('data_type', 'actual')
            ->assertJsonPath('source', 'BMKG')
            ->assertJsonPath('source_url', 'https://www.bmkg.go.id/publik/cuaca/'.self::ADM4)
            ->assertJsonPath('location', 'Belakang Pondok, Padang Selatan, Kota Padang, Sumatera Barat')
            ->assertJsonPath('current.temperature', 26)
            ->assertJsonPath('current.humidity', 84)
            ->assertJsonPath('current.rain_mm', 1.5)
            ->assertJsonPath('current.condition', 'Hujan Ringan');

        $this->getJson('/api/home')
            ->assertOk()
            ->assertJsonPath('weather.data_type', 'actual')
            ->assertJsonPath('weather_forecast.current.temperature', 26);

        Http::assertSentCount(1);
    }

    public function test_failed_bmkg_request_uses_only_labeled_demo_fallback_when_demo_mode_is_enabled(): void
    {
        config(['siaganow.demo_mode' => true]);
        Http::fake(['https://www.bmkg.go.id/publik/cuaca/*' => Http::response([], 503)]);

        $this->getJson('/api/weather-forecast', ['X-Test-Fixture' => 'forecast-demo-outage'])
            ->assertOk()
            ->assertJsonPath('data_type', 'simulation')
            ->assertJsonPath('status', 'fallback')
            ->assertJsonPath('source', 'Contoh Data SiagaNow')
            ->assertJsonPath('current.humidity', 78)
            ->assertJsonPath('forecasts.0.condition', 'Hujan ringan')
            ->assertJsonCount(3, 'forecasts');
    }

    public function test_failed_bmkg_request_is_unavailable_when_demo_mode_is_disabled(): void
    {
        config(['siaganow.demo_mode' => false]);
        Http::fake(['https://www.bmkg.go.id/publik/cuaca/*' => Http::response([], 503)]);

        $this->getJson('/api/weather-forecast', ['X-Test-Fixture' => 'forecast-unavailable-outage'])
            ->assertStatus(503)
            ->assertJsonPath('data_type', 'unavailable')
            ->assertJsonPath('current', null);
    }

    public function test_expired_actual_forecast_is_unavailable_even_in_demo_mode(): void
    {
        config(['siaganow.demo_mode' => true]);
        $this->fakeForecast([$this->period(['local_datetime' => '2026-01-01 06:59:59'])]);

        $this->forecastAt('forecast-expired', '00:00:00')->assertServiceUnavailable()
            ->assertJsonPath('status', 'unavailable')->assertJsonPath('data_type', 'unavailable')
            ->assertJsonPath('source', 'BMKG')->assertJsonPath('administrative_code', self::ADM4)
            ->assertJsonPath('location', 'Fixture location')->assertJsonPath('current', null)
            ->assertJsonPath('updated_at', null)->assertJsonPath('fetched_at', '2026-01-01T00:00:00+00:00')
            ->assertJsonCount(0, 'forecasts');
        $this->forecastAt('forecast-expired', '00:00:00', '/api/home')->assertOk()
            ->assertJsonPath('weather.data_type', 'unavailable')->assertJsonPath('weather.source', 'BMKG')
            ->assertJsonPath('weather_forecast.current', null)->assertJsonCount(0, 'weather_forecast.forecasts');
        Http::assertSentCount(1);
    }

    #[DataProvider('invalidTimezonePeriods')]
    public function test_unusable_period_timestamps_do_not_become_current(string $fixture, array $timestamps, string $adm4): void
    {
        config(['siaganow.bmkg_adm4' => $adm4, 'siaganow.demo_mode' => true]);
        $this->fakeForecast([$this->period($timestamps)], $adm4);

        $this->forecastAt($fixture, '00:00:00')->assertServiceUnavailable()
            ->assertJsonPath('status', 'unavailable')->assertJsonPath('data_type', 'unavailable')
            ->assertJsonPath('current', null)->assertJsonCount(0, 'forecasts');
        Http::assertSentCount(1);
    }

    public static function invalidTimezonePeriods(): array
    {
        return [
            ['forecast-missing', [], self::ADM4],
            ['forecast-relative', ['local_datetime' => 'tomorrow'], self::ADM4],
            ['forecast-impossible', ['local_datetime' => '2026-02-30 07:00:00'], self::ADM4],
            ['forecast-malformed', ['utc_datetime' => '2026-01-01T01:00:00+25:00'], self::ADM4],
            ['forecast-ambiguous', ['local_datetime' => '2026-01-01 10:00:00', 'datetime' => '2026-01-01 10:00:00'], '00.00.00.0000'],
        ];
    }

    public function test_unsorted_mixed_periods_are_filtered_before_selecting_and_limiting_results(): void
    {
        $periods = [$this->period(['local_datetime' => '2026-01-01 06:00:00'], condition: 'Expired')];
        for ($hour = 9; $hour >= 0; $hour--) {
            $periods[] = $this->period(['local_datetime' => sprintf('2026-01-01 %02d:00:00', $hour + 7)], condition: "Period {$hour}");
        }
        $this->fakeForecast($periods);
        $result = $this->forecastAt('forecast-mixed', '00:00:00')->assertOk()
            ->assertJsonPath('status', 'available')->assertJsonCount(8, 'forecasts')
            ->assertJsonPath('current.local_datetime', '2026-01-01 07:00:00')
            ->assertJsonPath('current.condition', 'Period 0')
            ->assertJsonPath('updated_at', '2025-12-31T22:00:00+00:00');
        $this->assertSame($result->json('forecasts.0'), $result->json('current'));
        $this->assertSame(array_map(fn ($hour) => "Period {$hour}", range(0, 7)), array_column($result->json('forecasts'), 'condition'));
        Http::assertSentCount(1);
    }

    #[DataProvider('supportedTimezonePeriods')]
    public function test_supported_source_timestamp_formats_resolve_absolute_instants(
        string $fixture, array $timestamps, ?string $offset, string $display
    ): void {
        $adm4 = '00.00.00.0000';
        config(['siaganow.bmkg_adm4' => $adm4]);
        $this->fakeForecast([$this->period($timestamps)], $adm4, $offset);

        $this->forecastAt($fixture, '00:00:00')->assertOk()->assertJsonPath('status', 'available')
            ->assertJsonPath('administrative_code', $adm4)->assertJsonPath('current.local_datetime', $display)
            ->assertJsonPath('forecasts.0.local_datetime', $display)
            ->assertJsonPath('current.utc_datetime', '2026-01-01T00:00:00Z')
            ->assertJsonPath('forecasts.0.utc_datetime', '2026-01-01T00:00:00Z');
        $this->forecastAt($fixture, '00:00:01')->assertServiceUnavailable()->assertJsonPath('current', null);
        Http::assertSentCount(1);
    }

    public static function supportedTimezonePeriods(): array
    {
        return [
            ['forecast-utc', ['utc_datetime' => '2026-01-01 00:00:00', 'local_datetime' => 'ambiguous text'], null, '2026-01-01T00:00:00+00:00'],
            ['forecast-legacy-iso', ['datetime' => '2026-01-01T07:00:00+07:00'], null, '2026-01-01T07:00:00+07:00'],
            ['forecast-local-wita', ['local_datetime' => '2026-01-01 08:00:00'], '+0800', '2026-01-01 08:00:00'],
            ['forecast-local-iana-wib', ['local_datetime' => '2026-01-01 07:00:00'], 'Asia/Jakarta', '2026-01-01 07:00:00'],
            ['forecast-local-wit', ['local_datetime' => '2026-01-01T09:00:00+09:00'], null, '2026-01-01T09:00:00+09:00'],
            ['forecast-utc-conflict', ['utc_datetime' => '2026-01-01 00:00:00', 'local_datetime' => '2026-01-01 07:00:00'], '+0900', '2026-01-01T00:00:00+00:00'],
        ];
    }

    public function test_cached_forecasts_are_reevaluated_until_file_cache_ttl_refreshes(): void
    {
        $first = $this->payload([
            $this->period(['utc_datetime' => '2026-01-01 00:10:00'], condition: 'First'),
            $this->period(['utc_datetime' => '2026-01-01 00:20:00'], condition: 'Second'),
        ]);
        $refresh = $this->payload([$this->period(['utc_datetime' => '2026-01-01 01:00:00'], condition: 'Refreshed')]);
        Http::preventStrayRequests()->fake([
            'https://www.bmkg.go.id/publik/cuaca/*' => Http::sequence()->push($first)->push($refresh),
        ]);

        $this->forecastAt('forecast-cache', '00:00:00')->assertOk()->assertJsonPath('current.condition', 'First');
        $this->forecastAt('forecast-cache', '00:10:00')->assertOk()->assertJsonPath('current.condition', 'First');
        $this->forecastAt('forecast-cache', '00:10:01', '/api/home')->assertOk()
            ->assertJsonPath('weather.condition', 'Second')->assertJsonPath('weather_forecast.current.condition', 'Second')
            ->assertJsonCount(1, 'weather_forecast.forecasts')
            ->assertJsonPath('weather_forecast.fetched_at', '2026-01-01T00:00:00+00:00')
            ->assertJsonPath('weather_forecast.checked_at', '2026-01-01T00:10:01+00:00');
        $this->forecastAt('forecast-cache', '00:20:01')->assertServiceUnavailable()
            ->assertJsonPath('current', null)->assertJsonCount(0, 'forecasts');
        Http::assertSentCount(1);
        $this->forecastAt('forecast-cache', '00:45:00')->assertOk()
            ->assertJsonPath('current.condition', 'Refreshed')->assertJsonPath('fetched_at', '2026-01-01T00:45:00+00:00');
        Http::assertSentCount(2);
    }

    #[DataProvider('unavailableAnalysisDates')]
    public function test_source_analysis_is_not_fabricated_for_selected_period(string $fixture, mixed $analysis): void
    {
        $this->fakeForecast([
            $this->period(['local_datetime' => '2026-01-01 07:00:00'], analysis: $analysis),
            $this->period(['local_datetime' => '2026-01-01 08:00:00'], analysis: '2025-12-31T22:00:00'),
        ]);

        $this->forecastAt($fixture, '00:00:00')->assertOk()->assertJsonPath('status', 'available')
            ->assertJsonPath('updated_at', null)->assertJsonPath('current.analysis_date', null)
            ->assertJsonPath('forecasts.1.analysis_date', '2025-12-31T22:00:00');
        Http::assertSentCount(1);
    }

    public static function unavailableAnalysisDates(): array
    {
        return [
            ['forecast-analysis-missing', null],
            ['forecast-analysis-malformed', 'tomorrow'],
            ['forecast-analysis-type', ['unexpected']],
        ];
    }

    public function test_legacy_evaluated_forecast_cache_is_ignored(): void
    {
        $this->travelTo(Carbon::parse('2026-01-01T00:00:00Z'));
        $key = 'bmkg_forecast_adm4_13_71_01_1001';
        Cache::store('file')->put($key, [
            'status' => 'available', 'data_type' => 'actual', 'current' => ['condition' => 'Old cache'],
        ], 2700);
        $this->fakeForecast([$this->period(['utc_datetime' => '2026-01-01 01:00:00'], condition: 'Fresh source')]);

        $this->forecastAt('forecast-legacy-cache', '00:00:00')->assertOk()
            ->assertJsonPath('current.condition', 'Fresh source');
        Http::assertSentCount(1);
        $this->assertTrue(Cache::store('file')->has($key));
        Cache::store('file')->forget($key);
    }

    private function period(array $timestamps, string $condition = 'Fixture condition', mixed $analysis = '2025-12-31T22:00:00'): array
    {
        return $timestamps + ['t' => 27, 'weather_desc' => $condition, 'analysis_date' => $analysis];
    }

    private function payload(array $periods, string $adm4 = self::ADM4, ?string $offset = null): array
    {
        return [
            'lokasi' => ['adm4' => $adm4, 'desa' => 'Fixture location', 'timezone' => $offset],
            'data' => [['cuaca' => [$periods]]],
        ];
    }

    private function fakeForecast(array $periods, string $adm4 = self::ADM4, ?string $offset = null): void
    {
        Http::preventStrayRequests()->fake([
            'https://www.bmkg.go.id/publik/cuaca/*' => Http::response($this->payload($periods, $adm4, $offset)),
        ]);
    }

    private function forecastAt(string $fixture, string $time, string $path = '/api/weather-forecast'): TestResponse
    {
        $this->travelTo(Carbon::parse('2026-01-01T'.$time.'Z'));

        return $this->getJson($path, ['X-Test-Fixture' => $fixture]);
    }
}
