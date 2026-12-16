<?php

namespace Tests\Feature;

use App\Models\HazardZone;
use App\Models\Shelter;
use App\Services\PublicHazardOverlay;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Js;
use Tests\TestCase;

final class PublicHazardOverlayTest extends TestCase
{
    use RefreshDatabase;

    private const EXTERIOR = [[100.3, -1.1], [100.6, -1.1], [100.6, -0.8], [100.3, -0.8], [100.3, -1.1]];
    private const HOLE = [[100.4, -1], [100.5, -1], [100.5, -0.9], [100.4, -0.9], [100.4, -1]];
    private const OTHER = [[100.7, -1], [100.8, -1], [100.8, -0.9], [100.7, -1]];

    public function test_geometry_provenance_and_script_safe_serialization(): void
    {
        config(['siaganow.demo_mode' => true]);
        $polygon = ['type' => 'Polygon', 'coordinates' => [self::EXTERIOR, self::HOLE]];
        $multi = ['type' => 'MultiPolygon', 'coordinates' => [[self::EXTERIOR], [self::OTHER]]];
        $name = 'Zona 日本語 </script><img src=x onerror=alert(1)>';
        $verified = $this->zone([
            'name' => $name,
            'source' => 'Data Simulasi — Padang',
            'source_url' => 'javascript:alert(1)',
            'area_geojson' => $polygon + ['private' => 'private-geometry-value'],
        ]);
        $second = $this->zone(['area_geojson' => $multi]);
        $simple = $this->zone();
        $this->zone(['verified_at' => null]);
        $shelter = $this->shelter();

        $response = $this->get(route('maps'))->assertOk()
            ->assertSee('Tampilkan zona bahaya')->assertDontSee($name, false)
            ->assertDontSee('private-geometry-value')->assertDontSee('javascript:alert(1)', false);
        $result = $response->viewData('hazardOverlay');
        $this->assertSame('available', $result['state']);
        $this->assertSame([$verified->id, $second->id, $simple->id], array_column($result['features'], 'id'));
        $this->assertSame($polygon, $result['features'][0]['geometry']);
        $this->assertSame($multi, $result['features'][1]['geometry']);
        $this->assertSame($simple->area_geojson, $result['features'][2]['geometry']);
        $this->assertSame([
            'name' => $name, 'hazardType' => 'Banjir', 'severity' => 'high', 'source' => 'Data Simulasi — Padang',
            'sourceUrl' => null, 'verifiedAt' => $verified->fresh()->verified_at->toIso8601String(),
        ], $result['features'][0]['properties']);
        $this->assertSame('https://example.test/source', $result['features'][1]['properties']['sourceUrl']);
        $this->assertSame('javascript:alert(1)', $verified->fresh()->source_url);
        $this->assertSame($shelter->id, $response->viewData('shelters')->sole()->id);
        $response->assertSee(Js::from($result['features'])->toHtml(), false);
        // Optional export for the offline real-browser acceptance procedure.
        if ($html = getenv('SIAGANOW_OVERLAY_TEST_HTML')) {
            file_put_contents($html, $response->getContent());
        }
    }

    public function test_empty_data_with_demo_enabled_and_query_failure_are_distinct(): void
    {
        config(['siaganow.demo_mode' => true]);
        $this->zone(['verified_at' => null]);
        $this->get(route('maps'))->assertOk()->assertSee('Belum ada zona bahaya terverifikasi')
            ->assertViewHas('hazardOverlay', fn ($data) => $data['state'] === 'empty' && $data['features'] === []);
        $shelter = $this->shelter();
        Schema::drop('hazard_zones');
        $response = $this->get(route('maps'))->assertOk()->assertSee('Data zona bahaya sementara tidak tersedia')
            ->assertViewHas('hazardOverlay', fn ($data) => $data['state'] === 'unavailable' && $data['features'] === []);
        $this->assertSame($shelter->id, $response->viewData('shelters')->sole()->id);
        $response->assertViewHas('databaseAvailable', true);
    }

    public function test_invalid_legacy_geometry_is_excluded_without_storage_changes(): void
    {
        $invalid = $this->zone(['area_geojson' => ['type' => 'Point', 'coordinates' => [100, -1]]]);
        $oversized = $this->zone(['area_geojson' => ['type' => 'Polygon', 'extra' => str_repeat('x', 65_536)]]);
        $this->zone(['area_geojson' => null]);
        $valid = $this->zone();
        $data = $this->get(route('maps'))->assertOk()->assertSee('Beberapa batas zona tidak dapat ditampilkan')
            ->viewData('hazardOverlay');

        $this->assertSame('partial', $data['state']);
        $this->assertTrue($data['invalidGeometry']);
        $this->assertFalse($data['truncated']);
        $this->assertSame([$valid->id], array_column($data['features'], 'id'));
        $this->assertSame($invalid->area_geojson, $invalid->fresh()->area_geojson);
        $this->assertSame($oversized->area_geojson, $oversized->fresh()->area_geojson);
        $valid->delete();
        $this->get(route('maps'))->assertViewHas('hazardOverlay', fn ($partial) => $partial['state'] === 'partial'
            && $partial['features'] === []);
    }

    public function test_candidate_limit_is_detected_with_one_sentinel(): void
    {
        $ids = [];
        for ($i = 0; $i < PublicHazardOverlay::MAX_CANDIDATES; $i++) {
            $ids[] = $this->zone()->id;
        }
        $this->get(route('maps'))->assertViewHas('hazardOverlay', fn ($data) => $data['state'] === 'available');
        $sentinel = $this->zone(['area_geojson' => null]);
        $data = $this->get(route('maps'))->assertOk()->assertSee('Hanya sebagian zona yang dapat ditampilkan')
            ->viewData('hazardOverlay');

        $this->assertSame('partial', $data['state']);
        $this->assertTrue($data['truncated']);
        $this->assertFalse($data['invalidGeometry']);
        $this->assertSame($ids, array_column($data['features'], 'id'));
        $this->assertDatabaseHas('hazard_zones', ['id' => $sentinel->id]);
    }

    private function zone(array $overrides = []): HazardZone
    {
        return HazardZone::create($overrides + [
            'name' => 'Zona sintetis', 'hazard_type' => 'Banjir', 'severity' => 'high',
            'source' => 'Sumber sintetis', 'source_url' => 'https://example.test/source',
            'verified_at' => now(), 'area_geojson' => ['type' => 'Polygon', 'coordinates' => [self::EXTERIOR]],
        ]);
    }

    private function shelter(): Shelter
    {
        return Shelter::create([
            'name' => 'Shelter sintetis', 'address' => 'Alamat sintetis', 'latitude' => -0.95, 'longitude' => 100.42,
            'capacity' => 10, 'status' => 'active', 'verified_at' => now(),
        ]);
    }
}
