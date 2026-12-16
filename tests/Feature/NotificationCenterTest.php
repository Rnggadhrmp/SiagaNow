<?php

namespace Tests\Feature;

use App\Models\AiCameraSource;
use App\Models\AiDetection;
use App\Models\FloodAlertEvent;
use App\Models\User;
use App\Services\FloodNotificationCenter;
use App\Services\FloodPushService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use Laravel\Sanctum\Sanctum;
use PHPUnit\Framework\Attributes\DataProvider;
use RuntimeException;
use Tests\TestCase;

class NotificationCenterTest extends TestCase
{
    use RefreshDatabase;

    private function event(string $source, string $status, string $location): FloodAlertEvent
    {
        return FloodAlertEvent::create([
            'id' => (string) Str::uuid(), 'camera_source_id' => null, 'detection_id' => null,
            'previous_status' => 'unknown', 'status' => $status, 'location' => $location,
            'water_level_cm' => 52, 'observed_at' => now(), 'source' => $source,
            'message' => $source === 'admin_manual_simulation' ? 'Pesan uji' : null,
            'delivery_status' => 'not_required',
        ]);
    }

    #[DataProvider('experimentalSources')]
    public function test_web_rest_and_push_agree_on_simulation_provenance(string $source, string $label, string $pushLabel): void
    {
        $event = $this->event($source, 'warning', 'Koto Tangah');
        $user = User::factory()->create();

        $list = $this->actingAs($user)->get('/notifications');
        $detail = $this->get('/notifications/'.$event->id);
        $this->assertDatabaseCount('flood_alert_event_reads', 0);
        $this->post(route('notifications.read', $event->id))->assertStatus(303);

        Sanctum::actingAs($user, ['mobile']);
        $this->getJson('/api/flood-notifications')->assertOk()
            ->assertJsonPath('data.0.event_id', $event->id)
            ->assertJsonPath('data.0.source', $source)
            ->assertJsonPath('data.0.source_label', $label)
            ->assertJsonPath('data.0.is_simulation', true)
            ->assertJsonPath('data.0.title', 'Pemantauan banjir · Koto Tangah')
            ->assertJsonPath('data.0.body', fn (string $body) => str_contains($body, '52') && ! str_contains($body, 'Pesan uji'))
            ->assertJsonPath('data.0.delivery_status', 'not_required')
            ->assertJsonPath('data.0.is_read', true);

        $list->assertOk()->assertSee('WASPADA')->assertSee('Skenario SiagaNow · Admin')
            ->assertDontSee('[SIMULASI]')->assertDontSee('Pesan uji');
        $detail->assertOk()->assertSee('Skenario SiagaNow · Admin')
            ->assertDontSee('[SIMULASI]')->assertSee($event->id);

        config(['flood.fcm_topic' => 'siaganow-demo-provenance']);
        Http::preventStrayRequests()->fake([
            'https://fcm.googleapis.com/v1/projects/test/messages:send' => Http::response(['name' => 'projects/test/messages/provenance']),
        ]);

        app(FloodPushService::class)->send($event, ['project' => 'test', 'token' => 'synthetic']);
        Http::assertSentCount(1);
        Http::assertSent(function (Request $request) use ($event, $pushLabel) {
            $message = $request['message'];

            return $message['topic'] === 'siaganow-demo-provenance'
                && $message['notification']['title'] === 'Skenario SiagaNow · WASPADA'
                && str_contains($message['notification']['body'], 'Koto Tangah') && ! str_contains($message['notification']['body'], 'Pesan uji')
                && $message['data']['event_id'] === $event->id
                && $message['data']['type'] === 'flood_simulation'
                && $message['data']['source'] === $pushLabel
                && $message['data']['is_simulation'] === 'true'
                && array_filter($message['data'], is_string(...)) === $message['data'];
        });
    }

    public static function experimentalSources(): array
    {
        return [
            'manual' => ['admin_manual_simulation', 'SIMULASI', 'SIMULASI · Admin manual'],
        ];
    }

    public function test_webcam_events_stay_internal_even_with_simulation_provenance(): void
    {
        $unlinked = $this->event('ai_webcam', 'warning', 'Lokasi legacy tanpa deteksi');
        $unconfirmed = $this->event('ai_webcam', 'danger', 'Lokasi legacy tanpa bukti');
        $this->linkDetection($unconfirmed, false);
        $user = User::factory()->create();

        $yolo = $this->event('yolo_webcam', 'warning', 'Sungai YOLO');
        $this->linkDetection($yolo, true);
        $this->actingAs($user)->get('/notifications')->assertOk()
            ->assertDontSee($unlinked->location)->assertDontSee($unconfirmed->location)->assertDontSee($yolo->location);
        $this->get('/notifications/'.$unlinked->id)->assertNotFound();
        Sanctum::actingAs($user, ['mobile']);
        $this->getJson('/api/flood-notifications')->assertOk()->assertJsonCount(0, 'data')->assertJsonPath('unread_count', 0);
        $this->postJson('/api/flood-notifications/'.$yolo->id.'/read')->assertNotFound();
        $this->assertPushRejected($yolo);

        $this->assertPushRejected($unlinked);
        $this->assertPushRejected($unconfirmed);
    }

