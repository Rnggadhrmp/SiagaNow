<?php

namespace App\Jobs;

use App\Models\FloodAlertEvent;
use App\Services\FloodPushService;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Throwable;

class SendFloodAlert implements ShouldQueue
{
    use Queueable;

    public int $tries = 3;

    public int $timeout = 45;

    public function __construct(public string $eventId) {}

    public function backoff(): array
    {
        return [15, 60];
    }

    public function handle(FloodPushService $push): void
    {
        $event = FloodAlertEvent::findOrFail($this->eventId);
        if ($event->delivery_status !== 'pending') {
            return;
        }
        if ($event->source !== FloodAlertEvent::RESIDENT_SOURCE) {
            $event->update(['delivery_status' => 'not_required']);

            return;
        }
        if (! $push->configured()) {
            $event->update(['delivery_status' => 'not_configured', 'error_code' => 'FCM_NOT_CONFIGURED']);

            return;
        }
        $auth = $push->authorization(); // Safe to retry before attempting delivery.
        // Claim once. FCM has no idempotency key: an ambiguous send must not be retried.
        $claimed = FloodAlertEvent::whereKey($this->eventId)->where('delivery_status', 'pending')->update(['delivery_status' => 'sending']);
        if (! $claimed) {
            return;
        }
        try {
            $messageId = $push->send($event, $auth);
            $event->update(['delivery_status' => 'accepted_by_fcm', 'provider_message_id' => $messageId]);
        } catch (Throwable) {
            $event->update(['delivery_status' => 'delivery_unknown', 'error_code' => 'FCM_SEND_UNCONFIRMED']);
        }
    }

    public function failed(?Throwable $exception): void
    {
        FloodAlertEvent::whereKey($this->eventId)->where('delivery_status', 'pending')
            ->update(['delivery_status' => 'failed', 'error_code' => 'FCM_AUTH_FAILED']);
    }
}
