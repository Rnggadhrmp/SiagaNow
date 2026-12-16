<?php

namespace App\Console\Commands;

use App\Models\AiCameraSource;
use App\Services\AdminAuditLogger;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Str;

#[Signature('flood:webcam-init')]
#[Description('Initialize local simulation camera and private credentials without setting calibration or thresholds')]
class InitializeFloodWebcam extends Command
{
    /**
     * Execute the console command.
     */
    public function handle(): int
    {
        $secret = config('services.flood_ai.ingest_token') ?: Str::random(64);
        $signingKey = config('services.flood_ai.webcam_signing_key') ?: Str::random(64);
        $reportToken = config('services.yolo_reports.token');
        if (! is_string($secret) || ! is_string($signingKey)
            || ! preg_match('/\A[A-Za-z0-9_-]{32,}\z/', $secret)
            || ! preg_match('/\A[A-Za-z0-9_-]{32,}\z/', $signingKey)
            || hash_equals($secret, $signingKey)
            || (is_string($reportToken) && (hash_equals($secret, trim($reportToken)) || hash_equals($signingKey, trim($reportToken))))) {
            $this->error('Use distinct URL-safe credentials of 32+ characters for webcam signing and ingest. Existing values were preserved.');

            return self::FAILURE;
        }
        $camera = config('flood.camera_id') ? AiCameraSource::findOrFail(config('flood.camera_id'))
            : AiCameraSource::firstOrCreate(['name' => 'Laptop Webcam Simulation'], [
                'location' => 'Lokasi simulasi laptop — bukan sumber operasional', 'is_enabled' => true,
                'notes' => 'Webcam simulation. Requires calibrated fixed gauge and trained waterline model.',
            ]);
        $credentials = ['FLOOD_AI_INGEST_TOKEN' => $secret, 'FLOOD_AI_WEBCAM_SIGNING_KEY' => $signingKey];
        $this->writeEnvironment(base_path('.env'), $credentials + ['FLOOD_WEBCAM_CAMERA_ID' => (string) $camera->id]);
        $pythonEnv = base_path('ai-flood-service/.env');
        if (! is_file($pythonEnv)) {
            copy(base_path('ai-flood-service/.env.example'), $pythonEnv);
        }
        $this->writeEnvironment($pythonEnv, $credentials);
        app(AdminAuditLogger::class)->record(request(), 'ai.webcam_initialized', 'Konfigurasi lokal SIMULASI dan token server disiapkan; nilai rahasia tidak dicatat.', $camera);
        $this->call('config:clear');
        $this->info('Simulation camera ID: '.$camera->id.'. Private environments synchronized. Calibration/model/FCM still require configuration.');

        return self::SUCCESS;
    }

    private function writeEnvironment(string $path, array $values): void
    {
        $contents = file_get_contents($path);
        foreach ($values as $key => $value) {
            $pattern = '/^'.preg_quote($key, '/').'=.*/m';
            $contents = preg_match($pattern, $contents)
                ? preg_replace_callback($pattern, fn () => $key.'='.$value, $contents)
                : rtrim($contents).PHP_EOL.$key.'='.$value.PHP_EOL;
        }
        file_put_contents($path, $contents, LOCK_EX);
    }
}
