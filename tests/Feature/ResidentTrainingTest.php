<?php

namespace Tests\Feature;

use App\Models\User;
use App\Services\ResidentTraining;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class ResidentTrainingTest extends TestCase
{
    use RefreshDatabase;

    public function test_opt_in_is_local_pinned_and_separate_from_operational_data(): void
    {
        $this->assertIsolatedTestStorage();
        $file = dirname(base_path()).'/SIAGANOW_CONTENT/siaganow.json';
        if (! is_file($file)) {
            $this->markTestSkipped('Optional resident content not installed.');
        }
        Http::preventStrayRequests();
        config(['siaganow.demo_mode' => true, 'siaganow.bmkg_adm4' => '']);
        $service = app(ResidentTraining::class);
        $this->assertNull($service->read());
        $this->get('/')->assertOk()->assertDontSee('data-coverage', false)
            ->assertDontSee('id="coverage-details"', false);
        $flag = storage_path('app/private/resident-training.sha256');
        mkdir(dirname($flag), 0700, true);
        file_put_contents($flag, 'invalid');
        $this->assertNull($service->read());
        file_put_contents($flag, hash_file('sha256', $file));

        $response = $this->getJson('/api/home')->assertOk()
            ->assertJsonPath('statistics.events', 20)->assertJsonPath('statistics.affected_people', 587)
            ->assertJsonPath('statistics.districts', 4)->assertJsonPath('warning.active', false)
            ->assertJsonPath('warning.status', 'unknown')->assertJsonPath('training.synthetic', true)
            ->assertJsonMissingPath('training.profile')->assertJsonMissingPath('training.topics');
        $response->assertJsonPath('training.city', 'Kota Padang')->assertJsonPath('training.district', 'Koto Tangah')
            ->assertJsonPath('training.regions.Kuranji.site', 'Batang Kuranji')
            ->assertJsonPath('training.family.meeting_point', 'Shelter S1 Koto Tangah')
            ->assertJsonPath('training.family.members.0.name', 'Rian Pratama')
            ->assertJsonPath('training.family.members.2.safety_status', 'unsafe')
            ->assertJsonMissingPath('training.family.members.0.phone')
            ->assertJsonPath('training.notifications.0.is_read', false)
            ->assertJsonPath('training.notifications.3.is_read', true)
            ->assertJsonPath('training.notifications.0.source', 'Skenario SiagaNow');
        $user = User::factory()->create();
        $this->withToken($user->createToken('mobile', ['mobile'])->plainTextToken)
            ->putJson('/api/family-example/safety', [
                'request_id' => 'example-only', 'safety_status' => 'unsafe', 'message' => 'Contoh',
            ])->assertOk()->assertJsonPath('data.safety_status', 'unsafe')->assertJsonPath('data.message', 'Contoh');
        $this->assertDatabaseCount('family_reports', 0);
        \Illuminate\Support\Facades\Auth::forgetGuards();
        $this->flushHeaders();
        $regions = $response->json('training.regions');
        $this->assertCount(4, $regions);
        $centroids = $response->json('training.centroids');
        $this->assertCount(16, $centroids);
        foreach (array_merge(array_keys($regions), $response->json('training.locations')) as $label) {
            $point = $centroids[explode(',', $label)[0]];
            $this->assertGreaterThan(0, $point['radius_deg']);
            $this->assertTrue(is_numeric($point['lat']) && is_numeric($point['lng']));
        }
        $this->assertCount(6, $response->json('training.shelters'));
        foreach ($response->json('training.shelters') as $place) {
            $this->assertSame('illustration', $place['preview']['kind']);
            $this->assertStringStartsWith($centroids[$place['district']]['code'].'.', $place['preview']['area_code']);
            $this->assertArrayNotHasKey('latitude', $place);
            $this->assertArrayNotHasKey('longitude', $place);
        }
        $this->assertSame(0, $response->json('training.shelters.4.available'));
        foreach ($regions as $region) {
            $this->assertCount(8, $region['forecasts']);
        }
        $this->assertSame(121, $regions['Koto Tangah']['water']);
        $this->assertNull($regions['Lubuk Kilangan']['water']);
        $this->assertNull($regions['Padang Barat']['alert']);
        $this->assertSame(82, $response->json('training.shelters.0.available'));
        $this->assertCount(4, $response->json('training.reports'));
        $this->assertCount(6, $response->json('training.notifications'));
        $home = $this->get('/')->assertOk()->assertSee('Siaga Bencana, Selamat Bersama')->assertSee('Pilih wilayah cuaca')
            ->assertDontSee('12 km/jam')->assertSee('82 tempat tersedia')
            ->assertSee('aria-controls="coverage-details"', false)
            ->assertSee('Sumatera Barat · rincian skenario')
            ->assertSee('20 kejadian · 4 kecamatan')
            ->assertDontSee('unpkg.com/leaflet')
            ->assertSee('121 cm')->assertSee('587')->assertSee('Muka air Batang Kandis naik')
            ->assertDontSee('Mode latihan')->assertDontSee('Materi latihan');
        $this->assertSame(1, substr_count($home->getContent(), 'id="sn-brand-name" class="sn-site-brand-name">SiagaNow</span>'));
        $home->assertSee('href="'.route('statistik-kejadian').'">Lihat kejadian</a>', false)
            ->assertSee('href="'.route('statistik-kejadian').'" class="sn-other-item', false);
        $home->assertDontSee('<details', false)->assertSee('aria-labelledby="sn-brand-name sn-brand-tagline"', false);
        $this->get('/maps')->assertOk()->assertSee('Titik ilustrasi · Bukan lokasi evakuasi resmi')->assertDontSee('Lokasi fiktif')->assertViewHas('usingDemoShelters', false);
        $this->getJson('/api/shelters')->assertOk()->assertJsonCount(0, 'data');
        $news = $this->getJson('/api/news')->assertOk()->assertJsonCount(6, 'data')
            ->assertJsonPath('data.0.id', 'kabar-warga-latihan-n1')
            ->assertJsonPath('data.0.published_at', '2026-12-15T09:27:00+07:00')
            ->assertJsonPath('data.0.is_simulated', true)->assertJsonPath('data.0.source_url', null);
        $this->get('/berita-kebencanaan?kategori=kabar-warga')->assertOk()
            ->assertSee($news->json('data.0.title'))->assertSee('Cerita fiksi');
        $this->get($news->json('data.0.url'))->assertOk()->assertSee($news->json('data.0.title'))
            ->assertSee($news->json('data.0.body'));
        config(['siaganow.bmkg_adm4' => '13.71.01.1001']);
        Http::fake(['https://www.bmkg.go.id/publik/cuaca/*' => Http::response([], 503)]);
        $this->getJson('/api/home')->assertOk()->assertJsonPath('weather.data_type', 'unavailable')
            ->assertJsonPath('training.synthetic', true);
        config(['siaganow.bmkg_adm4' => '']);
        $this->get('/statistik-kejadian')->assertOk()->assertSee('587 terdampak');
        $this->get('/panduan-kesiapsiagaan')->assertOk()->assertSee('Periksa tas siaga');
        $this->getJson('/api/preparedness')->assertOk()->assertJsonCount(5, 'topics.tas.sections.1.items');
        $this->actingAs(User::factory()->create());
        $this->get('/report/status')->assertOk()->assertSee('Riwayat berikut adalah cerita fiksi');
        // The personal badge counts operational notices only. The training list is separate.
        $this->assertCount(3, collect($response->json('training.notifications'))->whereStrict('is_read', false));
        $this->get('/notifications')->assertOk()->assertSee('Skenario SiagaNow')->assertSee('0 notifikasi belum dibaca')
            ->assertSee('Pemantauan Batang Kandis')->assertSee('Waspada')->assertDontSee('[SIMULASI]');
        $this->get('/risk-check')->assertOk()->assertSee('selectTrainingDistrict')->assertSee('Koto Tangah');
        config(['siaganow.demo_mode' => false]);
        $this->getJson('/api/home')->assertOk()->assertJsonMissingPath('training');
        config(['siaganow.demo_mode' => true]);
        $this->app['env'] = 'production';
        $this->assertNull($service->read());
    }
}
