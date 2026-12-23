<?php

namespace Tests\Feature;

use App\Models\FloodAlertEvent;
use App\Models\Shelter;
use App\Models\User;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Illuminate\Testing\TestResponse;
use Tests\TestCase;

class HomepageDataIsolationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        config(['app.debug' => false, 'siaganow.demo_mode' => false, 'siaganow.bmkg_adm4' => '']);
        $this->travelTo(Carbon::parse('2026-01-01T00:00:00Z'));
    }

    public function test_missing_flood_table_leaves_the_public_homepage_usable(): void
    {
        Schema::rename('flood_alert_events', 'fixture_unavailable_flood_alert_events');

        $response = $this->get('/');
        $this->record('missing-table', $response);

        $response->assertOk()
            ->assertSee('Prakiraan belum tersedia')->assertSee('Status peringatan belum diperiksa')
            ->assertSee('Buat Laporan Bencana')->assertSee('Masuk untuk melihat')
            ->assertDontSee('0 cm')->assertDontSee('[SIMULASI] Feed peringatan banjir')
            ->assertDontSee('Data simulasi banjir tidak dapat dimuat.');
        $response->assertViewHas('manualFloodSimulations', fn ($events) => $events === null);
        $this->getJson('/api/home')->assertOk()->assertJsonPath('data_type', 'unavailable')
            ->assertJsonMissingPath('flood_detection')->assertJsonPath('warning.status', 'unknown')
            ->assertJsonMissingPath('manualFloodSimulations');
    }

    public function test_healthy_home_renders_real_fixture_values_and_keeps_source_and_navigation(): void
    {
        $this->forecast('2026-01-01T02:00:00Z');
        $this->event('Lokasi Uji', 'admin_manual_simulation', 42.5);
        $this->event('Lokasi tanpa pengukuran', 'admin_manual_simulation', null);
        $this->event('Lokasi sumber asing', 'unsupported', 999);
        $this->event('Lokasi webcam', 'ai_webcam', 999);

        $response = $this->get('/');
        $this->record('valid-data', $response);
        $response->assertOk()
            ->assertViewHas('manualFloodSimulations', function ($events): bool {
                return $events->pluck('location')->all() === ['Lokasi Uji', 'Lokasi tanpa pengukuran']
                    && $events->firstWhere('location', 'Lokasi Uji')?->water_level_cm === 42.5
                    && $events->firstWhere('location', 'Lokasi tanpa pengukuran')?->water_level_cm === null;
            })
            ->assertDontSee('Cuaca Fixture')->assertSee('Pilih wilayah cuaca')
            ->assertSee('BPBD Sumatera Barat')->assertSee('https://bnpb.go.id/berita', false)
            ->assertSee(route('panduan-kesiapsiagaan'), false)
            ->assertDontSee('[SIMULASI] Feed peringatan banjir')
            ->assertDontSee('Lokasi sumber asing')->assertDontSee('Lokasi webcam')
            ->assertDontSee('Data simulasi banjir tidak dapat dimuat.')->assertDontSee('0 cm');
        Http::assertNothingSent();
        $this->postJson('/api/weather-local', ['code' => '13.71.01.1001'])->assertOk()
            ->assertJsonPath('current.condition', 'Cuaca Fixture');
        Http::assertSentCount(1);
    }

    public function test_no_eligible_events_is_successfully_empty(): void
    {
        $response = $this->get('/');
        $this->record('empty', $response);
        $response->assertOk()->assertViewHas('manualFloodSimulations', fn ($events) => $events->isEmpty())
            ->assertDontSee('[SIMULASI] Feed peringatan banjir')->assertDontSee('Sumber tidak didukung')
            ->assertDontSee('Data simulasi banjir tidak dapat dimuat.');

        $this->event('Sumber tidak didukung', 'unsupported', 999);
        $this->get('/')->assertOk()->assertViewHas('manualFloodSimulations', fn ($events) => $events->isEmpty())
            ->assertDontSee('Sumber tidak didukung');
    }

    public function test_missing_required_column_preserves_healthy_weather_for_signed_in_user(): void
    {
        $this->forecast('2026-01-01T02:00:00Z');
        $this->event('Lokasi Uji', 'admin_manual_simulation', 42.5);
        Shelter::create([
            'name' => 'Aula Padang Barat',
            'latitude' => -1.5,
            'longitude' => 100.5,
            'verified_at' => now(),
        ]);
        Schema::table('flood_alert_events', fn ($table) => $table->dropColumn('water_level_cm'));

        $response = $this->actingAs(User::factory()->create())->get('/');
        $this->record('missing-column', $response);
        $response->assertOk()
            ->assertViewHas('manualFloodSimulations', fn ($events) => $events === null)
            ->assertDontSee('Cuaca Fixture')->assertSee('Pilih wilayah cuaca')->assertSee('Lihat notifikasi')
            ->assertSee('Aula Padang Barat')
            ->assertSee(route('panduan-kesiapsiagaan'), false)
            ->assertDontSee('[SIMULASI] Feed peringatan banjir')
            ->assertDontSee('Data simulasi banjir tidak dapat dimuat.')
            ->assertDontSee('Lokasi Uji')->assertDontSee('0 cm');
        $this->postJson('/api/weather-local', ['code' => '13.71.01.1001'])->assertOk()
            ->assertJsonPath('current.condition', 'Cuaca Fixture');
    }

    public function test_database_failure_uses_one_query_and_logs_no_exception_payload(): void
    {
        Log::shouldReceive('warning')->once()->with('Homepage manual flood simulation query failed');
        $attempts = 0;
        DB::connection()->beforeExecuting(function (string $query) use (&$attempts): void {
            if (str_contains($query, 'flood_alert_events')) {
                $attempts++;
                throw new QueryException('sqlite', 'synthetic SQL', ['synthetic binding'], new \PDOException('synthetic detail'));
            }
        });

        $response = $this->get('/');
        $this->record('query-failure', $response);
        $response->assertOk()
            ->assertViewHas('manualFloodSimulations', fn ($events) => $events === null)
            ->assertDontSee('Data simulasi banjir tidak dapat dimuat.')
            ->assertDontSee('synthetic SQL')->assertDontSee('synthetic binding')->assertDontSee('synthetic detail')
            ->assertDontSee('Stack trace')->assertDontSee('flood_alert_events');
        $this->assertSame(1, $attempts);
    }

    public function test_expired_weather_leaves_the_labelled_flood_feed_available(): void
    {
        $this->forecast('2025-12-31T22:00:00Z');
        $this->event('Lokasi Uji', 'admin_manual_simulation', 42.5);

        $response = $this->get('/');
        $this->record('expired-weather', $response);
        $response->assertOk()->assertSee('Prakiraan belum tersedia')->assertDontSee('Cuaca Fixture')
            ->assertDontSee('[SIMULASI] Feed peringatan banjir')
            ->assertViewHas('manualFloodSimulations', fn ($events) => $events->count() === 1
                && $events->first()->location === 'Lokasi Uji'
                && $events->first()->water_level_cm === 42.5);
    }

    public function test_unexpected_application_exception_is_allowed_to_propagate(): void
    {
        DB::connection()->beforeExecuting(function (string $query): void {
            if (str_contains($query, 'flood_alert_events')) {
                throw new \LogicException('Synthetic application failure');
            }
        });

        $this->withoutExceptionHandling();
        $this->expectException(\LogicException::class);
        $this->expectExceptionMessage('Synthetic application failure');
        $this->get('/');
    }

    private function event(string $location, string $source, ?float $level): void
    {
        FloodAlertEvent::create([
            'id' => (string) Str::uuid(),
            'source' => $source,
            'previous_status' => 'manual',
            'status' => 'warning',
            'location' => $location,
            'water_level_cm' => $level,
            'observed_at' => now(),
            'delivery_status' => 'pending',
        ]);
    }

    private function forecast(string $period): void
    {
        config(['siaganow.bmkg_adm4' => '13.71.01.1001']);
        Cache::store('file')->forget('bmkg_forecast_adm4_v2_13_71_01_1001');
        Http::fake([
            'https://www.bmkg.go.id/publik/cuaca/*' => Http::response([
                'lokasi' => ['adm4' => '13.71.01.1001', 'desa' => 'Desa Fixture'],
                'data' => [['cuaca' => [[[
                    'utc_datetime' => $period,
                    'analysis_date' => '2025-12-31T21:00:00Z',
                    't' => 26,
                    'weather_desc' => 'Cuaca Fixture',
                ]]]]],
            ]),
        ]);
    }

    private function record(string $fixture, TestResponse $response): void
    {
        if ($path = getenv('IMP_HOMEPAGE_EVIDENCE')) {
            $body = $response->getContent();
            preg_match_all('~<(?:h[12]|p)[^>]*>(.*?)</(?:h[12]|p)>~s', $body, $matches);
            $headings = array_map(fn ($tag) => trim(strip_tags($tag)), $matches[0]);
            $markers = array_values(array_filter($headings, fn ($tag) => preg_match(
                '/^(?:Server Error|Data simulasi banjir|Status peringatan|Prakiraan belum|\[SIMULASI\]|Buat Laporan|WASPADA.*Lokasi Uji|Cuaca Fixture)/u',
                $tag,
            )));
            file_put_contents($path, json_encode([
                'fixture' => $fixture,
                'http' => $response->getStatusCode(),
                'rendered_text' => $markers,
            ], JSON_UNESCAPED_UNICODE)."\n", FILE_APPEND | LOCK_EX);
            if (preg_match('~(<main id="home-dashboard".*?</main>)~s', $body, $main)) {
                file_put_contents(dirname($path)."/{$fixture}.html", $main[1]);
            }
        }
    }
}
