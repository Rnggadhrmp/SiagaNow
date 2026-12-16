<?php

namespace Tests\Feature;

use App\Jobs\SendFloodAlert;
use App\Models\FloodAlertEvent;
use App\Services\FloodAlertOutboxRecovery;
use App\Services\FloodPushService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Bus;
use Illuminate\Support\Str;
use RuntimeException;
use Tests\TestCase;

class FloodAlertOutboxRecoveryTest extends TestCase
{
    use RefreshDatabase;

    public function test_recovery_bounds_backlog_and_does_not_repeat_pending_dispatch_during_lease(): void
    {
        $this->freezeTime();
        Bus::fake([SendFloodAlert::class]);
        foreach (range(1, 102) as $index) {
            $this->event('pending', now()->subMinutes(3));
        }
        $recent = $this->event('pending', now()->subSeconds(30));
        $recover = app(FloodAlertOutboxRecovery::class);
        $recover->run();
        Bus::assertDispatchedTimes(SendFloodAlert::class, 100);
        $recover->run();
        $recover->run();
        Bus::assertDispatchedTimes(SendFloodAlert::class, 102);
        Bus::assertNotDispatched(SendFloodAlert::class, fn ($job) => $job->eventId === $recent->id);
    }

    public function test_expired_recovery_lease_and_interrupted_worker_keep_existing_delivery_semantics(): void
    {
        $this->freezeTime();
        $retry = $this->event('pending', now()->subMinutes(8));
        $retry->update(['recovery_queued_at' => now()->subMinutes(5)]);
        $interrupted = $this->event('sending', now()->subMinutes(8));
        $active = $this->event('sending', now()->subMinutes(2));
        Bus::fake([SendFloodAlert::class]);
        app(FloodAlertOutboxRecovery::class)->run();
        Bus::assertDispatchedTimes(SendFloodAlert::class, 1);
        Bus::assertDispatched(SendFloodAlert::class, fn ($job) => $job->eventId === $retry->id);
        $this->assertSame('delivery_unknown', $interrupted->fresh()->delivery_status);
        $this->assertSame('WORKER_INTERRUPTED', $interrupted->fresh()->error_code);
        $this->assertSame('sending', $active->fresh()->delivery_status);

        $push = $this->mock(FloodPushService::class);
        $push->shouldReceive('configured')->once()->andReturnTrue();
        $push->shouldReceive('authorization')->once()->andReturn([]);
        $push->shouldReceive('send')->once()->andThrow(new RuntimeException('Synthetic ambiguous send'));
        $job = new SendFloodAlert($retry->id);
        $job->handle($push);
        $job->handle($push);
        $this->assertSame('delivery_unknown', $retry->fresh()->delivery_status);
        $this->assertSame('FCM_SEND_UNCONFIRMED', $retry->fresh()->error_code);
    }

    private function event(string $status, mixed $at): FloodAlertEvent
    {
        return FloodAlertEvent::create([
            'id' => (string) Str::uuid(), 'previous_status' => 'manual', 'status' => 'danger',
            'location' => 'Synthetic outbox fixture', 'observed_at' => $at,
            'source' => 'admin_manual_simulation', 'delivery_status' => $status, 'created_at' => $at, 'updated_at' => $at,
        ]);
    }
}
