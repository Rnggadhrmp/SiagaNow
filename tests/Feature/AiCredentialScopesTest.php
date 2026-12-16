<?php

namespace Tests\Feature;

use App\Services\AiCredentialScopes;
use App\Services\YoloReportAnalysisService;
use Tests\TestCase;

class AiCredentialScopesTest extends TestCase
{
    public function test_webcam_ingest_rejects_report_and_signing_credentials(): void
    {
        config([
            'services.flood_ai.ingest_token' => str_repeat('i', 32),
            'services.flood_ai.webcam_signing_key' => str_repeat('s', 32),
            'services.yolo_reports.token' => str_repeat('r', 32),
        ]);

        foreach (['s', 'r'] as $wrongPurpose) {
            $this->withToken(str_repeat($wrongPurpose, 32))->postJson('/api/ai/detections')->assertUnauthorized();
        }
        $this->withToken(str_repeat('i', 32))->postJson('/api/ai/detections')->assertUnprocessable();
    }

    public function test_reused_or_missing_credentials_fail_closed_and_rotation_is_independent(): void
    {
        $ingest = str_repeat('i', 32);
        $signing = str_repeat('s', 32);
        $report = str_repeat('r', 32);
        config([
            'services.flood_ai.ingest_token' => $ingest,
            'services.flood_ai.webcam_signing_key' => $signing,
            'services.yolo_reports.token' => $report,
            'services.yolo_reports.enabled' => true,
            'services.yolo_reports.url' => 'https://report.example.test/analyze',
        ]);

        config(['services.flood_ai.webcam_signing_key' => null]);
        $this->assertNull(AiCredentialScopes::webcamSigning());
        $this->assertSame($ingest, AiCredentialScopes::ingest());
        config(['services.flood_ai.webcam_signing_key' => $signing, 'services.yolo_reports.token' => $ingest]);
        $this->assertFalse(app(YoloReportAnalysisService::class)->isConfigured());
        $this->withToken($ingest)->postJson('/api/ai/detections')->assertServiceUnavailable();
        config(['services.yolo_reports.token' => $signing]);
        $this->assertFalse(app(YoloReportAnalysisService::class)->isConfigured());
        $this->assertNull(AiCredentialScopes::webcamSigning());

        config(['services.yolo_reports.token' => $report, 'services.flood_ai.ingest_token' => str_repeat('n', 32)]);
        $this->assertSame($signing, AiCredentialScopes::webcamSigning());
        $this->assertSame($report, AiCredentialScopes::report());
        $this->withToken($ingest)->postJson('/api/ai/detections')->assertUnauthorized();
        $this->withToken(str_repeat('n', 32))->postJson('/api/ai/detections')->assertUnprocessable();
    }
}
