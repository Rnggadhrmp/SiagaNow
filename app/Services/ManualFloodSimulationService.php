<?php

namespace App\Services;

use App\Jobs\SendFloodAlert;
use App\Models\FloodAlertEvent;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class ManualFloodSimulationService
{
    public function create(array $data, User $actor): FloodAlertEvent
    {
        return DB::transaction(function () use ($data, $actor) {
            $event = FloodAlertEvent::firstOrCreate([
                'idempotency_key' => $data['idempotency_key'],
            ], [
                'id' => (string) Str::uuid(),
                'camera_source_id' => null,
                'detection_id' => null,
                'previous_status' => 'manual',
                'status' => $data['status'],
                'location' => trim($data['location']),
                'water_level_cm' => $data['water_level_cm'],
                'observed_at' => now(),
                'source' => 'admin_manual_simulation',
                'message' => $data['message'] ?? null,
                'delivery_status' => 'pending',
            ]);

            if (! $event->wasRecentlyCreated) {
                return $event;
            }

            app(AdminAuditLogger::class)->record(
                request(), 'flood.manual_simulation_sent', 'Peringatan banjir SIMULASI manual dibuat.', $event,
                ['event_id' => $event->id, 'status' => $event->status, 'source' => $event->source]
            );

            SendFloodAlert::dispatch($event->id)->onConnection('database')->onQueue('flood-alerts')->afterCommit();

            return $event;
        });
    }
}
