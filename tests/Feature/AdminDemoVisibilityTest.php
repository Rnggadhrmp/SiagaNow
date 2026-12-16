<?php

namespace Tests\Feature;

use App\Models\AdminRole;
use App\Models\DisasterReport;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminDemoVisibilityTest extends TestCase
{
    use RefreshDatabase;

    public function test_owner_history_labels_current_statuses_and_keeps_other_records_private(): void
    {
        $this->withoutVite();
        $owner = User::factory()->create();
        $other = User::factory()->create();
        $report = static fn (User $user, string $title, string $status) => DisasterReport::create([
            'user_id' => $user->id, 'title' => $title, 'latitude' => 0, 'longitude' => 0,
            'occurred_at' => '2026-12-01 00:00:00', 'event_type' => 'Banjir', 'damage_level' => 'Rendah',
            'description' => 'Data sintetis', 'status' => $status,
            'injured' => null, 'deceased' => 0,
        ]);
        foreach (['submitted', 'under_review', 'verified', 'rejected', 'closed', 'future_status'] as $status) {
            $report($owner, 'Laporan sintetis '.$status, $status);
        }
        $private = $report($other, 'Laporan privat akun lain', 'verified');
        $private->aiAnalysis()->create(['status' => 'completed', 'verification_status' => 'verified', 'verification_notes' => 'Catatan internal privat']);

        $this->get(route('report.status'))->assertRedirect();
        $this->actingAs($owner)->get(route('report.status'))->assertOk()
            ->assertSee('Dikirim')->assertSee('Dalam peninjauan')
            ->assertSee('Terverifikasi')->assertSee('Ditolak pada peninjauan')->assertSee('Ditutup')
            ->assertSee('Belum diketahui')->assertSee('01 Dec 2026, 00:00')
            ->assertDontSee('Laporan privat akun lain')->assertDontSee('Catatan internal privat');
    }

    public function test_existing_single_module_permission_controls_sidebar_without_granting_other_access(): void
    {
        $operator = User::factory()->create();
        $operator->adminRoles()->attach(AdminRole::create([
            'name' => 'Operator zona sintetis', 'slug' => 'synthetic-zone-only',
            'permissions' => ['zones.manage'],
        ]));

        $response = $this->actingAs($operator)->get(route('admin.zones.index'))->assertOk();
        $response->assertDontSee('href="'.route('admin.dashboard').'"', false)
            ->assertDontSee('href="'.route('admin.reports.index').'"', false)
            ->assertSee('aria-controls="adminSidebar"', false);
        preg_match('/<aside[^>]*id="adminSidebar"[^>]*>(.*?)<\/aside>/s', $response->getContent(), $sidebar);
        $this->assertStringContainsString('href="'.route('admin.zones.index').'"', $sidebar[1] ?? '');
        $this->get(route('admin.dashboard'))->assertForbidden();
        $this->get(route('admin.reports.index'))->assertForbidden();
    }

    public function test_seeded_content_admin_sees_news_without_report_navigation(): void
    {
        $operator = User::factory()->create();
        $operator->adminRoles()->attach(AdminRole::query()->where('slug', 'content-admin')->firstOrFail());

        $this->actingAs($operator)->get(route('admin.news.index'))->assertOk()
            ->assertSee('href="'.route('admin.news.index').'"', false)
            ->assertDontSee('href="'.route('admin.reports.index').'"', false);
        $this->get(route('admin.reports.index'))->assertForbidden();
    }
    public function test_admin_search_forms_target_existing_index_urls_and_render_empty_results(): void
    {
        $admin = User::factory()->create();
        $admin->adminRoles()->attach(AdminRole::query()->where('slug', 'super-admin')->firstOrFail());
        $this->actingAs($admin);

        foreach (['alerts', 'zones', 'news', 'roads', 'shelters'] as $module) {
            $index = 'admin.'.$module.'.index';
            $response = $this->get(route($index, ['q' => 'tidak-ada-data-sintetis']))->assertOk();
            $this->assertStringContainsString(
                '<form class="toolbar" method="get" action="'.route($index).'"',
                $response->getContent(),
                "Search form target for {$module}",
            );
            $response->assertSee('value="tidak-ada-data-sintetis"', false)->assertSee('Belum ada');
        }
    }
}
