<?php

namespace Tests\Feature;

use App\Jobs\SendFloodAlert;
use App\Models\AdminRole;
use App\Models\AiCameraSource;
use App\Models\FloodAlertEvent;
use App\Models\User;
use App\Services\FloodPushService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Str;
use Tests\TestCase;

class WebcamFloodTest extends TestCase
{
    use RefreshDatabase;

    private function operator(): User
    {
        $user = User::factory()->create();
        $user->adminRoles()->attach(AdminRole::where('slug', 'disaster-officer')->value('id'));

        return $user;
    }

    private function camera(): AiCameraSource
    {
        $this->freezeTime();
        $camera = AiCameraSource::create(['name' => 'Laptop Webcam Simulation', 'location' => 'Lab simulasi', 'is_enabled' => true]);
        $camera->monitoring_state = [
            'session_id' => (string) Str::uuid(),
            'session_owner_id' => $this->operator()->id,
            'session_expires_at' => now()->addMinutes(2)->toIso8601String(),
        ];
        $camera->save();
        config(['services.flood_ai.ingest_token' => str_repeat('x', 32), 'services.flood_ai.webcam_signing_key' => str_repeat('s', 32), 'flood.camera_id' => $camera->id,
            'flood.warning_cm' => 10, 'flood.danger_cm' => 20, 'flood.consecutive_frames' => 3,
            'flood.calibration.id' => 'test-v1', 'flood.calibration.min_cm' => 0, 'flood.calibration.max_cm' => 30,
            'flood.calibration.bottom_y' => 400, 'flood.calibration.top_y' => 100, 'flood.calibration.gauge_x' => 320]);

        return $camera;
    }

    private function frame(AiCameraSource $camera, ?float $level, array $override = [])
    {
        $this->travel(1)->seconds();

        return $this->withToken(str_repeat('x', 32))->postJson('/api/ai/detections', array_replace([
            'camera_source_id' => $camera->id, 'session_id' => $camera->monitoring_state['session_id'],
            'external_reference' => (string) Str::uuid(), 'risk_status' => 'normal', 'confidence' => 0.9,
            'observed_at' => now()->toIso8601String(), 'water_level_cm' => $level, 'is_simulation' => true,
            'model_name' => 'fixture', 'model_version' => 'test-only', 'detection_metadata' => ['calibration_id' => 'test-v1'],
        ], $override));
    }

    public function test_webcam_access_requires_monitoring_permission(): void
    {
        $this->get('/admin/ai/webcam-simulation')->assertRedirect();
        $user = User::factory()->create();
        $this->actingAs($user)->get('/admin/ai/webcam-simulation')->assertForbidden();
        $user->adminRoles()->attach(AdminRole::where('slug', 'content-admin')->value('id'));
        $this->actingAs($user->fresh())->get('/admin/ai/webcam-simulation')->assertForbidden();
        $this->postJson('/admin/ai/webcam-simulation/session')->assertForbidden();
        $user->adminRoles()->sync([AdminRole::where('slug', 'disaster-officer')->value('id')]);
        $this->actingAs($user->fresh())->get('/admin/ai/webcam-simulation')->assertOk()->assertSee('SIMULATION MODE')->assertDontSee('Kirim Peringatan');
    }

    public function test_short_ingest_token_is_reported_as_not_configured(): void
    {
        $camera = $this->camera();
        config(['services.flood_ai.ingest_token' => 'too-short']);

        $this->actingAs($this->operator())->getJson('/api/flood-detections')
            ->assertOk()
            ->assertJsonPath('service_status', 'not_configured')
            ->assertJsonPath('status', 'unknown');
        $this->frame($camera, 20)->assertServiceUnavailable();
    }

