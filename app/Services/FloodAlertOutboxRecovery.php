<?php

namespace App\Services;

use App\Jobs\SendFloodAlert;
use App\Models\FloodAlertEvent;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Bus;
use Throwable;

final class FloodAlertOutboxRecovery
{
    private const BATCH_SIZE = 100;

    public function run(): void
    {
        $now = now();
        $pendingBefore = $now->copy()->subMinute();
        $expiredBefore = $now->copy()->subMinutes(5);
        $pending = FloodAlertEvent::query()
            ->where('delivery_status', 'pending')
            ->where('created_at', '<', $pendingBefore)
            ->where(function (Builder $query) use ($expiredBefore): void {
                $query->whereNull('recovery_queued_at')->orWhere('recovery_queued_at', '<=', $expiredBefore);
            });

        $eventIds = (clone $pending)->orderBy('created_at')->orderBy('id')->limit(self::BATCH_SIZE)->pluck('id');
        foreach ($eventIds as $eventId) {
            if (! (clone $pending)->whereKey($eventId)->toBase()->update(['recovery_queued_at' => $now])) {
                continue;
            }

            try {
                Bus::dispatch((new SendFloodAlert($eventId))->onConnection('database')->onQueue('flood-alerts'));
            } catch (Throwable $exception) {
                // A queue write may have succeeded before its acknowledgment was lost.
                // Keep the lease and let expiry recover the event if no worker claims it.
                report($exception);
            }
        }

        $sending = FloodAlertEvent::query()
            ->where('delivery_status', 'sending')
            ->where('updated_at', '<', $expiredBefore);
        $interruptedIds = (clone $sending)->orderBy('updated_at')->orderBy('id')->limit(self::BATCH_SIZE)->pluck('id');
        if ($interruptedIds->isNotEmpty()) {
            $sending->whereKey($interruptedIds->all())
                ->update(['delivery_status' => 'delivery_unknown', 'error_code' => 'WORKER_INTERRUPTED']);
        }
    }
}