    public function test_unsupported_events_stay_excluded_from_notification_channels(): void
    {
        $event = $this->event('unsupported_legacy', 'warning', 'Lokasi tidak didukung');
        $user = User::factory()->create();

        $this->actingAs($user)->get('/notifications')->assertOk()->assertDontSee($event->location);
        $this->get('/notifications/'.$event->id)->assertNotFound();

        Sanctum::actingAs($user, ['mobile']);
        $this->getJson('/api/flood-notifications')->assertOk()
            ->assertJsonCount(0, 'data')->assertJsonPath('unread_count', 0);
        $this->postJson('/api/flood-notifications/'.$event->id.'/read')->assertNotFound();
        $this->assertSame(0, $event->reads()->count());
        $data = app(FloodNotificationCenter::class)->serialize($event);
        $this->assertSame('unsupported_legacy', $data['source']);
        $this->assertSame('UNKNOWN', $data['source_label']);
        $this->assertFalse($data['is_simulation']);
        $this->assertPushRejected($event);
    }

    public function test_legacy_scenario_copy_is_cleaned_without_changing_history(): void
    {
        $event = $this->event('admin_manual_simulation', 'danger', 'Test Ajjah');
        $event->update(['message' => '[SIMULASI] [SIMULASI] Bukan peringatan resmi. Air naik.']);
        $this->actingAs(User::factory()->create())->get('/notifications/'.$event->id)
            ->assertOk()->assertSee('SIAGA')->assertSee('Air naik.')->assertSee('Skenario SiagaNow')
            ->assertDontSee($event->location)->assertDontSee('[SIMULASI]')->assertDontSee('Bukan peringatan resmi.');
        $this->assertSame($event->message, $event->fresh()->message);
        $event->message = 'Peringatan BMKG';
        $this->assertNull(app(FloodNotificationCenter::class)->serialize($event)['message']);
    }

    private function linkDetection(FloodAlertEvent $event, bool $isSimulation): void
    {
        $camera = AiCameraSource::create(['name' => 'Webcam sintetis', 'location' => $event->location]);
        $detection = AiDetection::create([
            'camera_source_id' => $camera->id, 'risk_status' => $event->status,
            'observed_at' => $event->observed_at, 'is_simulation' => $isSimulation,
        ]);
        $event->update(['camera_source_id' => $camera->id, 'detection_id' => $detection->id]);
    }

    private function assertPushRejected(FloodAlertEvent $event): void
    {
        config(['flood.fcm_topic' => 'siaganow-demo-provenance']);
        Http::preventStrayRequests()->fake();

        try {
            app(FloodPushService::class)->send($event, ['project' => 'test', 'token' => 'synthetic']);
            $this->fail('Event tanpa provenance simulasi tidak boleh dikirim.');
        } catch (RuntimeException $exception) {
            $this->assertSame('FCM_SIMULATION_SOURCE_INVALID', $exception->getMessage());
        }
        Http::assertNothingSent();
    }

    public function test_mobile_feed_requires_authentication_and_tracks_read_state_per_user(): void
    {
        $manual = $this->event('admin_manual_simulation', 'warning', 'Kanal demo');
        $yolo = $this->event('yolo_webcam', 'danger', 'Sungai YOLO');
        $yolo->update(['observed_at' => now()->addSecond()]);
        $this->getJson('/api/flood-notifications')->assertUnauthorized();

        $user = User::factory()->create();
        Sanctum::actingAs($user, ['mobile']);
        $this->getJson('/api/flood-notifications')
            ->assertOk()->assertJsonPath('unread_count', 1)
            ->assertJsonPath('data.0.source_label', 'SIMULASI')
            ->assertJsonPath('data.0.is_simulation', true)
            ->assertJsonPath('data.0.is_read', false);

        $this->postJson('/api/flood-notifications/'.$manual->id.'/read')->assertOk()->assertJsonPath('is_read', true);
        $this->getJson('/api/flood-notifications')->assertJsonPath('unread_count', 0)->assertJsonPath('data.0.is_read', true);

        $other = User::factory()->create();
        Sanctum::actingAs($other, ['mobile']);
        $this->getJson('/api/flood-notifications')->assertJsonPath('unread_count', 1)->assertJsonPath('data.0.is_read', false);
        $this->assertSame(1, $manual->reads()->count());
        $this->assertSame('yolo_webcam', $yolo->fresh()->source);
    }

    public function test_website_notification_center_is_login_only_and_requires_explicit_post_to_mark_read(): void
    {
        $event = $this->event('admin_manual_simulation', 'danger', 'Jembatan Uji');
        $this->get('/notifications')->assertRedirect(route('login'));

        $user = User::factory()->create();
        $this->actingAs($user)->get('/notifications')
            ->assertOk()->assertSee('Skenario SiagaNow')->assertSee('Jembatan Uji')->assertSee('Belum dibaca');
        $this->actingAs($user)->get('/notifications/'.$event->id)
            ->assertOk()->assertSee('Skenario SiagaNow')->assertSee($event->id);
        $this->assertDatabaseCount('flood_alert_event_reads', 0);
        $this->post(route('notifications.read', $event->id))->assertStatus(303);
        $this->assertDatabaseHas('flood_alert_event_reads', [
            'user_id' => $user->id,
            'flood_alert_event_id' => $event->id,
        ]);
    }

    public function test_website_notification_detail_keeps_unknown_and_unavailable_values_explicit(): void
    {
        $user = User::factory()->create();
        $unknown = $this->event('admin_manual_simulation', 'unknown', 'Lokasi belum terverifikasi');
        $unknown->update(['water_level_cm' => null]);

        $this->actingAs($user)->get('/notifications/'.$unknown->id)
            ->assertOk()
            ->assertSee('Belum diketahui')
            ->assertSee('Data tidak tersedia')
            ->assertSee($unknown->id)
            ->assertSee('notice-metadata-grid', false);

        $zero = $this->event('admin_manual_simulation', 'warning', 'Pengukuran nol');
        $zero->update(['water_level_cm' => 0]);

        $this->get('/notifications/'.$zero->id)
            ->assertOk()
            ->assertSee('WASPADA')
            ->assertSee('0 cm');
    }
}
