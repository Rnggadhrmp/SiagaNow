<?php

namespace Tests\Feature;

use App\Jobs\AnalyzeReportEvidence;
use App\Models\AdminRole;
use App\Models\DisasterReport;
use App\Models\ReportAiAnalysis;
use App\Models\User;
use App\Services\YoloReportAnalysisService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;
use Laravel\Sanctum\Sanctum;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class ReportAiModelProvenanceTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->travelTo(Carbon::parse('2026-01-01T00:00:00Z'));
        Storage::fake('local');
        config([
            'services.yolo_reports.enabled' => true,
            'services.yolo_reports.url' => 'https://ai.example.test/analyze',
            'services.yolo_reports.token' => 'synthetic-only',
        ]);
    }

    #[DataProvider('baselineCases')]
    public function test_first_response_cannot_hide_inconsistent_or_missing_identity(
        string $fixture, array $replies, string $code, int $expectedCalls,
    ): void {
        $report = $this->report(['a.jpg', 'b.png', 'c.webp']);
        $sequence = Http::sequence();
        foreach ($replies as $reply) {
            $sequence->push($reply);
        }
        Http::fake(['ai.example.test/*' => $sequence]);

        (new AnalyzeReportEvidence($report->id))->handle(app(YoloReportAnalysisService::class));
        $this->record($fixture, $report, $replies);

        $this->assertFailedAnalysis($report, $code);
        Http::assertSentCount($expectedCalls);
        Storage::disk('local')->assertExists($report->evidence_paths);
    }

    public static function baselineCases(): array
    {
        $first = self::response('model-a', 'v1');
        $differentName = self::response('model-b', 'v1');
        $differentVersion = self::response('model-a', 'v2');
        $noMetadata = ['detections' => $first['detections']];
        $prefix = str_repeat('a', 100);

        return [
            'mixed names' => ['mixed_names', [$first, $differentName, $first], 'analysis_model_mismatch', 2],
            'mixed versions' => ['mixed_versions', [$first, $differentVersion, $first], 'analysis_model_mismatch', 2],
            'case-sensitive name' => ['case_sensitive_names', [$first, self::response('Model-a', 'v1'), $first], 'analysis_model_mismatch', 2],
            'missing first' => ['missing_first', [$noMetadata, $first, $first], 'analysis_model_metadata_invalid', 1],
            'missing after valid' => ['missing_after_valid', [$first, $noMetadata, $first], 'analysis_model_metadata_invalid', 2],
            'same truncated prefix' => ['same_prefix', [self::response($prefix.'x', 'v1'), self::response($prefix.'y', 'v1'), $first], 'analysis_model_metadata_invalid', 1],
        ];
    }

    #[DataProvider('invalidMetadata')]
    public function test_malformed_model_metadata_fails_closed(string $fixture, mixed $metadata): void
    {
        $report = $this->report(['image.png']);
        $reply = ['model' => $metadata, 'detections' => []];
        Http::fake(['ai.example.test/*' => Http::response($reply)]);

        (new AnalyzeReportEvidence($report->id))->handle(app(YoloReportAnalysisService::class));
        $this->assertFailedAnalysis($report, 'analysis_model_metadata_invalid');
        Http::assertSentCount(1);
        $this->record($fixture, $report, [$reply]);
    }

    public static function invalidMetadata(): array
    {
        return [
            'null model' => ['null_model', null],
            'scalar model' => ['scalar_model', 'fixture version 1'],
            'list model' => ['list_model', ['fixture', '1']],
            'missing name' => ['missing_name', ['version' => '1']],
            'missing version' => ['missing_version', ['name' => 'fixture']],
            'null name' => ['null_name', ['name' => null, 'version' => '1']],
            'null version' => ['null_version', ['name' => 'fixture', 'version' => null]],
            'blank name' => ['blank_name', ['name' => '  ', 'version' => '1']],
            'Unicode blank version' => ['unicode_blank_version', ['name' => 'fixture', 'version' => "\u{00a0}"]],
            'unknown name' => ['unknown_name', ['name' => ' UnKnOwN ', 'version' => '1']],
            'unknown version' => ['unknown_version', ['name' => 'fixture', 'version' => 'unknown']],
            'name array' => ['name_array', ['name' => ['fixture'], 'version' => '1']],
            'version object' => ['version_object', ['name' => 'fixture', 'version' => (object) ['tag' => '1']]],
            'numeric version' => ['numeric_version', ['name' => 'fixture', 'version' => 1]],
            'control character' => ['control_character', ['name' => "fixture\nmodel", 'version' => '1']],
            'oversized version' => ['oversized_version', ['name' => 'fixture', 'version' => str_repeat('v', 101)]],
        ];
    }

    public function test_consistent_metadata_preserves_nonconsecutive_indices_and_zero_detection_images(): void
    {
        $report = $this->report(['clip.mp4', 'a.jpg', 'b.png', 'clip.webm', 'c.webp']);
        $name = str_repeat('é', 100);
        $detected = self::response($name, 'Version 1');
        $empty = array_replace($detected, ['detections' => []]);
        $replies = [$detected, $empty, $detected];
        Http::fake(['ai.example.test/*' => Http::sequence()->push($detected)->push($empty)->push($detected)]);

        (new AnalyzeReportEvidence($report->id))->handle(app(YoloReportAnalysisService::class));
        $analysis = $report->aiAnalysis()->sole();
        $this->assertSame('completed', $analysis->status);
        $this->assertSame($name, $analysis->model_name);
        $this->assertSame('Version 1', $analysis->model_version);
        $this->assertSame([1, 2, 4], $analysis->source_evidence_indices);
        $this->assertSame([1, 4], array_column($analysis->detections, 'evidence_index'));
        $this->assertSame('synthetic class', $analysis->detections[0]['class_name']);
        $this->assertSame('2026-01-01T00:00:00+00:00', $analysis->analyzed_at->toIso8601String());
        Http::assertSentCount(3);
        Storage::disk('local')->assertExists($report->evidence_paths);
        $this->record('consistent_indices', $report, $replies);
    }

    public function test_deterministic_mismatch_is_terminal_in_database_queue_and_remains_private(): void
    {
        $report = $this->report(['a.jpg', 'b.png', 'c.webp']);
        $first = self::response('synthetic-private-model-a', '1');
        $second = self::response('synthetic-private-model-b', '1');
        Http::fake(['ai.example.test/*' => Http::sequence()->push($first)->push($second)->push($first)]);
        Log::spy();
        Queue::connection('database')->push(new AnalyzeReportEvidence($report->id), '', 'ai');

        $this->artisan('queue:work', [
            'connection' => 'database', '--queue' => 'ai', '--once' => true, '--sleep' => 0,
            '--timeout' => 150, '--tries' => 2,
        ])->assertSuccessful();

        Http::assertSentCount(2);
        $this->assertFailedAnalysis($report, 'analysis_model_mismatch');
        $this->assertDatabaseCount('jobs', 0);
        $this->assertDatabaseCount('failed_jobs', 0);
        Log::shouldHaveReceived('warning')->once()
            ->with('Report evidence analysis failed', ['reason' => 'analysis_model_mismatch']);
        Storage::disk('local')->assertExists($report->evidence_paths);
        $this->record('database_queue_mismatch', $report, [$first, $second, $first]);

        $admin = User::factory()->create();
        $admin->adminRoles()->attach(AdminRole::where('slug', 'disaster-officer')->value('id'));
        $this->actingAs($admin)->get(route('admin.reports.show', $report))
            ->assertOk()->assertSee('analysis_model_mismatch')->assertDontSee('synthetic-private-model');
        $this->patch(route('admin.reports.ai-verification', $report), ['verification_status' => 'verified'])
            ->assertConflict();

        Sanctum::actingAs($report->user, ['mobile']);
        $public = $this->getJson('/api/reports')->assertOk()
            ->assertJsonMissingPath('data.0.ai_analysis')
            ->assertDontSee('analysis_model_mismatch')->assertDontSee('synthetic-private-model');
    }

    public function test_late_mismatch_does_not_replace_a_reconciled_terminal_result(): void
    {
        $report = $this->report(['a.jpg', 'b.png', 'c.webp', 'd.jpeg']);
        $first = self::response('fixture', 'v1');
        $different = self::response('fixture', 'v2');
        $calls = 0;
        Http::fake(function () use (&$calls, $first, $different) {
            if (++$calls === 3) {
                $this->travel(11)->minutes();
                $this->assertSame(1, ReportAiAnalysis::reconcileInterrupted());

                return Http::response($different);
            }

            return Http::response($first);
        });

        (new AnalyzeReportEvidence($report->id))->handle(app(YoloReportAnalysisService::class));
        Http::assertSentCount(3);
        $this->assertFailedAnalysis($report, 'analysis_worker_interrupted');
        $this->record('late_mismatch', $report, [$first, $first, $different, $first]);
    }

    private static function response(string $name, string $version): array
    {
        return [
            'model' => ['name' => $name, 'version' => $version],
            'detections' => [[
                'class_name' => 'synthetic class', 'confidence' => 0.8,
                'bbox' => ['x' => 0.1, 'y' => 0.1, 'width' => 0.2, 'height' => 0.2],
            ]],
        ];
    }

    private function report(array $paths): DisasterReport
    {
        foreach ($paths as $path) {
            Storage::disk('local')->put($path, 'synthetic evidence bytes');
        }
        $report = DisasterReport::create([
            'user_id' => User::factory()->create()->id,
            'title' => 'Synthetic report',
            'latitude' => -1,
            'longitude' => 100,
            'event_type' => 'banjir',
            'occurred_at' => now(),
            'damage_level' => 'ringan',
            'description' => 'Synthetic fixture',
            'evidence_paths' => $paths,
        ]);
        $report->aiAnalysis()->create();

        return $report;
    }

    private function assertFailedAnalysis(DisasterReport $report, string $code): void
    {
        $analysis = $report->aiAnalysis()->sole();
        $this->assertSame('failed', $analysis->status);
        $this->assertSame($code, $analysis->error_code);
        $this->assertSame('pending', $analysis->verification_status);
        $this->assertNull($analysis->model_name);
        $this->assertNull($analysis->model_version);
        $this->assertNull($analysis->detections);
        $this->assertNull($analysis->source_evidence_indices);
        $this->assertNotNull($analysis->analyzed_at);
    }

    private function record(string $case, DisasterReport $report, array $responses): void
    {
        if ($path = getenv('IMP_PROVENANCE_EVIDENCE')) {
            $analysis = $report->aiAnalysis()->sole();
            $row = $analysis->only(['status', 'error_code', 'model_name', 'model_version',
                'detections', 'source_evidence_indices', 'started_at', 'analyzed_at', 'verification_status']);
            file_put_contents($path, json_encode([
                'fixture' => $case,
                'provider_calls' => Http::recorded()->count(),
                'synthetic_responses' => $responses,
                'stored' => $row,
            ], JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE)."\n", FILE_APPEND | LOCK_EX);
        }
    }
}