    public function test_consecutive_measurements_escalate_once_and_ignore_claimed_status(): void
    {
        Queue::fake([SendFloodAlert::class]);
        $camera = $this->camera();
        $this->frame($camera, 5)->assertCreated()->assertJsonPath('risk_status', 'unknown');
        $this->frame($camera, 5)->assertCreated()->assertJsonPath('risk_status', 'unknown');
        $this->frame($camera, 5)->assertCreated()->assertJsonPath('risk_status', 'normal');
        for ($i = 0; $i < 3; $i++) {
            $this->frame($camera, 10)->assertCreated();
        }
        $this->actingAs($this->operator())->getJson('/api/flood-detections')->assertJsonPath('status', 'warning')->assertJsonPath('latest_observation.water_level_cm', 10);
        $this->frame($camera, 10, ['external_reference' => 'duplicate-frame'])->assertCreated();
        $this->frame($camera, 10, ['external_reference' => 'duplicate-frame'])->assertOk()->assertJsonPath('idempotent', true);
        for ($i = 0; $i < 3; $i++) {
            $this->frame($camera, 20)->assertCreated();
        }
        $this->actingAs($this->operator())->getJson('/api/flood-detections')->assertJsonPath('status', 'danger');
        Queue::assertPushed(SendFloodAlert::class, 2);
        $this->assertDatabaseHas('admin_audit_logs', ['action' => 'ai.simulation_configuration']);
        $this->assertDatabaseHas('admin_audit_logs', ['action' => 'ai.simulation_transition']);
        $this->assertSame(2, FloodAlertEvent::where('delivery_status', 'pending')->count());
    }

    public function test_normal_can_escalate_directly_to_danger_once(): void
    {
        Queue::fake([SendFloodAlert::class]);
        $camera = $this->camera();
        config(['flood.consecutive_frames' => 1]);

        $this->frame($camera, 5)->assertJsonPath('risk_status', 'normal');
        $this->frame($camera, 20)->assertJsonPath('risk_status', 'danger');
        $this->frame($camera, 20)->assertJsonPath('risk_status', 'danger');

        $this->assertDatabaseCount('flood_alert_events', 2);
        $this->assertDatabaseHas('flood_alert_events', [
            'previous_status' => 'normal', 'status' => 'danger', 'delivery_status' => 'pending',
        ]);
        Queue::assertPushed(SendFloodAlert::class, 1);
    }

    public function test_water_drop_requires_stable_frames_before_recovery(): void
    {
        Queue::fake([SendFloodAlert::class]);
        $camera = $this->camera();
        for ($i = 0; $i < 3; $i++) {
            $this->frame($camera, 20);
        }

        $this->frame($camera, 5)->assertJsonPath('risk_status', 'danger');
        $this->frame($camera, 5)->assertJsonPath('risk_status', 'danger');
        $this->frame($camera, 5)->assertJsonPath('risk_status', 'normal');

        Queue::assertPushed(SendFloodAlert::class, 1);
        $this->assertDatabaseHas('flood_alert_events', [
            'previous_status' => 'danger', 'status' => 'normal', 'delivery_status' => 'not_required',
        ]);
    }

    public function test_hysteresis_recovery_and_cooldown_do_not_repeat_warning(): void
    {
        Queue::fake([SendFloodAlert::class]);
        $camera = $this->camera();
        for ($i = 0; $i < 3; $i++) {
            $this->frame($camera, 10);
        }
        for ($i = 0; $i < 3; $i++) {
            $this->frame($camera, 9.5)->assertJsonPath('risk_status', 'warning');
        }
        $this->frame($camera, 8)->assertJsonPath('risk_status', 'warning');
        $this->frame($camera, 8)->assertJsonPath('risk_status', 'warning');
        $this->frame($camera, 8)->assertJsonPath('risk_status', 'normal');
        for ($i = 0; $i < 3; $i++) {
            $this->frame($camera, 10);
        }
        Queue::assertPushed(SendFloodAlert::class, 1);
        $this->assertDatabaseHas('flood_alert_events', ['status' => 'warning', 'delivery_status' => 'cooldown']);
    }

