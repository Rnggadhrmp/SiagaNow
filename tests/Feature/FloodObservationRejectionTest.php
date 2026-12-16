<?php

namespace Tests\Feature;

use App\Models\AdminAuditLog;
use App\Models\AdminRole;
use App\Models\AiCameraSource;
use App\Models\AiDetection;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class FloodObservationRejectionTest extends TestCase
{
    use RefreshDatabase;

    public function test_review_excludes_rejected_observations_and_preserves_history(): void
    {
        $this->freezeTime();
        config(['services.flood_ai.ingest_token' => str_repeat('test', 8), 'flood.fresh_seconds' => 120]);
        $camera = AiCameraSource::create(['name' => 'Fixture', 'location' => 'Synthetic location', 'is_enabled' => true]);
        $older = $this->observation($camera, 'normal', 90);
        $latest = $this->observation($camera, 'danger', 30, simulation: true);
        $admin = User::factory()->create();
        $admin->adminRoles()->attach(AdminRole::where('slug', 'super-admin')->sole()->id);
        $url = route('admin.ai.detections.verify', $latest);

        $this->actingAs($admin)->patch($url, ['verification_status' => 'rejected'])->assertRedirect();
        $this->patch($url, ['verification_status' => 'rejected'])->assertRedirect();
        $this->assertSame(1, AdminAuditLog::where('action', 'ai.detection_reviewed')->count());
        $this->getJson('/api/flood-detections')->assertOk()->assertJsonPath('status', 'normal')
            ->assertJsonPath('latest_observation.id', $older->id)->assertJsonPath('is_simulation', false)
            ->assertJsonPath('observations.0.id', $latest->id)->assertJsonPath('observations.0.observed_status', 'danger')
            ->assertJsonPath('observations.0.status', 'unknown')->assertJsonPath('observations.0.is_simulation', true)
            ->assertJsonPath('observations.0.verification_status', 'rejected');

        $this->travel(6)->minutes();
        $this->getJson('/api/flood-detections')->assertJsonPath('status', 'unknown')->assertJsonPath('service_status', 'stale');
        $this->patch(route('admin.ai.detections.verify', $older), ['verification_status' => 'rejected'])->assertRedirect();
        $this->getJson('/api/flood-detections')->assertJsonPath('status', 'unknown')->assertJsonPath('latest_observation', null);

        $fresh = $this->observation($camera, 'warning', 5);
        $this->getJson('/api/flood-detections')->assertJsonPath('latest_observation.id', $fresh->id)->assertJsonPath('status', 'warning');
        $this->patch($url, ['verification_status' => 'verified'])->assertRedirect();
        $this->assertSame('verified', $latest->fresh()->verification_status);
        $this->assertSame('danger', $latest->fresh()->risk_status);
    }

    public function test_rejection_rolls_back_if_audit_cannot_persist(): void
    {
        config(['services.flood_ai.ingest_token' => str_repeat('test', 8)]);
        $camera = AiCameraSource::create(['name' => 'Fixture', 'location' => 'Synthetic location', 'is_enabled' => true]);
        $latest = $this->observation($camera, 'danger', 5);
        $admin = User::factory()->create();
        $admin->adminRoles()->attach(AdminRole::where('slug', 'super-admin')->sole()->id);
        AdminAuditLog::creating(fn (AdminAuditLog $entry) => $entry->action === 'ai.detection_reviewed' ? false : null);

        $this->actingAs($admin)->patch(route('admin.ai.detections.verify', $latest), ['verification_status' => 'rejected'])
            ->assertInternalServerError();
        $this->assertDatabaseHas('ai_detections', ['id' => $latest->id, 'verification_status' => 'pending', 'verified_by' => null]);
        $this->getJson('/api/flood-detections')->assertJsonPath('status', 'danger');
    }

    public function test_effective_observation_can_fall_outside_the_first_history_page(): void
    {
        $this->freezeTime();
        config(['services.flood_ai.ingest_token' => str_repeat('test', 8), 'flood.fresh_seconds' => 120]);
        $camera = AiCameraSource::create(['name' => 'Fixture', 'location' => 'Synthetic location', 'is_enabled' => true]);
        $actual = $this->observation($camera, 'warning', 200);
        $this->observation($camera, 'normal', 160, simulation: true);
        foreach (range(1, 30) as $seconds) {
            $this->observation($camera, 'danger', $seconds)->update(['verification_status' => 'rejected']);
        }

        $admin = User::factory()->create();
        $admin->adminRoles()->attach(AdminRole::where('slug', 'super-admin')->sole()->id);
        $this->actingAs($admin);
        $this->getJson('/api/flood-detections')->assertOk()->assertJsonCount(30, 'observations')
            ->assertJsonPath('latest_observation.id', $actual->id)->assertJsonPath('status', 'warning');
    }

    private function observation(AiCameraSource $camera, string $status, int $secondsAgo, bool $simulation = false): AiDetection
    {
        return AiDetection::create([
            'camera_source_id' => $camera->id, 'risk_status' => $status, 'observed_at' => now()->subSeconds($secondsAgo),
            'verification_status' => 'pending', 'is_simulation' => $simulation,
        ]);
    }
}
