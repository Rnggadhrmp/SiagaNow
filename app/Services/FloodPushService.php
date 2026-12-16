<?php

namespace App\Services;

use App\Models\FloodAlertEvent;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use RuntimeException;

class FloodPushService
{
    public function configured(): bool
    {
        $path = config('flood.fcm_credentials');

        if (! is_string($path) || ! is_readable($path) || ! $this->simulationTopicConfigured()) {
            return false;
        }

        try {
            $credentials = json_decode(file_get_contents($path), true, flags: JSON_THROW_ON_ERROR);

            return is_array($credentials)
                && $this->nonEmptyString($credentials['project_id'] ?? null)
                && $this->nonEmptyString($credentials['client_email'] ?? null)
                && $this->nonEmptyString($credentials['private_key'] ?? null);
        } catch (\JsonException) {
            return false;
        }
    }

    public function simulationTopicConfigured(): bool
    {
        $topic = config('flood.fcm_topic');

        return is_string($topic)
            && preg_match('/\Asiaganow-demo-[A-Za-z0-9_.~-]{1,128}\z/', $topic) === 1;
    }

    public function authorization(): array
    {
        $credentials = json_decode(file_get_contents(config('flood.fcm_credentials')), true, flags: JSON_THROW_ON_ERROR);
        $project = $credentials['project_id'];
        $token = Cache::remember('flood-fcm-token-'.hash('sha256', $credentials['client_email']), 3000, function () use ($credentials) {
            $encode = fn ($value) => rtrim(strtr(base64_encode($value), '+/', '-_'), '=');
            $header = $encode(json_encode(['alg' => 'RS256', 'typ' => 'JWT']));
            $claims = $encode(json_encode([
                'iss' => $credentials['client_email'], 'scope' => 'https://www.googleapis.com/auth/firebase.messaging',
                'aud' => 'https://oauth2.googleapis.com/token', 'iat' => time(), 'exp' => time() + 3600,
            ]));
            if (! openssl_sign($header.'.'.$claims, $signature, $credentials['private_key'], OPENSSL_ALGO_SHA256)) {
                throw new RuntimeException('FCM_SIGNING_FAILED');
            }

            return Http::asForm()->timeout(15)->post('https://oauth2.googleapis.com/token', [
                'grant_type' => 'urn:ietf:params:oauth:grant-type:jwt-bearer',
                'assertion' => $header.'.'.$claims.'.'.$encode($signature),
            ])->throw()->json('access_token');
        });

        return ['project' => $project, 'token' => $token];
    }

    public function send(FloodAlertEvent $event, array $auth): string
    {
        if (! $this->simulationTopicConfigured()) {
            throw new RuntimeException('FCM_SIMULATION_TOPIC_INVALID');
        }
        $simulationSource = FloodNotificationProvenance::simulationSource($event);
        if ($event->source !== FloodAlertEvent::RESIDENT_SOURCE || $simulationSource === null) {
            throw new RuntimeException('FCM_SIMULATION_SOURCE_INVALID');
        }

        $label = match ($event->status) {
            'normal' => 'NORMAL', 'warning' => 'WASPADA', 'danger' => 'SIAGA',
            default => throw new RuntimeException('FCM_SIMULATION_STATUS_INVALID'),
        };
        $source = $simulationSource['push_label'];
        $fields = FloodNotificationProvenance::displayFields($event);
        $body = implode(' · ', array_filter([
            $fields['location'], $event->water_level_cm === null ? null : $event->water_level_cm.' cm',
            $event->observed_at->copy()->timezone('Asia/Jakarta')->format('d/m/Y H:i').' WIB',
            'Admin', $fields['message'],
        ], fn ($part) => $part !== null));
        $response = Http::withToken($auth['token'])->timeout(15)->post(
            'https://fcm.googleapis.com/v1/projects/'.rawurlencode($auth['project']).'/messages:send',
            ['message' => [
                'topic' => config('flood.fcm_topic'),
                'notification' => [
                    'title' => 'Skenario SiagaNow · '.$label,
                    'body' => $body,
                ],
                'data' => [
                    'type' => 'flood_simulation', 'event_id' => $event->id, 'status' => $event->status,
                    'location' => $fields['location'], 'water_level_cm' => (string) $event->water_level_cm,
                    'observed_at' => $event->observed_at->toIso8601String(), 'source' => $source,
                    'message' => $fields['message'] ?? '', 'is_simulation' => 'true',
                ],
                'android' => ['priority' => 'high', 'notification' => ['channel_id' => 'flood_simulation', 'tag' => $event->id]],
            ]],
        )->throw();
        $name = $response->json('name');
        if (! is_string($name) || $name === '') {
            throw new RuntimeException('FCM_INVALID_RESPONSE');
        }

        return $name;
    }

    private function nonEmptyString(mixed $value): bool
    {
        return is_string($value) && trim($value) !== '';
    }
}