    public function test_invalid_low_confidence_and_stale_measurements_are_unknown(): void
    {
        Queue::fake([SendFloodAlert::class]);
        $camera = $this->camera();
        config(['flood.consecutive_frames' => 1]);
        $this->frame($camera, 5)->assertJsonPath('risk_status', 'normal');
        $this->travel(11)->seconds();
        $this->actingAs($this->operator())->getJson('/api/flood-detections')->assertJsonPath('status', 'unknown')->assertJsonPath('latest_observation.water_level_cm', null);
        $this->frame($camera, 25, ['confidence' => 0.2])->assertJsonPath('risk_status', 'unknown');
        $this->frame($camera, 31)->assertJsonPath('risk_status', 'unknown');
        $this->frame($camera, null)->assertJsonPath('risk_status', 'unknown');
        $this->frame($camera, 25, ['observed_at' => now()->subMinute()->toIso8601String()])->assertJsonPath('risk_status', 'unknown');
        $this->frame($camera, 25, ['detection_metadata' => ['calibration_id' => 'wrong']])->assertJsonPath('risk_status', 'unknown');
        Queue::assertNothingPushed();
    }

    public function test_session_stop_revokes_ingest_and_publishes_unknown(): void
    {
        $camera = $this->camera();
        $user = User::factory()->create();
        $user->adminRoles()->attach(AdminRole::where('slug', 'super-admin')->value('id'));
        $this->actingAs($user);
        $grant = $this->postJson('/admin/ai/webcam-simulation/session')->assertOk()->json();
        $this->assertStringNotContainsString(str_repeat('x', 32), $grant['token']);
        $this->assertStringNotContainsString(str_repeat('s', 32), $grant['token']);
        [$claims, $signature] = explode('.', $grant['token']);
        $this->assertSame(hash_hmac('sha256', $claims, str_repeat('s', 32)), $signature);
        $this->assertSame(2, count(explode('.', $grant['token'])));
        $this->postJson('/admin/ai/webcam-simulation/stop', ['session_id' => $grant['session_id']])->assertOk();
        $this->actingAs($this->operator())->getJson('/api/flood-detections')->assertJsonPath('status', 'unknown');
        $this->frame($camera, 20, ['session_id' => $grant['session_id']])->assertUnprocessable();
        $this->assertDatabaseHas('admin_audit_logs', ['action' => 'ai.webcam_stopped']);
    }

    public function test_expired_session_cannot_be_replayed(): void
    {
        $camera = $this->camera();
        $state = $camera->monitoring_state;
        $state['session_expires_at'] = now()->subSecond()->toIso8601String();
        $camera->monitoring_state = $state;
        $camera->save();

        $this->frame($camera->fresh(), 20)->assertUnprocessable()
            ->assertSeeText('Invalid or expired webcam session');
        $state['session_expires_at'] = 'not-a-timestamp';
        $camera->monitoring_state = $state;
        $camera->save();
        $this->frame($camera->fresh(), 20)->assertUnprocessable()
            ->assertSeeText('Invalid or expired webcam session');
        $this->assertDatabaseCount('ai_detections', 0);
        $this->assertDatabaseCount('flood_alert_events', 0);
    }

    public function test_owner_revocation_rejects_delayed_ingest_and_renewal(): void
    {
        Queue::fake([SendFloodAlert::class]);
        $camera = $this->camera();
        $operator = $this->operator();
        $this->actingAs($operator);
        $session = $this->postJson('/admin/ai/webcam-simulation/session')->assertOk()->json('session_id');
        $this->postJson('/admin/ai/webcam-simulation/session', ['session_id' => $session])->assertOk();
        $this->assertSame($operator->id, $camera->fresh()->monitoring_state['session_owner_id']);

        $operator->adminRoles()->detach();
        $this->actingAs($operator->fresh());
        $this->postJson('/admin/ai/webcam-simulation/session', ['session_id' => $session])->assertForbidden();
        $this->frame($camera, 20, ['session_id' => $session])->assertUnprocessable();

        $this->assertDatabaseCount('ai_detections', 1); // The existing start observation only.
        $this->assertDatabaseCount('flood_alert_events', 0);
        Queue::assertNothingPushed();
    }

