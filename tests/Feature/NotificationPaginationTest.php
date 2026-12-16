<?php

namespace Tests\Feature;

use App\Models\AiCameraSource;
use App\Models\AiDetection;
use App\Models\FloodAlertEvent;
use App\Models\FloodAlertEventRead;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class NotificationPaginationTest extends TestCase
{
    use RefreshDatabase;

    public function test_legacy_entry_point_exposes_navigation_for_150_unread_events(): void
    {
        $this->seedEvents(150);
        Sanctum::actingAs(User::factory()->create(), ['mobile']);

        $response = $this->measureApi('/api/flood-notifications', 'legacy_150');
        $response->assertOk()->assertJsonCount(100, 'data')->assertJsonPath('unread_count', 150)
            ->assertJsonPath('data_type', 'database')->assertJsonPath('has_more', true);
        $cursor = $response->json('next_cursor');
        $this->assertIsString($cursor);
        $this->measureApi('/api/flood-notifications?'.http_build_query(['cursor'=>$cursor]), 'legacy_150_final')
            ->assertOk()->assertJsonCount(50, 'data')->assertJsonPath('unread_count', 150)
            ->assertJsonPath('has_more', false)->assertJsonPath('next_cursor', null);
    }

    public function test_equal_timestamps_traverse_all_eligible_events_with_constant_query_count(): void
    {
        $camera = AiCameraSource::create(['name'=>'Kamera sintetis','location'=>'Lokasi sintetis']);
        $expected = $this->seedEvents(450);
        $this->seedEvents(30, 'yolo_webcam');
        $this->seedEvents(270, 'ai_webcam');
        for ($i = 0; $i < 30; $i++) {
            $detection = AiDetection::create([
                'camera_source_id'=>$camera->id, 'risk_status'=>'warning', 'is_simulation'=>true,
            ]);
            $this->seedEvents(1, 'ai_webcam', detection: $detection->id);
        }
        $this->seedEvents(12, 'unsupported_fixture');
        rsort($expected, SORT_STRING);
        Sanctum::actingAs(User::factory()->create(), ['mobile']);
        $visited = [];
        $cursor = null;
        for ($i = 1; $i <= 15; $i++) {
            $query = http_build_query(['per_page'=>30, 'cursor'=>$cursor]);
            $page = $this->measureApi('/api/flood-notifications?'.$query, 'traversal_450_'.$i)
                ->assertOk()->assertJsonCount(30, 'data')->assertJsonPath('unread_count', 450)
                ->assertJsonPath('has_more', $i < 15);
            $visited = array_merge($visited, array_column($page->json('data'), 'event_id'));
            $cursor = $page->json('next_cursor');
        }
        $this->assertNull($cursor);
        $this->assertSame($expected, $visited);
        $this->assertDatabaseCount('flood_alert_event_reads', 0);
    }

    public function test_empty_single_and_exact_page_boundaries(): void
    {
        Sanctum::actingAs(User::factory()->create(), ['mobile']);
        $this->measureApi('/api/flood-notifications?per_page=30', 'empty')
            ->assertOk()->assertJsonCount(0, 'data')->assertJsonPath('unread_count', 0)
            ->assertJsonPath('next_cursor', null)->assertJsonPath('previous_cursor', null);
        $this->seedEvents(1);
        $this->measureApi('/api/flood-notifications?per_page=30', 'single')
            ->assertOk()->assertJsonCount(1, 'data')->assertJsonPath('has_more', false);
        $this->seedEvents(29);
        $this->measureApi('/api/flood-notifications?per_page=30', 'boundary_30')
            ->assertOk()->assertJsonCount(30, 'data')->assertJsonPath('has_more', false);
    }

    public function test_nullable_legacy_timestamp_sorts_last_in_a_synthetic_sqlite_projection(): void
    {
        if (DB::connection()->getDriverName() !== 'sqlite') {
            $this->markTestSkipped('Synthetic temporary SQLite projection only.');
        }

        [$dated, $undated] = $this->seedEvents(2);
        DB::statement('CREATE TEMP TABLE flood_alert_events AS SELECT * FROM main.flood_alert_events');
        try {
            DB::table('flood_alert_events')->where('id', $undated)->update(['observed_at'=>null]);
            Sanctum::actingAs(User::factory()->create(), ['mobile']);
            $first = $this->getJson('/api/flood-notifications?per_page=1')->assertOk()
                ->assertJsonPath('data.0.event_id',$dated)->assertJsonPath('unread_count',2);
            $url = '/api/flood-notifications?'.http_build_query(['per_page'=>1,'cursor'=>$first->json('next_cursor')]);
            $this->measureApi($url,'undated_final')->assertOk()->assertJsonPath('data.0.event_id',$undated)
                ->assertJsonPath('data.0.observed_at',null)->assertJsonPath('has_more',false);
        } finally {
            DB::statement('DROP TABLE temp.flood_alert_events');
        }
    }

    public function test_invalid_pagination_is_rejected_before_notification_lookup(): void
    {
        Sanctum::actingAs(User::factory()->create(), ['mobile']);
        $badCursor = new \Illuminate\Pagination\Cursor(['notification_order_at'=>'nonsense','id'=>(string) Str::uuid()]);
        foreach (['cursor=bad', 'cursor=', 'cursor%5B%5D=a', 'cursor='.str_repeat('a',257), 'cursor='.$badCursor->encode(),
            'per_page=0','per_page=101','per_page=2.5','per_page%5B%5D=2'] as $index => $query) {
            $this->measureApi('/api/flood-notifications?'.$query, 'invalid_'.$index)
                ->assertUnprocessable()->assertJsonValidationErrors([str_starts_with($query,'cursor') ? 'cursor' : 'per_page']);
        }
        $this->assertDatabaseCount('flood_alert_event_reads', 0);
    }

    public function test_new_event_and_explicit_read_do_not_shift_a_forward_cursor(): void
    {
        $ids = $this->seedEvents(3);
        rsort($ids, SORT_STRING);
        $first = User::factory()->create();
        $second = User::factory()->create();
        Sanctum::actingAs($first, ['mobile']);
        $page = $this->getJson('/api/flood-notifications?per_page=1')->assertOk()
            ->assertJsonPath('data.0.event_id',$ids[0])->assertJsonPath('unread_count',3);
        $cursor = $page->json('next_cursor');
        $url = '/api/flood-notifications?'.http_build_query(['per_page'=>1,'cursor'=>$cursor]);
        $new = $this->seedEvents(1, at: '2026-01-02 00:00:00')[0];
        $path = '/api/flood-notifications/'.$ids[1].'/read';
        $this->postJson($path)->assertOk();
        $at = FloodAlertEventRead::sole()->read_at;
        $this->travel(1)->minutes();
        $this->postJson($path)->assertOk();
        $this->assertEquals($at, FloodAlertEventRead::sole()->read_at);
        $this->measureApi($url,'changed_history')->assertOk()->assertJsonPath('data.0.event_id',$ids[1])
            ->assertJsonPath('data.0.is_read',true)->assertJsonPath('unread_count',3);
        Sanctum::actingAs($second,['mobile']);
        $this->getJson($url)->assertOk()->assertJsonPath('data.0.event_id',$ids[1])
            ->assertJsonPath('data.0.is_read',false)->assertJsonPath('unread_count',4);
        $this->getJson('/api/flood-notifications?per_page=1')->assertOk()->assertJsonPath('data.0.event_id',$new);
    }

    public function test_web_navigation_beyond_100_and_post_preserve_context(): void
    {
        $ids = $this->seedEvents(150);
        rsort($ids, SORT_STRING);
        $user = User::factory()->create();
        $this->actingAs($user);

        // 150 events at 6 per page = 25 numbered pages; verify page 1, page 2, page 21 (beyond 100), and page 25.
        foreach ([1, 2, 21, 25] as $pageNum) {
            $url = $pageNum === 1
                ? route('notifications.index')
                : route('notifications.index', ['page' => $pageNum]);

            $view = $this->get($url)->assertOk();
            $this->assertCount(6, $view->viewData('events'));
            $this->assertSame(150, $view->viewData('unreadCount'));
            $this->assertSame($ids[($pageNum - 1) * 6], $view->viewData('events')->first()['id']);
            $view->assertSee('aria-current="page"', false);

            if ($pageNum > 1) {
                $view->assertSee('Sebelumnya')->assertSee('rel="prev"', false);
            }
            if ($pageNum < 25) {
                $view->assertSee('Berikutnya')->assertSee('rel="next"', false);
            } else {
                $view->assertDontSee('rel="next"', false);
            }
        }

        $lastUrl = route('notifications.index', ['page' => 25]);
        $this->head($lastUrl)->assertOk();
        $this->assertDatabaseCount('flood_alert_event_reads', 0);

        $args = ['event' => $ids[144], 'page' => 25];
        $detail = route('notifications.show', $args);
        $this->get($detail)->assertOk()->assertSee($lastUrl)->assertSee('Tandai sudah dibaca');
        $this->post(route('notifications.read', $args))->assertStatus(303)->assertRedirect($detail);

        $after = $this->get($lastUrl)->assertOk();
        $this->assertSame(149, $after->viewData('unreadCount'));
        $this->assertTrue($after->viewData('events')->first()['is_read']);
        $this->assertDatabaseCount('flood_alert_event_reads', 1);
        $this->record(['fixture' => 'web_150', 'pages' => 25, 'size' => 6, 'slot_after_cap' => 145, 'final_unread' => 149]);
    }

    private function seedEvents(int $count, string $source = 'admin_manual_simulation', ?string $at = null, ?int $detection = null): array
    {
        $ids = [];
        $rows = [];
        for ($i = 0; $i < $count; $i++) {
            $id = (string) Str::uuid();
            $ids[] = $id;
            $rows[] = [
                'id'=>$id, 'source'=>$source, 'location'=>'Lokasi sintetis',
                'previous_status'=>'unknown', 'status'=>'warning', 'observed_at'=>$at ?? '2026-01-01 00:00:00',
                'delivery_status'=>'not_required', 'detection_id'=>$detection,
            ];
        }
        foreach (array_chunk($rows, 80) as $chunk) {
            FloodAlertEvent::insert($chunk);
        }

        return $ids;
    }

    private function measureApi(string $url, string $label): \Illuminate\Testing\TestResponse
    {
        DB::enableQueryLog();
        DB::flushQueryLog();
        $response = $this->getJson($url);
        $queries = array_column(DB::getQueryLog(), 'query');
        DB::disableQueryLog();
        $body = $response->json();
        if ($response->isSuccessful()) {
            $this->assertLessThanOrEqual(3, count($queries));
        } elseif ($response->getStatusCode() === 422) {
            $this->assertSame([], $queries);
        }
        $this->record([
            'fixture'=>$label, 'http'=>$response->getStatusCode(), 'sql_count'=>count($queries), 'sql'=>$queries,
            'visible'=>count($body['data'] ?? []), 'unread_count'=>$body['unread_count'] ?? null,
            'ids'=>array_column($body['data'] ?? [], 'event_id'),
            'response'=>array_replace($body, isset($body['data']) ? ['data'=>array_slice($body['data'],0,1)] : []),
            'data_excerpt'=>true,
        ]);

        return $response;
    }

    private function record(array $data): void
    {
        if ($path = getenv('IMP_PAGINATION_EVIDENCE')) {
            file_put_contents($path, json_encode($data)."\n", FILE_APPEND | LOCK_EX);
        }
    }
}
