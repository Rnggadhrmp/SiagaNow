<?php

namespace Tests\Feature;

use App\Models\FloodAlertEvent;
use App\Models\FloodAlertEventRead;
use App\Models\User;
use App\Services\FloodNotificationCenter;
use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class NotificationReadSemanticsTest extends TestCase
{
    use RefreshDatabase;

    public function test_safe_requests_leave_notification_reads_unchanged(): void
    {
        $user = User::factory()->create();
        $get = $this->event();
        $head = $this->event();
        $this->actingAs($user);

        $measurements = [];
        foreach ([
            ['GET', '/notifications', 'index'],
            ['GET', '/notifications/'.$get->id, 'first_detail'],
            ['GET', '/notifications/'.$get->id, 'repeat_detail'],
            ['HEAD', '/notifications/'.$head->id, 'first_head'],
            ['HEAD', '/notifications/'.$head->id, 'repeat_head'],
        ] as [$method, $url, $label]) {
            $before = $this->state($user);
            DB::enableQueryLog();
            DB::flushQueryLog();
            $response = $this->call($method, $url)->assertOk();
            $queries = array_column(DB::getQueryLog(), 'query');
            DB::disableQueryLog();
            $after = $this->state($user);
            $record = [
                'fixture'=>$label, 'method'=>$method, 'status'=>$response->getStatusCode(),
                'body_bytes'=>strlen($response->getContent()),
                'before'=>$before, 'after'=>$after,
                'read_table_mutations'=>array_values(array_filter($queries,
                    fn (string $sql) => preg_match('/^(insert|update|delete)\b.*flood_alert_event_reads/i', $sql))),
            ];
            $measurements[] = $record;
            $this->record($record);
        }

        $this->assertSame('', $response->getContent());
        foreach ($measurements as $record) {
            $this->assertSame(['rows'=>0,'unread'=>2], $record['after'], $record['fixture']);
            $this->assertSame([], $record['read_table_mutations']);
        }
        $this->assertDatabaseCount('flood_alert_event_reads', 0);
    }

    public function test_web_post_uses_session_identity_and_preserves_first_timestamp_across_web_and_api(): void
    {
        $event = $this->event();
        $user = User::factory()->create();
        $other = User::factory()->create();
        $this->travelTo(now()->startOfSecond());
        $readAt = now()->format('Y-m-d H:i:s');
        $detail = route('notifications.show', $event->id);
        $post = route('notifications.read', $event->id);
        $this->actingAs($user)->get($detail)->assertOk()->assertSee('Belum dibaca')->assertSee($post)
            ->assertSee('name="_token"', false)->assertSee('Tandai sudah dibaca');
        $this->assertSame(['rows'=>0,'unread'=>1], $this->state($user));

        $response = $this->post($post, ['user_id'=>$other->id])->assertStatus(303)->assertRedirect($detail);
        $this->record(['fixture'=>'explicit_web_post','status'=>$response->getStatusCode(), 'after'=>$this->state($user),
            'other'=>$this->state($other), 'read_at'=>$event->reads()->firstOrFail()->read_at->toDateTimeString()]);
        $this->assertSame(['rows'=>1,'unread'=>0], $this->state($user));
        $this->assertSame(['rows'=>0,'unread'=>1], $this->state($other));
        $this->assertDatabaseHas('flood_alert_event_reads', ['flood_alert_event_id'=>$event->id,'user_id'=>$user->id,'read_at'=>$readAt]);

        $this->travel(1)->minutes();
        $this->post($post)->assertStatus(303)->assertRedirect($detail);
        $this->get($detail)->assertOk()->assertSee('Sudah dibaca')->assertDontSee('Tandai sudah dibaca');
        $this->head($detail)->assertOk();
        Sanctum::actingAs($user, ['mobile']);
        $this->postJson('/api/flood-notifications/'.$event->id.'/read')->assertOk()
            ->assertExactJson(['event_id'=>$event->id,'is_read'=>true]);
        $this->getJson('/api/flood-notifications')->assertOk()->assertJsonPath('unread_count', 0)
            ->assertJsonPath('data.0.is_read', true);
        $this->assertDatabaseHas('flood_alert_event_reads', ['flood_alert_event_id'=>$event->id,'user_id'=>$user->id,'read_at'=>$readAt]);
        $this->assertDatabaseCount('flood_alert_event_reads', 1);
    }

    public function test_web_post_runs_actual_csrf_token_validation(): void
    {
        $event = $this->event();
        $user = User::factory()->create();
        $this->app->instance(PreventRequestForgery::class, new class($this->app, $this->app['encrypter']) extends PreventRequestForgery {
            protected function runningUnitTests(): bool
            {
                return false;
            }
        });
        $this->actingAs($user)->withSession(['_token'=>'synthetic-session-token']);
        $url = route('notifications.read', $event->id);
        foreach ([['no_token', [], 419], ['wrong_token', ['_token'=>'wrong'], 419],
            ['valid_token', ['_token'=>'synthetic-session-token'], 303]] as [$fixture, $payload, $status]) {
            $before = $this->state($user);
            $response = $this->post($url, $payload)->assertStatus($status);
            $after = $this->state($user);
            $this->record(['fixture'=>$fixture,'method'=>'POST','status'=>$response->getStatusCode(),'before'=>$before,'after'=>$after]);
            $this->assertSame($status === 419 ? ['rows'=>0,'unread'=>1] : ['rows'=>1,'unread'=>0], $after);
        }
    }

    public function test_unauthorized_or_ineligible_mutations_do_not_change_read_rows(): void
    {
        $event = $this->event();
        $unsupported = $this->event('unsupported_fixture');
        $url = '/notifications/'.$event->id.'/read';
        $api = '/api/flood-notifications/'.$event->id.'/read';
        $this->post($url)->assertRedirect(route('login'));
        $this->postJson($api)->assertUnauthorized();
        $disabled = User::factory()->create(['account_status'=>'inactive']);
        $this->actingAs($disabled)->post($url)->assertForbidden();
        $active = User::factory()->create();
        $this->actingAs($active)->post('/notifications/not-a-uuid/read')->assertNotFound();
        $this->post(route('notifications.read', $unsupported->id))->assertNotFound();
        $this->get($url)->assertMethodNotAllowed();
        $this->head($url)->assertMethodNotAllowed();
        $this->get(route('notifications.show', $unsupported->id))->assertNotFound();
        $this->assertSame(['rows'=>0,'unread'=>1],$this->state($active));
        $this->assertDatabaseCount('flood_alert_event_reads', 0);
    }

    private function event(string $source = 'admin_manual_simulation'): FloodAlertEvent
    {
        return FloodAlertEvent::create([
            'id'=>(string) Str::uuid(), 'source'=>$source, 'location'=>'Lokasi sintetis',
            'previous_status'=>'unknown', 'status'=>'warning', 'observed_at'=>now(),
            'delivery_status'=>'not_required',
        ]);
    }

    private function state(User $user): array
    {
        return ['rows'=>FloodAlertEventRead::where('user_id',$user->id)->count(),
            'unread'=>app(FloodNotificationCenter::class)->unreadCount($user)];
    }

    private function record(array $data): void
    {
        if ($path = getenv('IMP_NOTIFICATION_EVIDENCE')) {
            file_put_contents($path, json_encode($data)."\n", FILE_APPEND | LOCK_EX);
        }
    }
}