    public function test_replacement_rejects_obsolete_uploads_and_ignores_repeated_stop(): void
    {
        Queue::fake([SendFloodAlert::class]);
        $camera = $this->camera();
        $this->actingAs($this->operator());
        $first = $this->postJson('/admin/ai/webcam-simulation/session')->assertOk()->json('session_id');
        $replacementOwner = $this->operator();
        $this->actingAs($replacementOwner);
        $this->postJson('/admin/ai/webcam-simulation/session', ['session_id' => $first])->assertForbidden();
        $second = $this->postJson('/admin/ai/webcam-simulation/session')->assertOk()->json('session_id');
        $this->assertNotSame($first, $second);

        $this->postJson('/admin/ai/webcam-simulation/stop', ['session_id' => $first])->assertOk();
        $this->frame($camera, 20, ['session_id' => $first])->assertUnprocessable();
        $this->frame($camera, 5, ['session_id' => $second])->assertCreated();

        for ($attempt = 0; $attempt < 2; $attempt++) {
            $this->postJson('/admin/ai/webcam-simulation/stop', ['session_id' => $second])->assertOk();
        }
        $this->frame($camera, 20, ['session_id' => $second])->assertUnprocessable();
        $this->assertDatabaseCount('ai_detections', 4); // Two starts, one valid frame and one stop.
        $this->assertDatabaseCount('flood_alert_events', 0);
        Queue::assertNothingPushed();
    }

    public function test_inactive_owner_and_legacy_ownerless_grant_cannot_ingest(): void
    {
        $camera = $this->camera();
        User::findOrFail($camera->monitoring_state['session_owner_id'])->update(['account_status' => 'inactive']);
        $this->frame($camera, 5)->assertUnprocessable();

        $state = $camera->monitoring_state;
        unset($state['session_owner_id']);
        $camera->update(['monitoring_state' => $state]);
        $this->frame($camera, 5)->assertUnprocessable();
        $this->assertDatabaseCount('ai_detections', 0);
    }

    public function test_external_reference_is_immutable_and_cannot_cross_cameras(): void
    {
        $camera = $this->camera();
        config(['flood.consecutive_frames' => 1]);
        $this->frame($camera, 5, ['external_reference' => 'immutable-reference'])
            ->assertCreated()->assertJsonPath('risk_status', 'normal');
        $this->frame($camera, 20, ['external_reference' => 'immutable-reference'])
            ->assertOk()->assertJsonPath('idempotent', true)->assertJsonPath('risk_status', 'normal');

        $other = AiCameraSource::create(['name' => 'Other', 'location' => 'Other lab', 'is_enabled' => true]);
        $other->monitoring_state = [
            'session_id' => (string) Str::uuid(),
            'session_owner_id' => $this->operator()->id,
            'session_expires_at' => now()->addMinutes(2)->toIso8601String(),
        ];
        $other->save();
        config(['flood.camera_id' => $other->id]);
        $this->frame($other, 5, ['external_reference' => 'immutable-reference'])->assertConflict();

        $this->assertDatabaseCount('ai_detections', 1);
        $this->assertDatabaseCount('flood_alert_events', 1);
    }

    public function test_fcm_missing_credentials_and_accepted_messages_are_truthful_and_idempotent(): void
    {
        Queue::fake([SendFloodAlert::class]);
        $camera = $this->camera();
        config(['flood.consecutive_frames' => 1, 'flood.fcm_credentials' => null]);
        $this->frame($camera, 10);
        $event = FloodAlertEvent::where('status', 'warning')->firstOrFail();
        (new SendFloodAlert($event->id))->handle(new FloodPushService);
        $this->assertSame('not_required', $event->fresh()->delivery_status);
        $this->frame($camera, 20);
        $danger = FloodAlertEvent::where('status', 'danger')->firstOrFail();
        $danger->update(['source' => FloodAlertEvent::RESIDENT_SOURCE]);
        $push = $this->mock(FloodPushService::class);
        $push->shouldReceive('configured')->once()->andReturn(true);
        $push->shouldReceive('authorization')->once()->andReturn(['token' => 'test', 'project' => 'test']);
        $push->shouldReceive('send')->once()->andReturn('projects/test/messages/test-id');
        $job = new SendFloodAlert($danger->id);
        $job->handle($push);
        $job->handle($push);
        $this->assertSame('accepted_by_fcm', $danger->fresh()->delivery_status);
        Queue::assertPushed(SendFloodAlert::class, 2);
    }

