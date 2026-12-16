<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\AiCameraSource;
use App\Models\AiDetection;
use App\Models\User;
use App\Services\FloodAlertEngine;
use App\Services\FloodDetectionService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Throwable;

class FloodDetectionController extends Controller
{
    public function index(FloodDetectionService $detections): JsonResponse
    {
        return response()->json($detections->feed());
    }

    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            'camera_source_id' => ['required', 'integer', 'exists:ai_camera_sources,id'],
            'external_reference' => ['required', 'string', 'max:180'],
            'risk_status' => ['required', Rule::in(['normal', 'warning', 'danger', 'unknown'])],
            'confidence' => ['nullable', 'numeric', 'between:0,1'],
            'observed_at' => ['required', 'date', 'before_or_equal:now'],
            'model_version' => ['nullable', 'string', 'max:80'],
            'model_name' => ['nullable', 'string', 'max:120'],
            'water_level_cm' => ['nullable', 'numeric', 'between:0,10000'],
            'is_simulation' => ['sometimes', 'boolean'],
            'session_id' => ['nullable', 'uuid'],
            'detection_metadata' => ['nullable', 'array:calibration_id,reason,detections,waterline_y,latency_ms'],
            'detection_metadata.calibration_id' => ['nullable', 'string', 'max:80'],
            'detection_metadata.reason' => ['nullable', 'string', 'max:100'],
            'detection_metadata.detections' => ['nullable', 'array', 'max:30'],
            'detection_metadata.detections.*' => ['array:class_name,confidence,bbox'],
            'detection_metadata.detections.*.class_name' => ['required', 'string', 'max:80'],
            'detection_metadata.detections.*.confidence' => ['required', 'numeric', 'between:0,1'],
            'detection_metadata.detections.*.bbox' => ['required', 'array', 'size:4'],
            'detection_metadata.detections.*.bbox.*' => ['numeric', 'between:0,10000'],
            'detection_metadata.waterline_y' => ['nullable', 'numeric', 'between:0,10000'],
            'detection_metadata.latency_ms' => ['nullable', 'numeric', 'between:0,300000'],
        ]);

        $camera = AiCameraSource::query()->findOrFail($data['camera_source_id']);

        if (! $camera->is_enabled) {
            return response()->json([
                'status' => 'camera_disabled',
                'message' => 'Sumber kamera belum diaktifkan oleh administrator.',
            ], 422);
        }

        $detection = DB::transaction(function () use ($data, $camera) {
            $camera = AiCameraSource::whereKey($camera->id)->lockForUpdate()->firstOrFail();
            abort_unless($camera->is_enabled, 422, 'Camera disabled');
            $simulation = (bool) ($data['is_simulation'] ?? false);
            if ($simulation || $camera->id === (int) config('flood.camera_id')) {
                $state = $camera->monitoring_state ?? [];
                abort_unless($simulation && $camera->id === (int) config('flood.camera_id') && ! empty($data['session_id'])
                    && $this->activeWebcamSession($state, $data['session_id']), 422, 'Invalid or expired webcam session');
            }
            $existing = AiDetection::where('external_reference', $data['external_reference'])->first();
            abort_if($existing && $existing->camera_source_id !== $camera->id, 409, 'Reference belongs to another camera');
            $detection = AiDetection::query()->firstOrCreate(
                ['external_reference' => $data['external_reference']],
                [
                    'camera_source_id' => $camera->id,
                    'risk_status' => $data['risk_status'],
                    'confidence' => $data['confidence'] ?? null,
                    'observed_at' => $data['observed_at'],
                    'source_name' => Str::limit('SiagaNow AI Flood Detection'.(isset($data['model_version']) ? ' · '.$data['model_version'] : ''), 120, ''),
                    'verification_status' => 'pending',
                    'is_simulation' => $simulation,
                    'water_level_cm' => $simulation ? ($data['water_level_cm'] ?? null) : null,
                    'model_name' => $data['model_name'] ?? null,
                    'model_version' => $data['model_version'] ?? null,
                    'detection_metadata' => $data['detection_metadata'] ?? null,
                ],
            );
            if ($simulation && $detection->wasRecentlyCreated) {
                app(FloodAlertEngine::class)->evaluate($camera, $detection);
            }

            return $detection;
        });

        return response()->json([
            'status' => 'accepted',
            'idempotent' => ! $detection->wasRecentlyCreated,
            'detection_id' => $detection->id,
            'verification_status' => $detection->verification_status,
            'risk_status' => $detection->risk_status,
        ], $detection->wasRecentlyCreated ? 201 : 200);
    }

    private function activeWebcamSession(array $state, string $sessionId): bool
    {
        $ownerId = $state['session_owner_id'] ?? null;
        if (($state['session_id'] ?? null) !== $sessionId || empty($state['session_expires_at'])
            || ! is_int($ownerId) || $ownerId < 1) {
            return false;
        }

        try {
            $unexpired = Carbon::parse($state['session_expires_at'])->isFuture();
        } catch (Throwable) {
            return false;
        }

        return $unexpired && (User::query()->with('adminRoles')->find($ownerId)?->hasAdminPermission('ai.manage') ?? false);
    }
}
