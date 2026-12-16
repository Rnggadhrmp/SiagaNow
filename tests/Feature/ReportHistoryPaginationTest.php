<?php

namespace Tests\Feature;

use App\Models\DisasterReport;
use App\Models\User;
use App\Services\YoloReportAnalysisService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Pagination\Cursor;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Testing\TestResponse;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class ReportHistoryPaginationTest extends TestCase
{
    use RefreshDatabase;

    public function test_default_history_exposes_continuation_after_fifty_of_120_owned_reports(): void
    {
        $owner = User::factory()->create();
        $other = User::factory()->create();
        $owned = $this->seedReports($owner, 1, 120);
        $excluded = $this->seedReports($other, 121, 12, '2026-01-02 00:00:00');
        DisasterReport::findOrFail(120)->aiAnalysis()->create(['status'=>'pending','verification_status'=>'pending']);
        Sanctum::actingAs($owner, ['mobile']);

        $first = $this->measure('/api/reports', 'legacy_120', ['owned_ids'=>$owned,'other_ids'=>$excluded])
            ->assertOk()->assertJsonCount(50,'data')->assertJsonPath('message','Laporan akun berhasil dimuat.');
        $this->assertSame([],array_intersect($excluded,array_column($first->json('data'),'id')));
        $first->assertJsonPath('has_more',true)->assertJsonPath('previous_cursor',null);

        $visited = array_column($first->json('data'),'id');
        $cursor = $first->json('next_cursor');
        foreach ([50,20] as $size) {
            $page = $this->measure($this->url(cursor:$cursor), "traverse_120_{$size}")->assertOk()->assertJsonCount($size,'data');
            $visited = array_merge($visited,array_column($page->json('data'),'id'));
            $cursor = $page->json('next_cursor');
        }
        $this->assertNull($cursor);
        $this->assertSame(array_reverse($owned),$visited);
    }

    public function test_large_equal_timestamp_history_reuses_the_same_bounded_query_plan_shape(): void
    {
        $owner = User::factory()->create();
        $ids = $this->seedReports($owner, 1, 365);
        $other = User::factory()->create();
        $excluded = $this->seedReports($other, 366, 15);
        foreach ([1,100,200,300,365] as $id) {
            DisasterReport::findOrFail($id)->aiAnalysis()->create(['status'=>'pending','verification_status'=>'pending']);
        }
        Sanctum::actingAs($owner, ['mobile']);
        $cursor = null;
        $visited = [];
        foreach ([100,100,100,65] as $index => $size) {
            $page = $this->measure($this->url(100,$cursor),"large_".($index+1),['other_ids'=>$excluded])
                ->assertOk()->assertJsonCount($size,'data')->assertJsonPath('has_more',$index < 3);
            $visited = array_merge($visited,array_column($page->json('data'),'id'));
            $cursor = $page->json('next_cursor');
            if ($index === 1) {
                $this->getJson($this->url(100,$page->json('previous_cursor')))->assertOk()
                    ->assertJsonPath('data.0.id',365);
            }
        }
        $this->assertNull($cursor);
        $this->assertSame(array_reverse($ids),$visited);
    }

    public function test_empty_single_and_exact_fifty_boundary_keep_legacy_fields(): void
    {
        $owner = User::factory()->create();
        Sanctum::actingAs($owner, ['mobile']);
        $this->measure('/api/reports','empty')->assertOk()->assertExactJson([
            'data'=>[], 'message'=>'Belum ada laporan pada akun ini.',
            'next_cursor'=>null,'previous_cursor'=>null,'has_more'=>false,
        ]);
        $this->seedReports($owner, 1, 1);
        $this->measure('/api/reports','single')->assertOk()->assertJsonCount(1,'data')
            ->assertJsonPath('data.0.injured',null)->assertJsonPath('data.0.deceased',0)
            ->assertJsonMissingPath('data.0.ai_analysis')->assertJsonPath('has_more',false);
        $this->seedReports($owner, 2, 49);
        $this->measure('/api/reports','exact_50')->assertOk()->assertJsonCount(50,'data')
            ->assertJsonPath('has_more',false)->assertJsonPath('next_cursor',null);
    }

    public function test_service_configuration_and_recorded_analysis_are_independent(): void
    {
        $owner = User::factory()->create();
        $this->seedReports($owner, 1, 4);
        $states = [
            1 => ['status' => 'completed', 'error_code' => null],
            2 => ['status' => 'processing', 'error_code' => 'claim:internal'],
            3 => ['status' => 'pending', 'error_code' => null],
            4 => ['status' => 'failed', 'error_code' => 'yolo_service_not_configured'],
        ];
        foreach ($states as $id => $state) {
            DisasterReport::findOrFail($id)->aiAnalysis()->create($state + ['verification_status' => 'pending']);
        }
        Sanctum::actingAs($owner, ['mobile']);
        $configuration = $this->mock(YoloReportAnalysisService::class);
        $configuration->shouldNotReceive('isConfigured');
        $this->getJson('/api/reports')->assertOk()
            ->assertJsonMissingPath('ai_service')
            ->assertJsonMissingPath('data.0.ai_analysis')
            ->assertJsonMissingPath('data.1.ai_analysis')
            ->assertJsonMissingPath('data.2.ai_analysis')
            ->assertJsonMissingPath('data.3.ai_analysis')
            ->assertDontSee('claim:internal');
        $this->getJson('/api/reports')->assertOk()
            ->assertJsonMissingPath('ai_service')
            ->assertJsonMissingPath('data.3.ai_analysis');
    }

    public function test_history_uses_local_configuration_without_requesting_provider_health(): void
    {
        Http::fake();
        $owner = User::factory()->create();
        $other = User::factory()->create();
        $this->seedReports($owner, 1, 3);
        $this->seedReports($other, 4, 1);
        DisasterReport::findOrFail(1)->aiAnalysis()->create([
            'status' => 'completed', 'verification_status' => 'verified',
        ]);
        DisasterReport::findOrFail(2)->aiAnalysis()->create([
            'status' => 'failed', 'verification_status' => 'pending', 'error_code' => 'synthetic_internal_error',
        ]);
        DisasterReport::findOrFail(3)->aiAnalysis()->create([
            'status' => 'failed', 'verification_status' => 'pending', 'error_code' => 'yolo_service_error',
        ]);
        Sanctum::actingAs($owner, ['mobile']);

        config(['services.yolo_reports.enabled' => true, 'services.yolo_reports.url' => 'https://report.test', 'services.yolo_reports.token' => '']);
        $this->getJson('/api/reports')->assertOk()->assertJsonCount(3, 'data')
            ->assertJsonMissingPath('ai_service')
            ->assertJsonMissingPath('data.2.ai_analysis');

        config(['services.yolo_reports.token' => 'synthetic-fixture']);
        $this->getJson('/api/reports')->assertOk()->assertJsonCount(3, 'data')
            ->assertJsonMissingPath('ai_service')
            ->assertJsonMissingPath('data.0.ai_analysis')
            ->assertJsonMissingPath('data.1.ai_analysis.service_status')
            ->assertDontSee('synthetic_internal_error');
        Http::assertNothingSent();
    }

    public function test_newer_insert_status_change_and_nullable_creation_time_preserve_the_boundary(): void
    {
        $owner = User::factory()->create();
        $this->seedReports($owner, 1, 2);
        $this->seedReports($owner, 3, 1, null);
        Sanctum::actingAs($owner, ['mobile']);
        $first = $this->measure($this->url(1),'before_insert')->assertOk()->assertJsonPath('data.0.id',2);
        $this->seedReports($owner, 4, 1,'2026-01-02 00:00:00');
        DisasterReport::whereKey(1)->update([
            'status'=>'verified','injured'=>0,'deceased'=>null,
            'evidence_paths'=>json_encode(['private/synthetic.jpg']),
        ]);
        DisasterReport::findOrFail(1)->aiAnalysis()->create([
            'status'=>'completed', 'verification_status'=>'verified',
            'model_name'=>'synthetic model', 'detections'=>[['confidence'=>0.5]],
        ]);
        $next = $this->measure($this->url(1,$first->json('next_cursor')),'after_insert_status_change')
            ->assertOk()->assertJsonPath('data.0.id',1)->assertJsonPath('data.0.status','verified')
            ->assertJsonPath('data.0.injured',0)->assertJsonPath('data.0.deceased',null)
            ->assertJsonMissingPath('data.0.ai_analysis');
        $item = $next->json('data.0');
        $this->assertEqualsCanonicalizing([
            'id','title','latitude','longitude','occurred_at','event_type','injured','deceased','damage_level',
            'description','status','created_at',
        ],array_keys($item));
        $this->measure($this->url(1,$next->json('next_cursor')),'nullable_final')
            ->assertOk()->assertJsonPath('data.0.id',3)->assertJsonPath('data.0.created_at',null)
            ->assertJsonPath('has_more',false);
        $this->getJson($this->url(1))->assertOk()->assertJsonPath('data.0.id',4);
    }

    public function test_foreign_and_crafted_cursors_cannot_select_another_users_reports(): void
    {
        $owner = User::factory()->create();
        $other = User::factory()->create();
        $owned = $this->seedReports($owner, 1, 5);
        $excluded = $this->seedReports($other, 6, 3);
        Sanctum::actingAs($other, ['mobile']);
        $foreign = $this->getJson($this->url(1))->assertOk()->assertJsonPath('data.0.id',8)->json('next_cursor');
        Sanctum::actingAs($owner, ['mobile']);
        $crafted = (new Cursor(['report_order_at'=>'2026-01-01 00:00:00','id'=>6], false))->encode();

        $this->measure($this->url(100,$foreign).'&user_id='.$other->id,'foreign_cursor',[
            'owned_ids'=>$owned,'other_ids'=>$excluded,
        ])->assertOk()->assertJsonCount(5,'data')->assertJsonPath('data.0.id',5);
        $this->measure($this->url(100,$crafted).'&user_id='.$other->id,'crafted_cursor',[
            'owned_ids'=>$owned,'other_ids'=>$excluded,
        ])->assertOk()->assertJsonCount(0,'data');
    }

    public function test_malformed_cursor_and_page_size_are_rejected_without_loading_reports(): void
    {
        Sanctum::actingAs(User::factory()->create(), ['mobile']);
        $badDate = (new Cursor(['report_order_at'=>'2026-02-30 00:00:00','id'=>1]))->encode();
        $badId = (new Cursor(['report_order_at'=>'2026-01-01 00:00:00','id'=>'1']))->encode();
        foreach (['cursor=bad','cursor=','cursor%5B%5D=a','cursor='.str_repeat('a',257),'cursor='.$badDate,'cursor='.$badId,
            'per_page=0','per_page=101','per_page=2.5','per_page%5B%5D=2'] as $i => $query) {
            $this->measure('/api/reports?'.$query,"invalid_{$i}")
                ->assertUnprocessable()->assertJsonValidationErrors([str_starts_with($query,'cursor') ? 'cursor' : 'per_page']);
        }
    }

    public function test_paginated_get_and_head_are_read_only_and_keep_mobile_authentication(): void
    {
        $owner = User::factory()->create();
        $ids = $this->seedReports($owner,1,3);
        $this->getJson($this->url(1))->assertUnauthorized();
        Sanctum::actingAs($owner, ['non-mobile']);
        $this->getJson($this->url(1))->assertForbidden();
        Sanctum::actingAs(User::factory()->create(['account_status'=>'inactive']), ['mobile']);
        $this->getJson($this->url(1))->assertForbidden();
        Sanctum::actingAs($owner, ['mobile']);
        $cursor = $this->measure($this->url(1),'read_only_get')->assertOk()->json('next_cursor');
        $head = $this->measure($this->url(1,$cursor),'read_only_head',method:'HEAD')->assertOk();
        $this->assertSame('',$head->getContent());
        $this->assertSame($ids,DisasterReport::where('user_id',$owner->id)->orderBy('id')->pluck('id')->all());
    }

    private function seedReports(User $user, int $start, int $count, ?string $at = '2026-01-01 00:00:00'): array
    {
        $ids = range($start,$start + $count - 1);
        foreach (array_chunk($ids, 60) as $chunk) {
            DisasterReport::insert(array_map(fn (int $id) => [
                'id'=>$id, 'user_id'=>$user->id, 'title'=>"Laporan sintetis {$id}",
                'latitude'=>0, 'longitude'=>100, 'occurred_at'=>'2026-01-01 00:00:00',
                'event_type'=>'Banjir', 'injured'=>null, 'deceased'=>0,
                'damage_level'=>'Rendah', 'description'=>'Keterangan sintetis',
                'status'=>'submitted', 'created_at'=>$at,
            ], $chunk));
        }

        return $ids;
    }

    private function url(?int $perPage = null, ?string $cursor = null): string
    {
        return '/api/reports?'.http_build_query(['per_page'=>$perPage,'cursor'=>$cursor]);
    }

    private function measure(string $url, string $name, array $fixture = [], string $method = 'GET'): TestResponse
    {
        DB::enableQueryLog();
        DB::flushQueryLog();
        $response = $this->json($method,$url);
        $sql = array_column(DB::getQueryLog(),'query');
        DB::disableQueryLog();
        $body = $method === 'HEAD' ? [] : $response->json();
        $writes = array_values(array_filter($sql, fn ($query) => preg_match('/^(insert|update|delete)\b/i',$query)));
        if ($path = getenv('IMP_REPORT_PAGE_EVIDENCE')) {
            file_put_contents($path, json_encode([
                'fixture'=>$name,'method'=>$method,'http'=>$response->getStatusCode(),'sql_count'=>count($sql),'sql'=>$sql,
                'writes'=>$writes,'ids'=>array_column($body['data'] ?? [],'id'),'returned'=>count($body['data'] ?? []),
                'response'=>isset($body['data']) ? array_replace($body,['data'=>array_slice($body['data'],0,1)]) : $body,
                'data_excerpt'=>true,
            ] + $fixture)."\n",FILE_APPEND | LOCK_EX);
        }

        $this->assertSame([],$writes);
        if ($response->getStatusCode() === 200) {
            $this->assertLessThanOrEqual(2,count($sql));
        } elseif ($response->getStatusCode() === 422) {
            $this->assertSame([],$sql);
        }

        return $response;
    }
}
