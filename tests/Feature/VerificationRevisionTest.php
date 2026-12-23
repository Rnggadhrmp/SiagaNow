<?php

namespace Tests\Feature;

use App\Models\AdminAlert;
use App\Models\AdminAuditLog;
use App\Models\AdminRole;
use App\Models\AffectedRoad;
use App\Models\HazardZone;
use App\Models\Shelter;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Testing\TestResponse;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class VerificationRevisionTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->travelTo(Carbon::parse('2026-06-01T00:00:00Z'));
    }

    #[DataProvider('entities')]
    public function test_material_edit_invalidates_verification_and_public_visibility(string $type): void
    {
        $editor = $this->editor();
        [$record, $payload] = $this->fixture($type, $editor);
        $this->actingAs($editor);
        $this->record($type.'_before', $type, $record);
        $this->assertTrue($this->publiclyVisible($type, $record));

        $replacement = $this->changed($type, $payload);
        $response = $this->putJson(route("admin.{$type}.update", $record), $replacement);
        $this->record($type.'_after', $type, $record, $response);
        $response->assertRedirect();
        $current = $record->fresh();
        $this->assertNull($current->verified_at);
        $this->assertNull($current->verified_by);
        $this->assertSame('Sumber kedua', $current->source ?? $current->source_name);
        $this->assertFalse($this->publiclyVisible($type, $record));
        $audit = AdminAuditLog::where('subject_type', class_basename($record))->sole();
        $this->assertTrue($audit->metadata['verification_invalidated']);
    }

    #[DataProvider('entities')]
    public function test_no_op_and_normalized_equivalence_keep_review_identity(string $type): void
    {
        $editor = $this->editor();
        [$record, $payload] = $this->fixture($type, $editor);
        $this->actingAs($editor);
        $token = $this->formRevision($type, $record);
        $old = $record->fresh()->getRawOriginal();
        $this->putJson(route("admin.{$type}.update", $record), $payload)->assertRedirect();

        $equivalent = array_replace($payload, match ($type) {
            'zones' => ['area_geojson' => '{"coordinates":[[[1.0,1],[2,1],[2,2],[1,1]]],"type":"Polygon"}'],
            'shelters' => ['latitude' => '1.1', 'longitude' => '2.200000000', 'capacity' => '10'],
            'alerts' => ['starts_at' => '2026-01-01T12:00:23', 'is_simulation' => '0'],
            'roads' => ['latitude' => '1.1', 'observed_at' => '2026-01-01T12:00:23', 'route_geojson' =>
                '{"coordinates":[[1,1],[2,2.0]],"type":"LineString"}'],
        });
        $response = $this->putJson(route("admin.{$type}.update", $record), $equivalent);
        $response->assertRedirect();
        $this->assertSame($old, $record->fresh()->getRawOriginal());
        $this->assertSame($token, $this->formRevision($type, $record));
        $this->assertTrue($this->publiclyVisible($type, $record));
        $audits = AdminAuditLog::whereLike('action', '%.updated')->get();
        $this->assertCount(2, $audits);
        foreach ($audits as $entry) {
            $this->assertSame(['changed_fields' => [], 'verification_invalidated' => false], $entry->metadata);
        }
        $this->record($type.'_noop', $type, $record, $response);
    }

    #[DataProvider('entities')]
    public function test_same_second_stale_missing_and_malformed_tokens_are_rejected_and_current_revision_is_verified(string $type): void
    {
        $editor = $this->editor();
        [$record, $payload] = $this->fixture($type, $editor);
        $this->actingAs($editor);
        $oldToken = $this->formRevision($type, $record);
        $sameSecond = $record->fresh()->getRawOriginal('updated_at');
        $this->putJson(route("admin.{$type}.update", $record), $this->changed($type, $payload))->assertRedirect();
        $this->assertSame($sameSecond, $record->fresh()->getRawOriginal('updated_at'));

        $target = route("admin.{$type}.verify", $record);
        foreach ([[], ['revision' => 'bad-token'], ['revision' => $oldToken]] as $bad) {
            $response = $this->patchJson($target, ['verified' => true] + $bad);
            $response->assertUnprocessable()->assertJsonValidationErrors('revision');
            $this->assertNull($record->fresh()->verified_at);
        }
        $this->record($type.'_stale', $type, $record, $response);
        $this->assertSame(0, AdminAuditLog::whereLike('action', '%.verified')->count());

        $newToken = $this->formRevision($type, $record);
        $this->assertNotSame($oldToken, $newToken);
        $verified = $this->patchJson($target, ['verified' => true, 'revision' => $newToken]);
        $verified->assertRedirect();
        $this->assertNotNull($record->fresh()->verified_at);
        $this->assertSame($editor->id, $record->fresh()->verified_by);
        $this->assertTrue($this->publiclyVisible($type, $record));
        $this->assertSame(1, AdminAuditLog::whereLike('action', '%.verified')->count());
        $this->record($type.'_reverified', $type, $record, $verified);
    }

    #[DataProvider('entities')]
    public function test_invalid_update_and_unauthorized_requests_preserve_review(string $type): void
    {
        $editor = $this->editor();
        [$record, $payload] = $this->fixture($type, $editor);
        $this->actingAs($editor);
        $token = $this->formRevision($type, $record);
        $previous = $record->fresh()->getRawOriginal();
        [$field, $invalid] = match ($type) {
            'zones' => ['area_geojson', '{"type":"Polygon","coordinates":[]}'],
            'shelters' => ['latitude', 91],
            'alerts' => ['area_geojson', '"not geometry"'],
            'roads' => ['route_geojson', '42'],
        };
        $update = route("admin.{$type}.update", $record);
        $verify = route("admin.{$type}.verify", $record);
        $this->putJson($update, array_replace($payload, [$field => $invalid]))
            ->assertUnprocessable()->assertJsonValidationErrors($field);
        $this->actingAs($this->editor('content-admin'));
        $this->putJson($update, $this->changed($type, $payload))->assertForbidden();
        $this->patchJson($verify, ['verified' => true, 'revision' => $token])->assertForbidden();
        $this->assertSame($previous, $record->fresh()->getRawOriginal());
        $this->assertDatabaseCount('admin_audit_logs', 0);
    }

    #[DataProvider('entities')]
    public function test_update_and_verification_audit_failure_roll_back_state(string $type): void
    {
        $editor = $this->editor();
        [$record, $payload] = $this->fixture($type, $editor);
        $this->actingAs($editor);
        $token = $this->formRevision($type, $record);
        $previous = $record->fresh()->getRawOriginal();
        AdminAuditLog::creating(static fn () => false);

        $failure = $this->putJson(route("admin.{$type}.update", $record), $this->changed($type, $payload));
        $failure->assertInternalServerError()->assertDontSee('Sumber kedua');
        $this->assertSame($previous, $record->fresh()->getRawOriginal());
        $this->patchJson(route("admin.{$type}.verify", $record), ['verified' => true, 'revision' => $token])
            ->assertInternalServerError();
        $this->assertSame($previous, $record->fresh()->getRawOriginal());
        $this->assertDatabaseCount('admin_audit_logs', 0);
        $this->record($type.'_rollback', $type, $record, $failure);
    }


    #[DataProvider('revocable')]
    public function test_explicit_revocation_clears_verifier_even_for_legacy_invalid_geometry(string $type): void
    {
        $editor = $this->editor();
        [$record] = $this->fixture($type, $editor);
        $this->actingAs($editor);
        if ($type === 'zones') {
            $record->forceFill(['area_geojson' => ['type' => 'Polygon', 'coordinates' => []]])->save();
        }
        $response = $this->patchJson(route("admin.{$type}.verify", $record), [
            'verified' => false, 'revision' => $this->formRevision($type, $record),
        ]);
        $response->assertRedirect();
        $this->assertNull($record->fresh()->verified_at);
        $this->assertNull($record->fresh()->verified_by);
        $this->assertFalse($this->publiclyVisible($type, $record));
        $this->assertSame(1, AdminAuditLog::whereLike('action', '%.unverified')->count());
        $this->record($type.'_revoked', $type, $record, $response);
    }

    public static function revocable(): array
    {
        return [['zones'], ['shelters']];
    }

    public function test_locked_reload_rejects_competing_update_after_route_binding(): void
    {
        $editor = $this->editor();
        [$zone] = $this->fixture('zones', $editor);
        $this->actingAs($editor);
        $oldToken = $this->formRevision('zones', $zone);
        $sameSecond = $zone->fresh()->getRawOriginal('updated_at');
        $interleaved = false;
        DB::connection()->beforeStartingTransaction(static function () use ($zone, &$interleaved): void {
            if (! $interleaved) {
                $interleaved = true;
                $zone->fresh()->forceFill(['source' => 'Pembaruan bersaing', 'verified_at' => null, 'verified_by' => null])->save();
            }
        });

        $response = $this->patchJson(route('admin.zones.verify', $zone), ['verified' => true, 'revision' => $oldToken]);
        $response->assertUnprocessable()->assertJsonValidationErrors('revision');
        $this->assertTrue($interleaved);
        $this->assertNull($zone->fresh()->verified_at);
        $this->assertSame('Pembaruan bersaing', $zone->fresh()->source);
        $this->assertSame($sameSecond, $zone->fresh()->getRawOriginal('updated_at'));
        $this->assertDatabaseCount('admin_audit_logs', 0);
        $this->record('competing_before_lock', 'zones', $zone, $response);
    }

    public function test_legacy_geometry_and_input_bounds_are_enforced_at_verification(): void
    {
        $editor = $this->editor();
        [$zone] = $this->fixture('zones', $editor, false);
        $this->actingAs($editor);
        $geometries = [
            ['type' => 'FeatureCollection', 'features' => []],
            ['type' => 'Polygon', 'coordinates' => [[[0, 0], [2, 2], [0, 2], [2, 0], [0, 0]]]],
            $zone->area_geojson + ['metadata' => str_repeat('x', 65_536)],
        ];
        foreach ($geometries as $index => $geometry) {
            $zone->forceFill(['area_geojson' => $geometry])->save();
            $raw = $zone->fresh()->getRawOriginal('area_geojson');
            $response = $this->patchJson(route('admin.zones.verify', $zone), [
                'verified' => true, 'revision' => $this->formRevision('zones', $zone),
            ]);
            $response->assertUnprocessable()->assertJsonValidationErrors('area_geojson');
            $this->assertSame($raw, $zone->fresh()->getRawOriginal('area_geojson'));
            $this->assertNull($zone->fresh()->verified_at);
            $this->record('legacy_'.$index, 'zones', $zone, $response);
        }
        $this->assertDatabaseCount('admin_audit_logs', 0);
    }

    public function test_review_token_is_bound_to_record_and_suppressed_when_form_has_unsaved_edits(): void
    {
        $editor = $this->editor();
        [$one] = $this->fixture('zones', $editor);
        [$two] = $this->fixture('zones', $editor);
        $this->actingAs($editor);
        $wrongToken = $this->formRevision('zones', $one);
        $this->assertNotSame($wrongToken, $this->formRevision('zones', $two));
        $this->patchJson(route('admin.zones.verify', $two), ['verified' => true, 'revision' => $wrongToken])
            ->assertUnprocessable()->assertJsonValidationErrors('revision');
        $this->withSession(['_old_input' => ['name' => 'Belum tersimpan']])->get(route('admin.zones.edit', $one))
            ->assertOk()->assertSee('Belum tersimpan')->assertDontSee('name="revision"', false);
    }

    public function test_active_edit_requires_reverification_to_be_public_without_changing_status(): void
    {
        $editor = $this->editor();
        [$alert, $payload] = $this->fixture('alerts', $editor);
        $this->actingAs($editor);
        $this->putJson(route('admin.alerts.update', $alert), $this->changed('alerts', $payload))->assertRedirect();
        $this->assertSame('active', $alert->fresh()->status);
        $this->patchJson(route('admin.alerts.status', $alert), ['status' => 'active'])
            ->assertUnprocessable()->assertJsonValidationErrors('status');
        $this->assertFalse($this->publiclyVisible('alerts', $alert));

        $simulated = array_replace($payload, ['is_simulation' => true]);
        $this->putJson(route('admin.alerts.update', $alert), $simulated)->assertRedirect();
        $this->assertSame('draft', $alert->fresh()->status);
        $this->patchJson(route('admin.alerts.verify', $alert), ['revision' => $this->formRevision('alerts', $alert)])
            ->assertUnprocessable()->assertJsonValidationErrors('source_url');
    }

    public function test_valid_polygon_change_and_object_list_change_are_material(): void
    {
        $editor = $this->editor();
        $this->actingAs($editor);
        [$zone, $zoneData] = $this->fixture('zones', $editor);
        $polygon = '{"type":"Polygon","coordinates":[[[1,1],[3,1],[2,2],[1,1]]]}';
        $this->putJson(route('admin.zones.update', $zone), array_replace($zoneData, ['area_geojson' => $polygon]))
            ->assertRedirect();
        $this->assertSame(json_decode($polygon, true), $zone->fresh()->area_geojson);
        $this->assertNull($zone->fresh()->verified_at);

        [$alert, $alertData] = $this->fixture('alerts', $editor);
        $alert->forceFill(['area_geojson' => (object) ['items' => (object) ['0' => 'synthetic']]])->save();
        $this->putJson(route('admin.alerts.update', $alert), array_replace($alertData, ['area_geojson' => '{"items":["synthetic"]}']))
            ->assertRedirect();
        $this->assertSame('{"items":["synthetic"]}', $alert->fresh()->getRawOriginal('area_geojson'));
        $this->assertNull($alert->fresh()->verified_at);
    }

    #[DataProvider('entities')]
    public function test_current_revision_still_requires_existing_valid_source_information(string $type): void
    {
        $editor = $this->editor();
        [$record] = $this->fixture($type, $editor, false);
        $this->actingAs($editor);
        $record->forceFill(['source_url' => 'legacy-invalid-source'])->save();
        $response = $this->patchJson(route("admin.{$type}.verify", $record), [
            'verified' => true, 'revision' => $this->formRevision($type, $record),
        ]);
        $response->assertUnprocessable()->assertJsonValidationErrors(in_array($type, ['zones', 'shelters'], true) ? 'verified' : 'source_url');
        $this->assertNull($record->fresh()->verified_at);
        $this->assertDatabaseCount('admin_audit_logs', 0);
    }

    public function test_shelter_actor_comes_from_current_authenticated_admin_and_fk_is_nullable(): void
    {
        $first = $this->editor();
        $second = $this->editor();
        [$shelter] = $this->fixture('shelters', $first, false);
        foreach ([[$first, $second], [$second, $first]] as [$actor, $spoofed]) {
            $this->actingAs($actor);
            $response = $this->patchJson(route('admin.shelters.verify', $shelter), [
                'verified' => true,
                'revision' => $this->formRevision('shelters', $shelter),
                'verified_by' => $spoofed->id,
                'verified_at' => '1999-01-01',
            ]);
            $response->assertRedirect();
            $this->assertSame($actor->id, $shelter->fresh()->verified_by);
            $this->assertSame(now()->format('Y-m-d H:i:s'), $shelter->fresh()->verified_at->format('Y-m-d H:i:s'));
            $this->assertDatabaseHas('admin_audit_logs', [
                'action' => 'shelter.verified', 'subject_id' => $shelter->id, 'actor_user_id' => $actor->id,
            ]);
            $this->record('shelter_actor_'.$actor->id, 'shelters', $shelter, $response);
            $this->travel(2)->seconds();
        }

        $second->delete();
        $this->assertNull($shelter->fresh()->verified_by);
        $this->assertNotNull($shelter->fresh()->verified_at);
    }

    private function formRevision(string $type, Model $record): string
    {
        $form = $this->get(route("admin.{$type}.edit", $record))->assertOk()->assertSee('name="_token"', false);
        $this->assertSame(1, preg_match('/name="revision" value="([a-f0-9]{64})"/', $form->getContent(), $matches));

        return $matches[1];
    }


    public static function entities(): array
    {
        return [['zones'], ['shelters'], ['alerts'], ['roads']];
    }

    private function editor(string $role = 'disaster-officer'): User
    {
        $user = User::factory()->create();
        $user->adminRoles()->attach(AdminRole::where('slug', $role)->value('id'));

        return $user;
    }

    private function fixture(string $type, User $editor, bool $verified = true): array
    {
        $url = 'https://example.test/synthetic';
        [$class, $fields] = match ($type) {
            'zones' => [HazardZone::class, [
                'name' => 'Zona sintetis', 'hazard_type' => 'Banjir', 'severity' => 'unknown',
                'area_geojson' => ['type' => 'Polygon', 'coordinates' => [[[1, 1], [2, 1], [2, 2], [1, 1]]]],
                'source' => 'Sumber sintetis', 'source_url' => $url,
            ]],
            'shelters' => [Shelter::class, [
                'name' => 'Gedung A', 'address' => 'Jalan A', 'latitude' => '1.1000000',
                'longitude' => '2.2000000', 'capacity' => 10, 'status' => 'open', 'source' => 'Sumber pertama', 'source_url' => 'https://example.test/a',
            ]],
            'alerts' => [AdminAlert::class, [
                'title' => 'Peringatan sintetis', 'hazard_type' => 'Banjir', 'risk_level' => 'waspada',
                'affected_area' => 'Area sintetis', 'description' => 'Deskripsi sintetis', 'area_geojson' => null,
                'source_name' => 'Sumber sintetis', 'source_url' => $url, 'is_simulation' => false,
                'starts_at' => '2026-01-01 12:00:23', 'expires_at' => null,
            ]],
            'roads' => [AffectedRoad::class, [
                'name' => 'Jalan sintetis', 'area_description' => 'Area sintetis', 'latitude' => '1.1000000',
                'longitude' => '2.2000000', 'route_geojson' => ['type' => 'LineString', 'coordinates' => [[1, 1], [2, 2]]],
                'impact_level' => 'low', 'source_name' => 'Sumber sintetis', 'source_url' => $url,
                'is_simulation' => false, 'observed_at' => '2026-01-01 12:00:23',
            ]],
        };
        $status = in_array($type, ['alerts', 'roads'], true) ? ['status' => 'active'] : [];
        $record = $class::create($fields + $status + [
            'verified_at' => $verified ? now()->subHour() : null,
            'verified_by' => $verified ? $editor->id : null,
        ]);
        foreach (['area_geojson', 'route_geojson'] as $json) {
            if (isset($fields[$json])) {
                $fields[$json] = json_encode($fields[$json]);
            }
        }

        return [$record, $fields];
    }

    private function changed(string $type, array $fields): array
    {
        return match ($type) {
            'zones' => array_replace($fields, ['source' => 'Sumber kedua', 'area_geojson' =>
                '{"type":"MultiPolygon","coordinates":[[[[1,1],[3,1],[2,2],[1,1]]]]}']),
            'shelters' => array_replace($fields, ['source' => 'Sumber kedua', 'longitude' => '2.2100000', 'capacity' => 12]),
            'alerts' => array_replace($fields, ['source_name' => 'Sumber kedua', 'risk_level' => 'siaga']),
            'roads' => array_replace($fields, ['source_name' => 'Sumber kedua', 'impact_level' => 'high']),
        };
    }

    private function publiclyVisible(string $type, Model $record): bool
    {
        if (in_array($type, ['zones', 'shelters'], true)) {
            $field = $type === 'zones' ? 'hazardZones' : 'shelters';

            $onMap = $this->get(route('maps'))->viewData($field)->contains('id', $record->id);
            if ($type === 'shelters') {
                $results = $this->getJson('/api/shelters?latitude=1.1&longitude=2.2')->assertOk()->json('data');
                $this->assertSame($onMap, in_array($record->id, array_column($results, 'id'), true));
            }

            return $onMap;
        }
        $route = $type === 'alerts' ? 'api.managed-alerts' : 'api.affected-roads';

        return in_array($record->id, array_column($this->getJson(route($route))->json('data'), 'id'), true);
    }

    private function record(string $fixture, string $type, Model $record, ?TestResponse $response = null): void
    {
        if ($path = getenv('IMP_REVISION_EVIDENCE')) {
            $current = $record->fresh();
            file_put_contents($path, json_encode([
                'fixture' => $fixture,
                'http' => $response?->getStatusCode(),
                'errors' => $response !== null && $response->headers->contains('Content-Type', 'application/json')
                    ? $response->json('errors') : null,
                'stored_updated_at' => $current->getRawOriginal('updated_at'),
                'verified_at' => $current->verified_at?->toIso8601String(),
                'verified_by' => $current->verified_by,
                'public_visible' => $this->publiclyVisible($type, $current),
                'audits' => AdminAuditLog::where('subject_type', class_basename($record))->get(['action', 'metadata']),
            ], JSON_THROW_ON_ERROR)."\n", FILE_APPEND | LOCK_EX);
        }
    }
}
