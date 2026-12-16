<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use RuntimeException;

class YoloReportAnalysisService
{
    public function isConfigured(): bool
    {
        return (bool) config('services.yolo_reports.enabled') && filled(config('services.yolo_reports.url')) && AiCredentialScopes::report() !== null;
    }

    public function analyze(int $reportId, int $evidenceIndex, string $path, ?ReportAnalysisBudget $budget = null): array
    {
        $budget ??= new ReportAnalysisBudget;
        if (! $this->isConfigured()) {
            throw new RuntimeException('yolo_service_not_configured');
        }
        $disk = Storage::disk('local');
        if (! $disk->exists($path)) {
            throw new RuntimeException('evidence_missing');
        }
        $image = $disk->get($path);
        if ($image === null) {
            throw new RuntimeException('evidence_missing');
        }

        $request = Http::withToken(AiCredentialScopes::report())
            ->acceptJson()->attach('image', $image, basename($path));
        $timeout = $budget->requestTimeout();
        $response = $request->timeout($timeout)->connectTimeout(min(5, $timeout))
            ->post(config('services.yolo_reports.url'), ['report_id' => $reportId, 'evidence_index' => $evidenceIndex]);
        $budget->ensureWorkTimeRemains();
        $response->throw();
        $payload = $response->json();
        if (! is_array($payload) || ! is_array($payload['detections'] ?? null)) {
            throw new RuntimeException('invalid_yolo_response');
        }
        $model = $payload['model'] ?? null;
        if (! is_array($model)) {
            throw new RuntimeException('analysis_model_metadata_invalid');
        }

        $name = $this->modelIdentifier($model['name'] ?? null);
        $version = $this->modelIdentifier($model['version'] ?? null);

        $detections = [];
        foreach ($payload['detections'] as $item) {
            if (! is_array($item) || ! is_string($item['class_name'] ?? null) || ! is_numeric($item['confidence'] ?? null) || ! is_array($item['bbox'] ?? null)) {
                throw new RuntimeException('invalid_yolo_detection');
            }
            $box = $item['bbox'];
            $confidence = (float) $item['confidence'];
            $coords = array_map(fn ($key) => $box[$key] ?? null, ['x', 'y', 'width', 'height']);
            if ($confidence < 0 || $confidence > 1 || count(array_filter($coords, 'is_numeric')) !== 4 || min(array_map('floatval', $coords)) < 0 || max(array_map('floatval', $coords)) > 1 || (float) $coords[0] + (float) $coords[2] > 1 || (float) $coords[1] + (float) $coords[3] > 1) {
                throw new RuntimeException('invalid_yolo_detection');
            }
            $detections[] = ['class_name' => mb_substr($item['class_name'], 0, 80), 'confidence' => $confidence, 'bbox' => array_combine(['x', 'y', 'width', 'height'], array_map('floatval', $coords))];
        }

        $budget->ensureWorkTimeRemains();

        return ['model_name' => $name, 'model_version' => $version, 'detections' => $detections];
    }

    private function modelIdentifier(mixed $value): string
    {
        // Validate without changing the identity that the provider reports.
        if (! is_string($value)
            || mb_strlen($value, 'UTF-8') > 100
            || preg_match('/\A\s*(?:unknown)?\s*\z/iu', $value) !== 0
            || preg_match('/\p{Cc}/u', $value) !== 0) {
            throw new RuntimeException('analysis_model_metadata_invalid');
        }

        return $value;
    }
}
