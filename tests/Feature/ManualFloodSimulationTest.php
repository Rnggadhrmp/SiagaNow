<?php

namespace Tests\Feature;

use App\Jobs\SendFloodAlert;
use App\Models\AdminRole;
use App\Models\AiCameraSource;
use App\Models\AiDetection;
use App\Models\AdminAuditLog;
use App\Models\FloodAlertEvent;
use App\Models\User;
use App\Services\FloodPushService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Queue;
use Tests\TestCase;

class ManualFloodSimulationTest extends TestCase
{
    use RefreshDatabase;

    private function disasterOfficer(): User
    {
        $user = User::factory()->create();
        $user->adminRoles()->attach(AdminRole::where('slug', 'disaster-officer')->value('id'));

        return $user->fresh();
    }

    public function test_simulation_is_permission_gated_validated_audited_and_queued_without_yolo_records(): void
    {
        Queue::fake([SendFloodAlert::class]);
        $ordinary = User::factory()->create();
        $this->actingAs($ordinary)->get('/admin/flood-simulations')->assertForbidden();
        $this->actingAs($ordinary)->post('/admin/flood-simulations', [])->assertForbidden();

        $contentAdmin = User::factory()->create();
        $contentAdmin->adminRoles()->attach(AdminRole::where('slug', 'content-admin')->value('id'));
        $this->actingAs($contentAdmin)->post('/admin/flood-simulations', [])->assertForbidden();
        $inactiveOfficer = User::factory()->create(['account_status' => 'inactive']);
        $inactiveOfficer->adminRoles()->attach(AdminRole::where('slug', 'disaster-officer')->value('id'));
        $this->actingAs($inactiveOfficer)->post('/admin/flood-simulations', [])->assertForbidden();
        $this->assertDatabaseCount('flood_alert_events', 0);
        $this->assertDatabaseCount('admin_audit_logs', 0);
        Queue::assertNothingPushed();

        $admin = $this->disasterOfficer();
        $this->actingAs($admin)->get('/admin/flood-simulations')->assertOk()->assertSee('Riwayat simulasi manual');
        $form = [
            'idempotency_key' => (string) \Illuminate\Support\Str::uuid(),
            'status' => 'warning', 'location' => 'Jembatan Uji', 'water_level_cm' => 42.5, 'message' => 'Pesan uji',
        ];
        $this->post('/admin/flood-simulations', $form)->assertRedirect('/admin/flood-simulations');
        $this->post('/admin/flood-simulations', $form)->assertRedirect('/admin/flood-simulations')->assertSessionHas('success');

        $event = FloodAlertEvent::where('source', 'admin_manual_simulation')->firstOrFail();
        $this->assertMatchesRegularExpression('/^[0-9a-f-]{36}$/', $event->id);
        $this->assertSame('warning', $event->status);
        $this->assertSame('Jembatan Uji', $event->location);
        $this->assertSame(42.5, $event->water_level_cm);
        $this->assertNull($event->camera_source_id);
        $this->assertNull($event->detection_id);
        $this->assertSame('pending', $event->delivery_status);
        $this->assertSame(0, AiDetection::count());
        $this->assertSame(0, AiCameraSource::count());
        $audit = AdminAuditLog::where('action', 'flood.manual_simulation_sent')->firstOrFail();
        $this->assertNull($audit->subject_id);
        $this->assertSame($event->id, $audit->metadata['subject_uuid']);
        $this->assertSame(1, FloodAlertEvent::where('idempotency_key', $form['idempotency_key'])->count());
        $this->assertSame(1, AdminAuditLog::where('action', 'flood.manual_simulation_sent')->count());
        Queue::assertPushed(SendFloodAlert::class, fn ($job) => $job->eventId === $event->id);
        $this->get('/admin/flood-simulations')->assertSee('Jembatan Uji')->assertSee('warning');
        $this->get('/')->assertOk()->assertDontSee('[SIMULASI] Feed peringatan banjir');
        $this->get('/notifications')->assertOk()->assertSee('Jembatan Uji');
        $this->getJson('/api/flood-detections')->assertJsonPath('status', 'unknown');
    }

    public function test_invalid_inputs_are_rejected(): void
    {
        $this->actingAs($this->disasterOfficer())->from('/admin/flood-simulations')
            ->post('/admin/flood-simulations', ['idempotency_key' => 'bad', 'status' => 'unknown', 'location' => '', 'water_level_cm' => -1])
            ->assertSessionHasErrors(['idempotency_key', 'status', 'location', 'water_level_cm']);
        $this->assertDatabaseCount('flood_alert_events', 0);
    }

    public function test_manual_payload_is_labeled_and_stays_on_demo_topic(): void
    {
        Http::fake(['https://fcm.googleapis.com/*' => Http::response(['name' => 'projects/test/messages/123'], 200)]);
        config(['flood.fcm_topic' => 'siaganow-demo-all-users']);
        $event = FloodAlertEvent::create([
            'id' => (string) \Illuminate\Support\Str::uuid(), 'camera_source_id' => null, 'detection_id' => null,
            'previous_status' => 'manual', 'status' => 'normal', 'location' => 'Kanal Demo', 'water_level_cm' => 12,
            'observed_at' => now(), 'source' => 'admin_manual_simulation', 'message' => 'Jangan panik', 'delivery_status' => 'pending',
        ]);

        app(FloodPushService::class)->send($event, ['project' => 'test', 'token' => 'fake-token']);
        Http::assertSent(fn ($request) => ($request['message']['topic'] ?? null) === 'siaganow-demo-all-users'
            && str_contains($request['message']['notification']['title'], 'Skenario SiagaNow')
            && ! str_contains($request['message']['notification']['body'], '[SIMULASI]')
            && ($request['message']['data']['status'] ?? null) === 'normal'
            && ($request['message']['data']['source'] ?? null) === 'SIMULASI · Admin manual');

        config(['flood.fcm_topic' => 'production-all-users']);
        try {
            app(FloodPushService::class)->send($event, ['project' => 'test', 'token' => 'fake-token']);
            $this->fail('Production topic must be rejected.');
        } catch (\RuntimeException $exception) {
            $this->assertSame('FCM_SIMULATION_TOPIC_INVALID', $exception->getMessage());
        }
    }

    public function test_send_job_claims_a_manual_event_only_once(): void
    {
        Queue::fake([SendFloodAlert::class]);
        $event = FloodAlertEvent::create([
            'id' => (string) \Illuminate\Support\Str::uuid(), 'camera_source_id' => null, 'detection_id' => null,
            'previous_status' => 'manual', 'status' => 'danger', 'location' => 'Lokasi uji', 'water_level_cm' => 90,
            'observed_at' => now(), 'source' => 'admin_manual_simulation', 'delivery_status' => 'pending',
        ]);
        $push = $this->mock(FloodPushService::class);
        $push->shouldReceive('configured')->once()->andReturn(true);
        $push->shouldReceive('authorization')->once()->andReturn(['project' => 'test', 'token' => 'fake']);
        $push->shouldReceive('send')->once()->andReturn('projects/test/messages/1');

        (new SendFloodAlert($event->id))->handle($push);
        (new SendFloodAlert($event->id))->handle($push);
        $this->assertSame('accepted_by_fcm', $event->fresh()->delivery_status);
    }
}
