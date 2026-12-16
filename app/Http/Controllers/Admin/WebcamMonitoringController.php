<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AiCameraSource;
use App\Models\AiDetection;
use App\Models\FloodAlertEvent;
use App\Models\User;
use App\Services\AdminAuditLogger;
use App\Services\AiCredentialScopes;
use App\Services\FloodAlertEngine;
use App\Services\FloodDetectionService;
use App\Services\FloodPushService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\View\View;

class WebcamMonitoringController extends Controller
{
    public function index(): View
    {
        return view('admin.ai.webcam', ['settings' => app(FloodAlertEngine::class)->configuration(), 'serviceUrl' => rtrim(config('flood.service_url'), '/')]);
    }

    public function data(FloodDetectionService $feed, FloodPushService $push): JsonResponse
    {
        DB::select('select 1');

        return response()->json([
            ...$feed->feed((int) config('flood.camera_id')),
            'alerts' => FloodAlertEvent::where('camera_source_id', config('flood.camera_id'))->latest()->limit(30)->get(),
            'health' => ['laravel' => 'connected', 'database' => 'connected', 'fcm' => $push->configured() ? 'credentials_present_unverified' : 'not_configured', 'heartbeat' => now()->toIso8601String()],
        ])->header('Cache-Control', 'no-store');
    }

    public function session(Request $request): JsonResponse
    {
        $data = $request->validate(['session_id' => ['nullable', 'uuid']]);
        $secret = AiCredentialScopes::webcamSigning();
        abort_if($secret === null, 503, 'Configure distinct webcam signing and ingest credentials.');

        return DB::transaction(function () use ($data, $secret, $request) {
            $camera = AiCameraSource::whereKey(config('flood.camera_id'))->lockForUpdate()->firstOrFail();
            abort_unless($camera->is_enabled, 422, 'Camera disabled');
            $operator = User::query()->with('adminRoles')->find($request->user()->getAuthIdentifier());
            abort_unless($operator?->hasAdminPermission('ai.manage'), 403);
            $state = $camera->monitoring_state ?? [];
            $starting = empty($data['session_id']);
            if (! $starting) {
                abort_unless(($state['session_id'] ?? null) === $data['session_id'], 409, 'Session replaced');
                abort_unless(($state['session_owner_id'] ?? null) === $operator->id, 403);
            } else {
                $state['session_id'] = (string) Str::uuid();
                $state['session_owner_id'] = $operator->id;
                $state['count'] = 0;
            }
            $expiresAt = now()->addSeconds(120);
            $state['session_expires_at'] = $expiresAt->toIso8601String();
            $camera->monitoring_state = $state;
            $camera->save();
            if ($starting) {
                $detection = AiDetection::create(['camera_source_id' => $camera->id,
                    'external_reference' => 'start-'.Str::uuid(), 'risk_status' => 'unknown', 'is_simulation' => true,
                    'observed_at' => now(), 'verification_status' => 'pending',
                    'detection_metadata' => ['reason' => 'SESSION_STARTING']]);
                app(FloodAlertEngine::class)->evaluate($camera, $detection, sessionControl: true);
                app(AdminAuditLogger::class)->record($request, 'ai.webcam_started', 'Sesi webcam SIMULASI dimulai.', $camera);
            }
            $claims = ['session_id' => $state['session_id'], 'camera_source_id' => $camera->id,
                'exp' => $expiresAt->timestamp, 'calibration' => config('flood.calibration'),
                'minimum_confidence' => config('flood.minimum_confidence')];
            $encoded = rtrim(strtr(base64_encode(json_encode($claims)), '+/', '-_'), '=');

            return response()->json(['session_id' => $state['session_id'], 'token' => $encoded.'.'.hash_hmac('sha256', $encoded, $secret)])
                ->header('Cache-Control', 'no-store');
        });
    }

    public function stop(Request $request): JsonResponse
    {
        $data = $request->validate(['session_id' => ['required', 'uuid']]);
        DB::transaction(function () use ($data, $request) {
            $camera = AiCameraSource::whereKey(config('flood.camera_id'))->lockForUpdate()->firstOrFail();
            if (($camera->monitoring_state['session_id'] ?? null) !== $data['session_id']) {
                return;
            }
            $detection = AiDetection::create(['camera_source_id' => $camera->id,
                'external_reference' => 'stop-'.Str::uuid(), 'risk_status' => 'unknown', 'is_simulation' => true,
                'observed_at' => now(), 'verification_status' => 'pending',
                'detection_metadata' => ['reason' => 'CAMERA_DISCONNECTED']]);
            app(FloodAlertEngine::class)->evaluate($camera, $detection, sessionControl: true);
            $state = $camera->monitoring_state;
            $state['status'] = 'unknown';
            $state['count'] = 0;
            unset($state['session_id'], $state['session_owner_id'], $state['session_expires_at']);
            $camera->monitoring_state = $state;
            $camera->save();
            app(AdminAuditLogger::class)->record($request, 'ai.webcam_stopped', 'Sesi webcam SIMULASI dihentikan.', $camera);
        });

        return response()->json(['status' => 'unknown']);
    }
}
