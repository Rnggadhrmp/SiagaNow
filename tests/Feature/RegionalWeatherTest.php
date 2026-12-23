<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class RegionalWeatherTest extends TestCase
{
    public function test_coordinates_cache_outage_and_manual_region_are_isolated(): void
    {
        $this->travelTo(now()->parse('2026-12-18T00:00:00Z'));
        $padang = '13.71.01.1001';
        $bukit = '13.75.01.1001';
        $fixture = fn ($code) => [
            'lokasi' => ['adm4' => $code, 'desa' => 'Fixture', 'timezone' => 'Asia/Jakarta'],
            'data' => [['cuaca' => [[[
                'utc_datetime' => '2026-12-18T02:00:00Z',
                'analysis_date' => '2026-12-17T12:00:00',
                't' => 25, 'weather_desc' => 'Berawan',
            ]]]]],
        ];
        Http::preventStrayRequests()->fake([
            "https://www.bmkg.go.id/publik/cuaca/$padang" => Http::sequence()->push($fixture($padang))->push('', 503),
            "https://www.bmkg.go.id/publik/cuaca/$bukit" => Http::sequence()->push($fixture($bukit))->push('', 503),
        ]);
        $this->getJson('/api/home?local_weather=1')->assertOk()->assertJsonPath('weather.data_type', 'unavailable');
        $this->getJson('/api/weather-regions')->assertOk()->assertJsonCount(1265, 'data');
        $path = '/api/weather-local';
        $this->postJson($path, ['latitude' => 0, 'longitude' => 0])->assertStatus(422);
        $this->postJson($path, ['code' => '99.99.99.9999'])->assertStatus(422);
        Http::assertNothingSent();
        $this->postJson($path, ['latitude' => -0.955652, 'longitude' => 100.362457])->assertOk()
            ->assertJsonPath('administrative_code', $padang)->assertJsonPath('current.valid_label', '18/12 09:00 WIB')
            ->assertJsonPath('current.updated_label', '17/12 19:00 WIB')->assertJsonPath('current.rain_mm', null);
        $this->postJson($path, ['code' => $padang])->assertOk()->assertJsonPath('stale', false);
        $this->postJson($path, ['latitude' => -0.311368, 'longitude' => 100.381779])->assertOk()
            ->assertJsonPath('administrative_code', $bukit);
        Http::assertSentCount(2);
        $this->travel(46)->minutes();
        $this->postJson($path, ['code' => $padang])->assertOk()->assertJsonPath('stale', true)
            ->assertJsonPath('administrative_code', $padang);
        $this->travel(3)->hours();
        $this->postJson($path, ['code' => $bukit])->assertStatus(503)->assertJsonPath('data_type', 'unavailable');
    }
}
