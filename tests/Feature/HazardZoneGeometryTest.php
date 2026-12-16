<?php

namespace Tests\Feature;

use App\Models\AdminAuditLog;
use App\Models\AdminRole;
use App\Models\HazardZone;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Testing\TestResponse;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class HazardZoneGeometryTest extends TestCase
{
    use RefreshDatabase;

    #[DataProvider('baselineCases')]
    public function test_invalid_geometry_does_not_enter_storage(string $fixture, array $geometry, string $message): void
    {
        $this->actingAs($this->administrator());
        $response = $this->postJson(route('admin.zones.store'), $this->payload(json_encode($geometry)));
        $this->record($fixture, $response, $geometry);

        $response->assertUnprocessable()->assertJsonValidationErrors('area_geojson')
            ->assertJsonPath('errors.area_geojson.0', $message);
        $this->assertDatabaseCount('hazard_zones', 0);
        $this->assertDatabaseCount('admin_audit_logs', 0);
    }

    public static function baselineCases(): array
    {
        return [
            'empty' => ['empty', self::polygon([]), 'Polygon harus memuat minimal satu cincin.'],
            'unclosed' => ['unclosed', self::polygon([[[0, 0], [2, 0], [2, 2], [0, 2]]]), 'Posisi awal dan akhir cincin harus sama.'],
            'longitude' => ['longitude', self::polygon([[[0, 0], [181, 0], [2, 2], [0, 0]]]), 'Gunakan urutan bujur, lintang dengan bujur -180 sampai 180 dan lintang -90 sampai 90.'],
            'bow tie' => ['bow_tie', self::polygon([[[0, 0], [2, 2], [0, 2], [2, 0], [0, 0]]]), 'Cincin tidak boleh memotong atau menyentuh dirinya sendiri.'],
        ];
    }

    #[DataProvider('invalidCases')]
    public function test_structural_topology_and_work_limits(string $fixture, array|string $geometry, string $fragment): void
    {
        $this->actingAs($this->administrator());
        $json = is_array($geometry) ? json_encode($geometry, JSON_THROW_ON_ERROR) : $geometry;
        $response = $this->postJson(route('admin.zones.store'), $this->payload($json));
        $response->assertUnprocessable()->assertJsonValidationErrors('area_geojson');
        $this->assertStringContainsString($fragment, $response->json('errors.area_geojson.0'));
        $this->assertDatabaseCount('hazard_zones', 0);
        $this->assertDatabaseCount('admin_audit_logs', 0);
        $this->record($fixture, $response, $geometry);
    }

    public static function invalidCases(): array
    {
        $outer = self::square(0, 0, 10, 10);
        $standard = self::square(0, 0, 2, 2);
        $tri = [[0, 0], [2, 0], [1, 1], [0, 0]];
        $deep = 'leaf';
        for ($i = 0; $i < 33; $i++) {
            $deep = [$deep];
        }

        return [
            'feature collection' => ['feature_collection', ['type' => 'FeatureCollection', 'features' => []], 'Polygon atau MultiPolygon'],
            'feature wrapper' => ['feature_wrapper', ['type' => 'Feature', 'geometry' => self::polygon([$standard])], 'Polygon atau MultiPolygon'],
            'non-object root' => ['non_object_root', '[]', 'Polygon atau MultiPolygon'],
            'legacy crs' => ['legacy_crs', self::polygon([$standard]) + ['crs' => null], 'WGS 84'],
            'malformed json' => ['malformed_json', '{"type":', 'JSON yang valid'],
            'coordinate object' => ['coordinate_object', '{"type":"Polygon","coordinates":{"0":[[0,0],[2,0],[2,2],[0,0]]}}', 'coordinates harus berupa array'],
            'position object' => ['position_object', '{"type":"Polygon","coordinates":[[{"0":0,"1":0},[2,0],[1,1],[0,0]]]}', 'Gunakan posisi'],
            'incorrect nesting' => ['bad_nesting', self::polygon($standard), 'minimal empat posisi'],
            'empty multi' => ['empty_multi', ['type' => 'MultiPolygon', 'coordinates' => []], '1 sampai 16'],
            'latitude' => ['latitude', self::polygon([[[0, 0], [2, 91], [1, 1], [0, 0]]]), 'lintang -90 sampai 90'],
            'null' => ['null_coordinate', self::polygon([[[0, 0], [null, 0], [1, 1], [0, 0]]]), 'angka JSON'],
            'boolean' => ['boolean_coordinate', self::polygon([[[0, 0], [true, 0], [1, 1], [0, 0]]]), 'angka JSON'],
            'numeric string' => ['string_coordinate', self::polygon([[[0, 0], ['2', 0], [1, 1], [0, 0]]]), 'angka JSON'],
            'overflow' => ['overflow_coordinate', '{"type":"Polygon","coordinates":[[[0,0],[1e309,0],[1,1],[0,0]]]}', 'angka JSON'],
            'foreign member overflow' => ['foreign_overflow', '{"type":"Polygon","coordinates":[[[0,0],[2,0],[1,1],[0,0]]],"tag":1e309}', 'dapat direpresentasikan'],
            'mixed dimensionality' => ['mixed_dimensions', self::polygon([[[0, 0], [2, 0, 5], [1, 1], [0, 0]]]), 'Dimensi setiap posisi'],
            'four dimensional' => ['four_dimensions', self::polygon([[[0, 0, 0, 0], [2, 0], [1, 1], [0, 0]]]), 'Gunakan posisi'],
            'altitude not closed' => ['altitude_open', self::polygon([[[0, 0, 1], [2, 0, 1], [1, 1, 1], [0, 0, 2]]]), 'awal dan akhir'],
            'insufficient positions' => ['insufficient', self::polygon([[[0, 0], [2, 0], [0, 0]]]), 'minimal empat posisi'],
            'duplicate adjacent' => ['duplicate_adjacent', self::polygon([[[0, 0], [2, 0], [2, 0], [2, 2], [0, 0]]]), 'posisi berurutan'],
            'collinear' => ['collinear', self::polygon([[[0, 0], [1, 0], [2, 0], [0, 0]]]), 'berbalik atau bertumpang'],
            'collinear overlapping edges' => ['backtracking', self::polygon([[[0, 0], [3, 0], [2, 0], [2, 2], [0, 2], [0, 0]]]), 'berbalik atau bertumpang'],
            'degenerate area' => ['degenerate_area', self::polygon([[[0, 0], [2.2e-9, 0], [1.1e-9, 1.91e-9], [0, 0]]]), 'memiliki luas'],
            'self contact' => ['self_contact', self::polygon([[[0, 0], [4, 0], [4, 4], [2, 0], [0, 4], [0, 0]]]), 'dirinya sendiri'],
            'hole self intersection' => ['hole_bow_tie', self::polygon([$outer, [[1, 1], [4, 4], [1, 4], [4, 1], [1, 1]]]), 'dirinya sendiri'],
            'hole outside' => ['hole_outside', self::polygon([$outer, self::square(11, 11, 12, 12)]), 'seluruhnya di dalam'],
            'hole crossing' => ['hole_crossing', self::polygon([$outer, self::square(8, 8, 12, 12)]), 'seluruhnya di dalam'],
            'hole touching exterior' => ['hole_touching', self::polygon([$outer, self::square(0, 1, 2, 2)]), 'tanpa menyentuh'],
            'hole overlap' => ['holes_overlap', self::polygon([$outer, self::square(1, 1, 4, 4), self::square(3, 3, 6, 6)]), 'Lubang tidak boleh'],
            'hole containment' => ['holes_nested', self::polygon([$outer, self::square(1, 1, 5, 5), self::square(2, 2, 3, 3)]), 'Lubang tidak boleh'],
            'holes touch' => ['holes_touch', self::polygon([$outer, self::square(1, 1, 3, 3), self::square(3, 3, 5, 5)]), 'Lubang tidak boleh'],
            'components cross' => ['multi_cross', ['type' => 'MultiPolygon', 'coordinates' => [[$standard], [self::square(1, 1, 3, 3)]]], 'Batas komponen'],
            'components contain' => ['multi_contains', ['type' => 'MultiPolygon', 'coordinates' => [[$outer], [self::square(1, 1, 2, 2)]]], 'Area komponen'],
            'components touch point' => ['multi_vertex_touch', ['type' => 'MultiPolygon', 'coordinates' => [[self::square(0, 0, 2, 2)], [self::square(2, 2, 3, 3)]]], 'Batas komponen'],
            'components touch edge' => ['multi_edge_touch', ['type' => 'MultiPolygon', 'coordinates' => [[self::square(0, 0, 2, 2)], [self::square(2, 1, 3, 3)]]], 'Batas komponen'],
            'ambiguous precision' => ['near_boundary', self::polygon([$outer, self::square(5e-10, 1, 1, 2)]), 'tanpa menyentuh'],
            'uncut antimeridian' => ['antimeridian', self::polygon([self::square(-179, -1, 179, 1)]), 'antimeridian'],
            'both dateline sides' => ['seam_both', ['type' => 'MultiPolygon', 'coordinates' => [[self::square(-180, -1, -179, 1)], [self::square(179, -1, 180, 1)]]], 'kedua sisi'],
            'north pole' => ['north_pole', self::polygon([self::square(1, 89, 2, 90)]), 'kutub'],
            'south pole' => ['south_pole', self::polygon([self::square(1, -90, 2, -89)]), 'kutub'],
            'parse depth bound' => ['max_depth', self::polygon([$tri]) + ['tag' => $deep], 'kedalaman maksimal 32'],
            'byte bound' => ['max_bytes', json_encode(self::polygon([$tri]) + ['description' => str_repeat('x', 65_536)]), '64 KiB'],
            'ring bound' => ['max_rings', self::polygon(array_fill(0, 33, $tri)), '32 cincin'],
            'polygon bound' => ['max_polygons', ['type' => 'MultiPolygon', 'coordinates' => array_fill(0, 17, [$tri])], '1 sampai 16'],
            'position bound' => ['max_positions', self::polygon([self::regularRing(1024)]), '1024 posisi'],
            'work bound' => ['max_checks', self::polygon([self::regularRing(550)]), '150000 pemeriksaan'],
        ];
    }

    #[DataProvider('validCases')]
    public function test_valid_geometry_is_preserved_without_verification(string $fixture, array $geometry): void
    {
        $this->actingAs($this->administrator());
        $response = $this->postJson(route('admin.zones.store'), $this->payload(json_encode($geometry, JSON_THROW_ON_ERROR)));
        $zone = HazardZone::sole();
        $response->assertRedirect(route('admin.zones.edit', $zone));
        $this->assertEquals($geometry, $zone->area_geojson);
        $this->assertNull($zone->verified_at);
        $this->assertNull($zone->verified_by);
        $this->assertDatabaseHas('admin_audit_logs', ['action' => 'zone.created', 'subject_id' => $zone->id]);
        $this->record($fixture, $response, $geometry);
    }

    public static function validCases(): array
    {
        $outer = self::square(-3, -3, 3, 3);
        $hole = self::square(-1, -1, 1, 1);

        return [
            'simple counterclockwise' => ['simple_ccw', self::polygon([$outer])],
            'simple clockwise' => ['simple_cw', self::polygon([array_reverse($outer)])],
            'concave' => ['concave', self::polygon([[[0, 0], [4, 0], [4, 1], [1, 1], [1, 4], [0, 4], [0, 0]]])],
            'valid multiple holes' => ['with_holes', self::polygon([$outer, $hole, self::square(1.5, 1.5, 2, 2)])],
            'multipolygon' => ['disjoint_multi', ['type' => 'MultiPolygon', 'coordinates' => [[$outer], [self::square(4, 4, 5, 5)]]]],
            'island within hole' => ['multi_island_in_hole', ['type' => 'MultiPolygon', 'coordinates' => [[$outer, $hole], [self::square(-0.5, -0.5, 0.5, 0.5)]]]],
            'altitude' => ['consistent_3d', self::polygon([[[0, 0, 1], [2, 0, 2], [1, 1, -3], [0, 0, 1]]])],
            'near pole' => ['near_pole', self::polygon([self::square(1, 88, 2, 89.999)])],
            'west seam boundary' => ['west_seam', self::polygon([self::square(-180, -1, -179, 1)])],
            'east seam boundary' => ['east_seam', self::polygon([self::square(179, -1, 180, 1)])],
            'clear narrow clearance' => ['clear_boundary', self::polygon([$outer, self::square(-3 + 5e-9, 0, -1, 1)])],
            'work just below cap' => ['under_work_limit', self::polygon([self::regularRing(549)])],
        ];
    }

    public function test_invalid_update_preserves_existing_zone_and_verification_without_update_audit(): void
    {
        $editor = $this->administrator();
        $this->actingAs($editor);
        $initial = self::polygon([self::square(0, 0, 2, 2)]);
        $zone = HazardZone::create([
            ...$this->payload(json_encode($initial)),
            'area_geojson' => $initial, 'verified_at' => now(), 'verified_by' => $editor->id,
        ]);
        $previous = $zone->fresh()->getRawOriginal();

        $replacement = self::polygon([[[0, 0], [2, 2], [0, 2], [2, 0], [0, 0]]]);
        $response = $this->putJson(route('admin.zones.update', $zone), [
            ...$this->payload(json_encode($replacement)), 'name' => 'Perubahan tidak valid',
        ]);
        $response->assertUnprocessable()->assertJsonValidationErrors('area_geojson');
        $this->assertSame($previous, $zone->fresh()->getRawOriginal());
        $this->assertDatabaseCount('admin_audit_logs', 0);
        $this->record('invalid_update', $response, $replacement);

        $valid = ['type' => 'MultiPolygon', 'coordinates' => [[self::square(-3, -3, -2, -2)], [self::square(4, 4, 5, 5)]]];
        $success = $this->put(route('admin.zones.update', $zone), $this->payload(json_encode($valid)));
        $success->assertRedirect();
        $this->assertEquals($valid, $zone->fresh()->area_geojson);
        $this->assertNull($zone->fresh()->verified_by);
        $this->assertDatabaseHas('admin_audit_logs', ['action' => 'zone.updated', 'subject_id' => $zone->id]);
        $this->record('valid_update', $success, $valid);
    }

    public function test_map_view_data_stays_verified_only_and_foreign_metadata_retains_json_shape(): void
    {
        $this->actingAs($this->administrator());
        $geometry = self::polygon([self::square(0, 0, 2, 2)]) + ['bbox' => [0, 0, 2, 2], 'syntheticMetadata' => (object) []];
        $this->post(route('admin.zones.store'), $this->payload(json_encode($geometry)))->assertRedirect();
        $zone = HazardZone::sole();
        $raw = json_decode(DB::table('hazard_zones')->value('area_geojson'), false, 32, JSON_THROW_ON_ERROR);
        $this->assertSame($geometry['bbox'], $raw->bbox);
        $this->assertInstanceOf(\stdClass::class, $raw->syntheticMetadata);

        $this->get(route('maps'))->assertOk()->assertViewHas('hazardZones', fn ($zones) => $zones->isEmpty());
        $this->patch(route('admin.zones.verify', $zone), ['verified' => true, 'revision' => app(\App\Services\VerificationRevision::class)->fingerprint($zone->fresh())])->assertRedirect();
        $this->get(route('maps'))->assertOk()->assertViewHas('hazardZones', fn ($zones) => $zones->sole()->id === $zone->id);
    }

    public function test_admin_permissions_and_form_validation_feedback_stay_in_place(): void
    {
        $valid = json_encode(self::polygon([self::square(0, 0, 2, 2)]));
        $this->actingAs($this->administrator('content-admin'))->postJson(route('admin.zones.store'), $this->payload($valid))
            ->assertForbidden();
        $this->assertDatabaseCount('hazard_zones', 0);
        $this->assertDatabaseCount('admin_audit_logs', 0);

        $this->actingAs($this->administrator())->from(route('admin.zones.create'))
            ->post(route('admin.zones.store'), $this->payload('{"type":"Polygon","coordinates":[]}'))
            ->assertRedirect(route('admin.zones.create'))->assertSessionHasErrors('area_geojson');
    }

    private static function square(float $x1, float $y1, float $x2, float $y2): array
    {
        return [[$x1, $y1], [$x2, $y1], [$x2, $y2], [$x1, $y2], [$x1, $y1]];
    }

    private static function regularRing(int $vertices): array
    {
        $ring = [];
        for ($i = 0; $i < $vertices; $i++) {
            $angle = 2 * M_PI * $i / $vertices;
            $ring[] = [cos($angle), sin($angle)];
        }
        $ring[] = $ring[0];

        return $ring;
    }

    private static function polygon(array $rings): array
    {
        return ['type' => 'Polygon', 'coordinates' => $rings];
    }

    private function administrator(string $role = 'disaster-officer'): User
    {
        $user = User::factory()->create();
        $user->adminRoles()->attach(AdminRole::where('slug', $role)->value('id'));

        return $user;
    }

    private function payload(string $geometry): array
    {
        return [
            'name' => 'Zona sintetis', 'hazard_type' => 'Banjir', 'severity' => 'unknown',
            'area_geojson' => $geometry, 'source' => 'Sumber sintetis', 'source_url' => 'https://example.test/zone',
        ];
    }

    private function record(string $fixture, TestResponse $response, array|string $geometry): void
    {
        if ($path = getenv('IMP_GEOMETRY_EVIDENCE')) {
            $decoded = json_decode($response->getContent(), true);
            $state = HazardZone::query()->get(['area_geojson', 'verified_at', 'verified_by']);
            file_put_contents($path, json_encode([
                'fixture' => $fixture, 'http' => $response->getStatusCode(), 'geometry' => $geometry,
                'errors' => $decoded['errors'] ?? null, 'stored' => $state,
                'success_audits' => AdminAuditLog::query()->whereLike('action', 'zone.%')->pluck('action'),
            ], JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE)."\n", FILE_APPEND | LOCK_EX);
        }
    }
}
