<?php

namespace Tests\Feature;

use App\Models\DisasterReport;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class ReportInboxTest extends TestCase
{
    use RefreshDatabase;

    public function test_private_category_detail_and_read_are_scoped_to_owner_across_clients(): void
    {
        $owner = User::factory()->create();
        $other = User::factory()->create();
        $report = DisasterReport::create([
            'user_id' => $owner->id, 'title' => 'Contoh privat', 'latitude' => 0, 'longitude' => 0,
            'occurred_at' => now(), 'event_type' => 'Banjir', 'damage_level' => 'Rendah',
            'description' => 'Isi privat', 'status' => 'verified',
        ]);
        $table = DB::table('report_status_notifications');
        foreach (range(1, 31) as $index) {
            $id = $table->insertGetId(['user_id' => $owner->id, 'disaster_report_id' => $report->id,
                'created_at' => now(), 'status' => 'verified']);
        }
        $list = '/notifications?category=reports';
        $read = "/notifications/reports/$id/read";
        $this->actingAs($other)->get($list)->assertOk()->assertDontSee('telah diverifikasi');
        $this->post($read)->assertNotFound();
        $this->get("/report/status/$report->id")->assertNotFound();
        $this->actingAs($owner)->get($list)->assertOk()->assertSee('Laporan saya (31)')
            ->assertSee('category=reports&amp;page=2', false);
        $this->get("/report/status/$report->id")->assertOk()->assertSee('Isi privat');
        $this->post($read)->assertStatus(303);
        $this->post($read)->assertStatus(303);
        Sanctum::actingAs($owner, ['mobile']);
        $this->getJson("/api/reports/$report->id")->assertOk()->assertJsonPath('data.title', 'Contoh privat')
            ->assertJsonMissingPath('data.evidence_paths')->assertJsonMissingPath('data.user_id');
        $this->getJson('/api/user')->assertJsonPath('data.unread_count', 30);
        $page = $this->getJson('/api/report-notifications')->assertJsonPath('unread_count', 30)->assertJsonCount(30, 'data');
        $this->assertStringEndsWith('Z', $page->json('data.0.created_at'));
        $this->getJson('/api/report-notifications?cursor='.$page->json('next_cursor'))->assertJsonCount(1, 'data');
        $this->getJson('/api/report-notifications?cursor=invalid')->assertUnprocessable();
        Sanctum::actingAs($other, ['mobile']);
        $this->getJson("/api/reports/$report->id")->assertNotFound();
    }
}
