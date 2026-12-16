<?php

namespace Tests\Feature;

use App\Models\AdminRole;
use App\Models\DisasterReport;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Laravel\Sanctum\Sanctum;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class ReportEventTimeTest extends TestCase
{
    use RefreshDatabase;

    #[DataProvider('supportedTimes')]
    public function test_explicit_event_time_round_trips_as_utc(string $applicationZone, string $date, string $time, string $offset, string $utc): void
    {
        $this->inApplicationTimezone($applicationZone);
        Sanctum::actingAs(User::factory()->create(), ['mobile']);
        $payload = $this->payload(['event_date'=>$date,'event_time'=>$time,'event_utc_offset'=>$offset]);
        $post = $this->postJson('/api/reports',$payload)->assertCreated();
        $id = $post->json('data.id');
        $stored = DB::table('disaster_reports')->where('id',$id)->value('occurred_at');
        $history = $this->getJson('/api/reports?per_page=1')->assertOk();
        $actual = $history->json('data.0.occurred_at');
        $this->record([
            'fixture'=>$offset.'_'.$date.'T'.$time.'_'.$applicationZone,
            'application_timezone'=>$applicationZone,
            'request'=>array_intersect_key($payload,array_flip(['event_date','event_time','event_utc_offset'])),
            'post_http'=>$post->getStatusCode(),'history_http'=>$history->getStatusCode(),
            'stored'=>$stored,'serialized'=>$actual,'expected_utc'=>$utc,
        ]);

        $this->assertSame($utc,$stored);
        $history->assertJsonPath('data.0.id',$id)->assertJsonPath('data.0.occurred_at',$this->iso($utc))
            ->assertJsonPath('data.0.injured',null)->assertJsonPath('data.0.deceased',0);
    }

    public static function supportedTimes(): array
    {
        return [
            'WIB under UTC'=>['UTC','2026-01-15','09:00','+07:00','2026-01-15 02:00:00'],
            'WITA under Jakarta default'=>['Asia/Jakarta','2026-01-15','09:00','+08:00','2026-01-15 01:00:00'],
            'WIT under New York default'=>['America/New_York','2026-01-15','09:00','+09:00','2026-01-15 00:00:00'],
            'WIT midnight year boundary'=>['UTC','2026-01-01','00:00','+09:00','2025-12-31 15:00:00'],
            'WIB leap-day midnight'=>['UTC','2028-02-29','00:05','+07:00','2028-02-28 17:05:00'],
            'negative offset next day'=>['Asia/Makassar','2026-01-15','23:55','-03:30','2026-01-16 03:25:00'],
            'first supported UTC minute'=>['UTC','1970-01-01','07:01','+07:00','1970-01-01 00:01:00'],
            'last supported UTC minute'=>['UTC','2038-01-19','12:14','+09:00','2038-01-19 03:14:00'],
        ];
    }

    #[DataProvider('invalidTimes')]
    public function test_invalid_or_conflicting_time_information_is_rejected(array $changes, string $field): void
    {
        Sanctum::actingAs(User::factory()->create(), ['mobile']);
        $payload = $this->payload(array_replace(['event_utc_offset'=>'+07:00'],$changes));
        $post = $this->postJson('/api/reports',$payload)->assertUnprocessable()->assertJsonValidationErrors($field);
        $this->assertDatabaseCount('disaster_reports',0);
        $this->assertDatabaseCount('report_ai_analyses',0);
        $this->record([
            'fixture'=>'invalid_'.$field,'request'=>array_intersect_key($payload,
                array_flip(['event_date','event_time','event_utc_offset','event_timezone'])),
            'post_http'=>$post->getStatusCode(),'error_fields'=>array_keys($post->json('errors')),
            'stored'=>null,'serialized'=>null,
        ]);
    }

    public static function invalidTimes(): array
    {
        return [
            'non-leap day'=>[['event_date'=>'2026-02-29'],'event_date'],
            'calendar rollover'=>[['event_date'=>'2026-04-31'],'event_date'],
            'year zero'=>[['event_date'=>'0000-01-01'],'event_date'],
            'hour rollover'=>[['event_time'=>'24:00'],'event_time'],
            'minute rollover'=>[['event_time'=>'12:60'],'event_time'],
            'embedded offset'=>[['event_time'=>'09:00+08:00'],'event_time'],
            'unexpected seconds'=>[['event_time'=>'09:00:20'],'event_time'],
            'not an offset'=>[['event_utc_offset'=>'Asia/Makassar'],'event_utc_offset'],
            'outside offset range'=>[['event_utc_offset'=>'+14:01'],'event_utc_offset'],
            'no literal offset'=>[['event_utc_offset'=>null],'event_utc_offset'],
            'unknown offset'=>[['event_utc_offset'=>'-00:00'],'event_utc_offset'],
            'contradictory second field'=>[['event_timezone'=>'Asia/Jayapura'],'event_timezone'],
            'UTC epoch zero'=>[['event_date'=>'1970-01-01','event_time'=>'07:00'],'event_date'],
            'beyond last supported UTC minute'=>[['event_date'=>'2038-01-19','event_time'=>'10:15'],'event_date'],
        ];
    }

    public function test_legacy_omission_preserves_the_established_utc_fallback_not_the_application_default(): void
    {
        $this->inApplicationTimezone('Asia/Makassar');
        Sanctum::actingAs(User::factory()->create(), ['mobile']);
        $post = $this->postJson('/api/reports',$this->payload())->assertCreated();
        $id = $post->json('data.id');
        $raw = DB::table('disaster_reports')->where('id',$id)->value('occurred_at');
        $history = $this->getJson('/api/reports')->assertOk();
        $this->record(['fixture'=>'legacy_omitted','request'=>['event_date'=>'2026-01-15','event_time'=>'09:00'],
            'application_timezone'=>'Asia/Makassar','post_http'=>201,'stored'=>$raw,
            'serialized'=>$history->json('data.0.occurred_at')]);
        $this->assertSame('2026-01-15 09:00:00',$raw);
        $history->assertJsonPath('data.0.occurred_at','2026-01-15T09:00:00.000000Z');
    }

    public function test_web_and_api_use_same_utc_instant_and_web_and_admin_render_it_explicitly(): void
    {
        config(['services.yolo_reports.enabled'=>false]);
        $this->inApplicationTimezone('Asia/Jayapura');
        $user = User::factory()->create();
        $payload = $this->payload(['event_date'=>'2026-01-01','event_time'=>'00:15','event_utc_offset'=>'+08:00']);
        $this->actingAs($user)->get('/report')->assertOk()->assertSee('name="event_utc_offset"',false)
            ->assertSee('WIB (UTC+07:00)')->assertSee('WITA (UTC+08:00)')->assertSee('WIT (UTC+09:00)');
        $web = $this->postJson('/report',$payload)->assertCreated()
            ->assertJsonMissingPath('data.ai_analysis');
        Sanctum::actingAs($user, ['mobile']);
        $api = $this->postJson('/api/reports',$payload)->assertCreated()
            ->assertJsonMissingPath('data.ai_analysis');
        $raw = DB::table('disaster_reports')->whereIn('id',[$web->json('data.id'),$api->json('data.id')])
            ->orderBy('id')->pluck('occurred_at')->all();
        $this->assertSame(['2025-12-31 16:15:00','2025-12-31 16:15:00'],$raw);

        $this->actingAs($user,'web')->get('/report/status')->assertOk()
            ->assertSee('31 Dec 2025, 16:15 UTC')->assertSee('datetime="2025-12-31T16:15:00+00:00"',false);
        $admin = User::factory()->create();
        $admin->adminRoles()->attach(AdminRole::where('slug','super-admin')->sole()->id);
        $this->actingAs($admin,'web')->get('/admin/reports/'.$web->json('data.id'))->assertOk()
            ->assertSee('Waktu kejadian')->assertSee('31 Dec 2025, 16:15 UTC')->assertSee('Dikirim');
        $this->record(['fixture'=>'web_api_equivalence','post_http'=>201,'stored'=>$raw[0],
            'request'=>['event_date'=>'2026-01-01','event_time'=>'00:15','event_utc_offset'=>'+08:00'],
            'admin_and_web_display'=>'31 Dec 2025, 16:15 UTC']);
    }

    public function test_history_and_unrelated_status_update_do_not_rewrite_historical_occurrence(): void
    {
        $this->inApplicationTimezone('America/New_York');
        $user = User::factory()->create();
        $id = DB::table('disaster_reports')->insertGetId([
            'user_id'=>$user->id,'title'=>'Riwayat sintetis','latitude'=>0,'longitude'=>100,
            'occurred_at'=>'2021-10-10 09:30:00','created_at'=>'2021-10-10 12:00:00',
            'event_type'=>'Banjir','damage_level'=>'Rendah','description'=>'Keterangan sintetis',
            'status'=>'submitted',
        ]);
        Sanctum::actingAs($user, ['mobile']);
        $history = $this->getJson('/api/reports')->assertOk()
            ->assertJsonPath('data.0.occurred_at','2021-10-10T09:30:00.000000Z');
        $report = DisasterReport::findOrFail($id);
        $this->assertSame('2021-10-10 09:30:00',$report->occurred_at->format('Y-m-d H:i:s'));
        $report->update(['status'=>'under_review']);
        $row = DB::table('disaster_reports')->where('id',$id)->first();
        $this->assertSame('2021-10-10 09:30:00',$row->occurred_at);
        $this->assertSame('2021-10-10 12:00:00',$row->created_at);
        $this->record(['fixture'=>'historical_preserved','stored'=>$row->occurred_at,
            'serialized'=>$history->json('data.0.occurred_at'),'created_at'=>$row->created_at]);
    }

    private function inApplicationTimezone(string $zone): void
    {
        $original = date_default_timezone_get();
        $this->beforeApplicationDestroyed(fn () => date_default_timezone_set($original));
        config(['app.timezone'=>$zone]);
        date_default_timezone_set($zone);
    }

    private function payload(array $override = []): array
    {
        return array_replace([
            'title'=>'Laporan waktu sintetis', 'latitude'=>0, 'longitude'=>100, 'event_type'=>'Banjir',
            'event_date'=>'2026-01-15', 'event_time'=>'09:00', 'damage_level'=>'Rendah',
            'description'=>'Keterangan sintetis.', 'deceased'=>0,
        ],$override);
    }

    private function iso(string $utc): string
    {
        return str_replace(' ','T',$utc).'.000000Z';
    }

    private function record(array $data): void
    {
        if ($path = getenv('IMP_REPORT_TIME_EVIDENCE')) {
            file_put_contents($path,json_encode($data)."\n",FILE_APPEND | LOCK_EX);
        }
    }
}