    public function test_delayed_frame_does_not_regress_latest_state(): void
    {
        Queue::fake([SendFloodAlert::class]);
        $camera = $this->camera();
        config(['flood.consecutive_frames' => 1]);
        $this->frame($camera, 20);
        $this->frame($camera, 0, ['observed_at' => now()->subSeconds(2)->toIso8601String()])->assertJsonPath('risk_status', 'unknown');
        $this->actingAs($this->operator())->getJson('/api/flood-detections')->assertJsonPath('status', 'danger');
        Queue::assertPushed(SendFloodAlert::class, 1);
    }

    public function test_database_queue_worker_keeps_webcam_events_internal(): void
    {
        $camera = $this->camera();
        config(['flood.consecutive_frames' => 1, 'flood.fcm_credentials' => null]);
        $this->frame($camera, 10)->assertCreated();
        $this->assertDatabaseHas('jobs', ['queue' => 'flood-alerts']);
        $this->artisan('queue:work', ['connection' => 'database', '--queue' => 'flood-alerts', '--once' => true])->assertSuccessful();
        $this->assertDatabaseHas('flood_alert_events', ['status' => 'warning', 'delivery_status' => 'not_required']);
    }

    public function test_fcm_payload_is_simulation_and_provider_acceptance_is_not_delivery_count(): void
    {
        Queue::fake([SendFloodAlert::class]);
        $camera = $this->camera();
        config(['flood.consecutive_frames' => 1]);
        $this->frame($camera, 20);
        $event = FloodAlertEvent::where('status', 'danger')->firstOrFail();
        $event->source = FloodAlertEvent::RESIDENT_SOURCE;
        Http::preventStrayRequests();
        Http::fake(['https://fcm.googleapis.com/v1/projects/test/messages:send' => Http::response(['name' => 'projects/test/messages/id'])]);
        $result = (new FloodPushService)->send($event, ['project' => 'test', 'token' => 'fake-token']);
        $this->assertSame('projects/test/messages/id', $result);
        Http::assertSent(fn ($request) => $request['message']['topic'] === 'siaganow-demo-all-users'
            && $request['message']['data']['event_id'] === $event->id
            && $request['message']['data']['is_simulation'] === 'true'
            && $request['message']['android']['notification']['tag'] === $event->id);
        Queue::assertPushed(SendFloodAlert::class, 1);
    }

    public function test_fcm_refuses_non_simulation_topic_and_invalid_credentials(): void
    {
        $push = new FloodPushService;
        config(['flood.fcm_topic' => 'production-all-users']);
        $this->assertFalse($push->simulationTopicConfigured());
        $this->assertFalse($push->configured());

        $invalidCredentials = tempnam(sys_get_temp_dir(), 'fcm-invalid-');
        file_put_contents($invalidCredentials, '{}');
        config(['flood.fcm_topic' => 'siaganow-demo-physical-test', 'flood.fcm_credentials' => $invalidCredentials]);
        $this->assertTrue($push->simulationTopicConfigured());
        $this->assertFalse($push->configured());
        unlink($invalidCredentials);

        $event = new FloodAlertEvent;
        config(['flood.fcm_topic' => 'production-all-users']);
        Http::preventStrayRequests();
        $this->expectException(\RuntimeException::class);
        $this->expectExceptionMessage('FCM_SIMULATION_TOPIC_INVALID');
        $push->send($event, ['project' => 'test', 'token' => 'fake-token']);
    }

    public function test_uncertain_fcm_send_is_not_retried(): void
    {
        Queue::fake([SendFloodAlert::class]);
        $camera = $this->camera();
        config(['flood.consecutive_frames' => 1]);
        $this->frame($camera, 20);
        $event = FloodAlertEvent::firstOrFail();
        $event->update(['source' => FloodAlertEvent::RESIDENT_SOURCE]);
        $push = $this->mock(FloodPushService::class);
        $push->shouldReceive('configured')->once()->andReturn(true);
        $push->shouldReceive('authorization')->once()->andReturn([]);
        $push->shouldReceive('send')->once()->andThrow(new \RuntimeException('network timeout'));
        $job = new SendFloodAlert($event->id);
        $job->handle($push);
        $job->handle($push);
        $this->assertSame('delivery_unknown', $event->fresh()->delivery_status);
        Queue::assertPushed(SendFloodAlert::class, 1);
    }
}
