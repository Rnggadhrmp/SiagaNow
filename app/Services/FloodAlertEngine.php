<?php

namespace App\Services;

use App\Jobs\SendFloodAlert;
use App\Models\AiCameraSource;
use App\Models\AiDetection;
use App\Models\FloodAlertEvent;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;

class FloodAlertEngine
{
    public function configuration(): array
    {
        return collect(config('flood'))->except(['fcm_credentials', 'service_url'])->all();
    }

    // Called inside the ingest transaction while the camera row is locked.
    public function evaluate(AiCameraSource $camera, AiDetection $detection, bool $sessionControl = false): void
    {
        $state = $camera->monitoring_state ?? [];
        $fingerprint = hash('sha256', json_encode($this->configuration()));
        if (($state['configuration_hash'] ?? null) !== $fingerprint) {
            app(AdminAuditLogger::class)->record(request(), 'ai.simulation_configuration', 'Konfigurasi simulasi digunakan.', $camera, $this->configuration());
            $state = array_intersect_key($state, array_flip(['session_id', 'session_owner_id', 'session_expires_at', 'notified_at']));
            $state['configuration_hash'] = $fingerprint;
        }
        $previous = $state['status'] ?? 'unknown';
        $time = $detection->observed_at;
        if (! $sessionControl && isset($state['last_at']) && $time->lessThanOrEqualTo(Carbon::parse($state['last_at']))) {
            $detection->risk_status = 'unknown';
            $detection->water_level_cm = null;
            $detection->save();

            return; // Delayed/replayed frames cannot advance the state machine.
        }
        $fresh = $time->greaterThanOrEqualTo(now()->subSeconds(config('flood.fresh_seconds')));
        if (isset($state['last_at']) && Carbon::parse($state['last_at'])->lt($time->copy()->subSeconds(config('flood.fresh_seconds')))) {
            $previous = 'unknown';
            $state['count'] = 0;
        }
        $level = $detection->water_level_cm;
        $cal = config('flood.calibration');
        $warning = config('flood.warning_cm');
        $danger = config('flood.danger_cm');
        $valid = $fresh && $level !== null && is_numeric($warning) && is_numeric($danger)
            && $warning < $danger && is_numeric($cal['min_cm']) && is_numeric($cal['max_cm'])
            && is_numeric($cal['top_y']) && is_numeric($cal['bottom_y']) && is_numeric($cal['gauge_x'])
            && $cal['top_y'] >= 0 && $cal['top_y'] < $cal['bottom_y'] && $cal['bottom_y'] < $cal['height']
            && $cal['gauge_x'] >= 0 && $cal['gauge_x'] < $cal['width'] && $cal['min_cm'] < $cal['max_cm']
            && empty($detection->detection_metadata['reason']) && $detection->model_name && $detection->model_version
            && $cal['id'] && ($detection->detection_metadata['calibration_id'] ?? null) === $cal['id']
            && $level >= $cal['min_cm'] && $level <= $cal['max_cm']
            && $detection->confidence !== null && $detection->confidence >= config('flood.minimum_confidence');
        $candidate = 'unknown';
        if ($valid) {
            $h = max(0, config('flood.hysteresis_cm'));
            $candidate = $level >= $danger ? 'danger' : ($level >= $warning ? 'warning' : 'normal');
            if ($previous === 'danger' && $level >= $danger - $h) {
                $candidate = 'danger';
            } elseif ($previous === 'warning' && $candidate === 'normal' && $level >= $warning - $h) {
                $candidate = 'warning';
            }
        } else {
            $detection->water_level_cm = null;
        }
        $state['count'] = ($state['candidate'] ?? null) === $candidate ? ($state['count'] ?? 0) + 1 : 1;
        $state['candidate'] = $candidate;
        $next = $candidate === 'unknown' ? 'unknown'
            : ($state['count'] >= max(1, config('flood.consecutive_frames')) ? $candidate : $previous);
        $detection->risk_status = $next;
        $detection->save();
        if ($next !== $previous) {
            $ranks = ['unknown' => -1, 'normal' => 0, 'warning' => 1, 'danger' => 2];
            $notify = $ranks[$next] > max(0, $ranks[$previous]);
            $lastSent = $state['notified_at'][$next] ?? null;
            $cooldown = $lastSent && Carbon::parse($lastSent)->gt(now()->subSeconds(config('flood.cooldown_seconds')));
            $delivery = ! $notify ? 'not_required' : ($cooldown ? 'cooldown' : 'pending');
            $event = FloodAlertEvent::create([
                'id' => (string) Str::uuid(), 'camera_source_id' => $camera->id,
                'detection_id' => $detection->id, 'previous_status' => $previous,
                'status' => $next, 'location' => $camera->location,
                'water_level_cm' => $detection->water_level_cm, 'observed_at' => $time,
                'source' => 'yolo_webcam',
                'delivery_status' => $delivery,
            ]);
            app(AdminAuditLogger::class)->record(request(), 'ai.simulation_transition', 'Perubahan status banjir SIMULASI otomatis.', $camera, ['event_id' => $event->id, 'previous' => $previous, 'status' => $next]);
            if ($delivery === 'pending') {
                $state['notified_at'][$next] = now()->toIso8601String();
                SendFloodAlert::dispatch($event->id)->onConnection('database')->onQueue('flood-alerts')->afterCommit();
            }
        }
        $state['status'] = $next;
        $state['last_at'] = $time->toIso8601String();
        $camera->monitoring_state = $state;
        $camera->save();
    }
}
