<?php

namespace Tests\Feature;

use App\Models\AdminRole;
use App\Models\AffectedRoad;
use App\Models\DisasterReport;
use App\Models\AdminAlert;
use App\Models\AiCameraSource;
use App\Models\AiDetection;
use App\Models\HazardZone;
use App\Models\NewsArticle;
use App\Models\Shelter;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class AdminDashboardTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_pages_require_an_authenticated_admin(): void
    {
        $this->get('/admin')->assertRedirect(route('admin.login'));

        $user = User::factory()->create();
        $this->actingAs($user)->get('/admin')->assertForbidden();
    }

    public function test_every_admin_business_mutation_route_matches_the_permission_inventory(): void
    {
        $expected = [
            'admin.ai.cameras.store' => ['App\\Http\\Controllers\\Admin\\AiMonitoringController@storeCamera', 'ai.manage'],
            'admin.ai.cameras.update' => ['App\\Http\\Controllers\\Admin\\AiMonitoringController@updateCamera', 'ai.manage'],
            'admin.ai.detections.verify' => ['App\\Http\\Controllers\\Admin\\AiMonitoringController@verifyDetection', 'ai.manage'],
            'admin.ai.webcam.session' => ['App\\Http\\Controllers\\Admin\\WebcamMonitoringController@session', 'ai.manage'],
            'admin.ai.webcam.stop' => ['App\\Http\\Controllers\\Admin\\WebcamMonitoringController@stop', 'ai.manage'],
            'admin.alerts.store' => ['App\\Http\\Controllers\\Admin\\AlertController@store', 'alerts.manage'],
            'admin.alerts.update' => ['App\\Http\\Controllers\\Admin\\AlertController@update', 'alerts.manage'],
            'admin.alerts.status' => ['App\\Http\\Controllers\\Admin\\AlertController@updateStatus', 'alerts.manage'],
            'admin.alerts.verify' => ['App\\Http\\Controllers\\Admin\\AlertController@verify', 'alerts.manage'],
            'admin.flood-simulations.store' => ['App\\Http\\Controllers\\Admin\\ManualFloodSimulationController@store', 'flood.simulate'],
            'admin.zones.store' => ['App\\Http\\Controllers\\Admin\\HazardZoneController@store', 'zones.manage'],
            'admin.zones.update' => ['App\\Http\\Controllers\\Admin\\HazardZoneController@update', 'zones.manage'],
            'admin.zones.verify' => ['App\\Http\\Controllers\\Admin\\HazardZoneController@verify', 'zones.manage'],
            'admin.news.store' => ['App\\Http\\Controllers\\Admin\\NewsController@store', 'news.manage'],
            'admin.news.update' => ['App\\Http\\Controllers\\Admin\\NewsController@update', 'news.manage'],
            'admin.news.destroy' => ['App\\Http\\Controllers\\Admin\\NewsController@destroy', 'news.manage'],
            'admin.news.publication' => ['App\\Http\\Controllers\\Admin\\NewsController@updatePublication', 'news.manage'],
            'admin.reports.ai-verification' => ['App\\Http\\Controllers\\Admin\\ReportController@updateAiVerification', 'reports.manage'],
            'admin.reports.status' => ['App\\Http\\Controllers\\Admin\\ReportController@updateStatus', 'reports.manage'],
            'admin.roads.store' => ['App\\Http\\Controllers\\Admin\\AffectedRoadController@store', 'roads.manage'],
            'admin.roads.update' => ['App\\Http\\Controllers\\Admin\\AffectedRoadController@update', 'roads.manage'],
            'admin.roads.status' => ['App\\Http\\Controllers\\Admin\\AffectedRoadController@updateStatus', 'roads.manage'],
            'admin.roads.verify' => ['App\\Http\\Controllers\\Admin\\AffectedRoadController@verify', 'roads.manage'],
            'admin.shelters.store' => ['App\\Http\\Controllers\\Admin\\ShelterController@store', 'shelters.manage'],
            'admin.shelters.update' => ['App\\Http\\Controllers\\Admin\\ShelterController@update', 'shelters.manage'],
            'admin.shelters.verify' => ['App\\Http\\Controllers\\Admin\\ShelterController@verify', 'shelters.manage'],
            'admin.users.roles' => ['App\\Http\\Controllers\\Admin\\UserController@updateRoles', 'users.manage'],
            'admin.users.status' => ['App\\Http\\Controllers\\Admin\\UserController@updateStatus', 'users.manage'],
        ];
        $actual = [];
        foreach (Route::getRoutes() as $route) {
            $name = $route->getName();
            if (!is_string($name) || !str_starts_with($name, 'admin.')) continue;
            if (!array_intersect(['POST', 'PUT', 'PATCH', 'DELETE'], $route->methods())) continue;
            if (in_array($name, ['admin.login.store', 'admin.logout'], true)) continue;
            $actual[$name] = $route;
        }

        $expectedNames = array_keys($expected);
        $actualNames = array_keys($actual);
        sort($expectedNames);
        sort($actualNames);
        $this->assertSame($expectedNames, $actualNames);
        foreach ($expected as $name => [$action, $permission]) {
            $this->assertSame($action, $actual[$name]->getActionName(), $name.' action mapping');
            $this->assertContains('admin.permission:'.$permission, $actual[$name]->gatherMiddleware(), $name.' permission middleware');
        }
    }

    public function test_guest_and_wrong_permission_are_denied_on_all_admin_business_mutations_without_side_effects(): void
    {
        \Illuminate\Support\Facades\Queue::fake();
        Storage::fake('public');
        Storage::disk('public')->put('news/protected.jpg', 'original image');
        $owner = User::factory()->create();
        $report = DisasterReport::create(['user_id' => $owner->id, 'title' => 'Protected report', 'latitude' => -0.95, 'longitude' => 100.42, 'occurred_at' => now(), 'event_type' => 'Banjir', 'injured' => 0, 'deceased' => 0, 'damage_level' => 'Rendah', 'description' => 'Fixture.', 'status' => 'submitted']);
        $report->aiAnalysis()->create(['status' => 'completed', 'detections' => [], 'verification_status' => 'pending']);
        $alert = AdminAlert::create(['title' => 'Protected alert', 'hazard_type' => 'Banjir', 'risk_level' => 'waspada', 'affected_area' => 'Area', 'description' => 'Fixture.', 'source_name' => 'Source', 'source_url' => 'https://example.test/alert']);
        $shelter = Shelter::create(['name' => 'Protected shelter', 'address' => 'Address', 'status' => 'unknown', 'source' => 'Source']);
        $zone = HazardZone::create(['name' => 'Protected zone', 'hazard_type' => 'Banjir', 'area_geojson' => ['type' => 'FeatureCollection', 'features' => []], 'source' => 'Source']);
        $article = NewsArticle::create(['title' => 'Protected article', 'slug' => 'protected-article', 'category' => 'Banjir', 'summary' => 'Summary', 'body' => 'Body', 'image_path' => 'news/protected.jpg', 'publication_status' => 'draft']);
        $target = User::factory()->create(['account_status' => 'active']);
        $road = AffectedRoad::create(['name' => 'Protected road', 'area_description' => 'Area', 'impact_level' => 'unknown', 'status' => 'draft', 'source_name' => 'Source', 'source_url' => 'https://example.test/road']);
        $camera = AiCameraSource::create(['name' => 'Protected camera', 'location' => 'Lab', 'is_enabled' => false]);
        $detection = AiDetection::create(['camera_source_id' => $camera->id, 'risk_status' => 'warning', 'verification_status' => 'pending', 'is_simulation' => true]);

        $operations = [
            ['POST', '/admin/alerts', []], ['PUT', "/admin/alerts/$alert->id", []], ['PATCH', "/admin/alerts/$alert->id/status", []], ['PATCH', "/admin/alerts/$alert->id/verification", []],
            ['POST', '/admin/shelters', []], ['PUT', "/admin/shelters/$shelter->id", []], ['PATCH', "/admin/shelters/$shelter->id/verification", []],
            ['POST', '/admin/hazard-zones', []], ['PUT', "/admin/hazard-zones/$zone->id", []], ['PATCH', "/admin/hazard-zones/$zone->id/verification", []],
            ['PATCH', "/admin/reports/$report->id/status", []], ['PATCH', "/admin/reports/$report->id/ai-verification", []],
            ['POST', '/admin/news', []], ['PUT', "/admin/news/$article->id", []], ['DELETE', "/admin/news/$article->id", []], ['PATCH', "/admin/news/$article->id/publication", []],
            ['PATCH', "/admin/users/$target->id/status", []], ['PATCH', "/admin/users/$target->id/roles", []],
            ['POST', '/admin/roads', []], ['PUT', "/admin/roads/$road->id", []], ['PATCH', "/admin/roads/$road->id/status", []], ['PATCH', "/admin/roads/$road->id/verification", []],
            ['POST', '/admin/ai/cameras', []], ['PUT', "/admin/ai/cameras/$camera->id", []], ['PATCH', "/admin/ai/detections/$detection->id/verification", []],
            ['POST', '/admin/ai/webcam-simulation/session', []], ['POST', '/admin/ai/webcam-simulation/stop', []],
            ['POST', '/admin/flood-simulations', []],
        ];

        $wrongPermission = User::factory()->create();
        $wrongPermission->adminRoles()->attach(AdminRole::query()->where('slug', 'content-admin')->value('id'));
        $wrongForNews = User::factory()->create();
        $wrongForNews->adminRoles()->attach(AdminRole::query()->where('slug', 'disaster-officer')->value('id'));
        foreach ($operations as [$method, $uri, $payload]) {
            \Illuminate\Support\Facades\Auth::forgetGuards();
            $guestResponse = $this->call($method, $uri, $payload);
            $this->assertSame(302, $guestResponse->getStatusCode(), "Guest should be redirected from $method $uri");
            $actor = str_starts_with($uri, '/admin/news') ? $wrongForNews : $wrongPermission;
            $this->actingAs($actor)->call($method, $uri, $payload)->assertForbidden();
        }

        $this->assertDatabaseHas('disaster_reports', ['id' => $report->id, 'status' => 'submitted']);
        $this->assertDatabaseHas('report_ai_analyses', ['disaster_report_id' => $report->id, 'verification_status' => 'pending']);
        $this->assertDatabaseHas('admin_alerts', ['id' => $alert->id, 'status' => 'draft']);
        $this->assertDatabaseHas('shelters', ['id' => $shelter->id, 'name' => 'Protected shelter', 'verified_at' => null]);
        $this->assertDatabaseHas('hazard_zones', ['id' => $zone->id, 'name' => 'Protected zone', 'verified_at' => null]);
        $this->assertDatabaseHas('news_articles', ['id' => $article->id, 'title' => 'Protected article', 'publication_status' => 'draft']);
        Storage::disk('public')->assertExists('news/protected.jpg');
        $this->assertDatabaseHas('users', ['id' => $target->id, 'account_status' => 'active']);
        $this->assertDatabaseHas('affected_roads', ['id' => $road->id, 'status' => 'draft']);
        $this->assertDatabaseHas('ai_camera_sources', ['id' => $camera->id, 'is_enabled' => false]);
        $this->assertDatabaseHas('ai_detections', ['id' => $detection->id, 'risk_status' => 'warning', 'verification_status' => 'pending']);
        $this->assertDatabaseCount('flood_alert_events', 0);
        $this->assertDatabaseCount('admin_audit_logs', 0);
        $this->assertDatabaseCount('jobs', 0);
        \Illuminate\Support\Facades\Queue::assertNothingPushed();
    }

    public function test_super_admin_can_login_and_open_dashboard(): void
    {
        $user = User::factory()->create(['account_status' => 'active']);
        $user->adminRoles()->attach(AdminRole::query()->where('slug', 'super-admin')->value('id'));

        $this->post(route('admin.login.store'), ['email' => $user->email, 'password' => 'password'])
            ->assertRedirect(route('admin.dashboard'));

        $this->get(route('admin.dashboard'))
            ->assertOk()
            ->assertSee('Dashboard')
            ->assertSee('Pemantauan AI Flood Detection');
    }

    public function test_content_admin_cannot_open_disaster_reports(): void
    {
        $user = User::factory()->create();
        $user->adminRoles()->attach(AdminRole::query()->where('slug', 'content-admin')->value('id'));

        $this->actingAs($user)->get(route('admin.dashboard'))->assertOk()->assertDontSee('Pemantauan AI Flood Detection');
        $this->actingAs($user)->get(route('admin.reports.index'))->assertForbidden();
        $this->actingAs($user)->get(route('admin.news.index'))->assertOk();
    }

    public function test_admin_ai_verification_is_audited_and_does_not_change_report_status(): void
    {
        $user = User::factory()->create(['account_status' => 'active']);
        $owner = User::factory()->create();
        $report = DisasterReport::create(['user_id' => $owner->id, 'title' => 'Laporan uji verifikasi', 'latitude' => -0.95, 'longitude' => 100.42, 'occurred_at' => now(), 'event_type' => 'Banjir', 'injured' => 0, 'deceased' => 0, 'damage_level' => 'Rendah', 'description' => 'Laporan untuk menguji verifikasi AI.', 'status' => 'submitted']);
        $report->aiAnalysis()->create(['status' => 'completed', 'detections' => [], 'verification_status' => 'pending']);

        $payload = ['verification_status' => 'verified', 'verification_notes' => 'Sudah diperiksa petugas.'];
        $this->patch(route('admin.reports.ai-verification', $report), $payload)->assertRedirect(route('admin.login'));
        $this->actingAs($user)->patch(route('admin.reports.ai-verification', $report), $payload)->assertForbidden();
        $wrongAdmin = User::factory()->create();
        $wrongAdmin->adminRoles()->attach(AdminRole::query()->where('slug', 'content-admin')->value('id'));
        $this->actingAs($wrongAdmin)->patch(route('admin.reports.ai-verification', $report), $payload)->assertForbidden();
        $this->assertDatabaseHas('report_ai_analyses', ['disaster_report_id' => $report->id, 'verification_status' => 'pending', 'verified_by' => null]);
        $this->assertDatabaseMissing('admin_audit_logs', ['action' => 'report.ai_verification_changed', 'subject_id' => $report->id]);

        $user->adminRoles()->attach(AdminRole::query()->where('slug', 'disaster-officer')->value('id'));
        $user = $user->fresh();
        $this->actingAs($user)->patch(route('admin.reports.ai-verification', $report), ['verification_status' => 'bogus'])->assertSessionHasErrors('verification_status');
        $this->assertDatabaseHas('report_ai_analyses', ['disaster_report_id' => $report->id, 'verification_status' => 'pending']);
        $this->actingAs($user)->patch(route('admin.reports.ai-verification', $report), ['verification_status' => 'verified', 'verification_notes' => 'Sudah diperiksa petugas.'])->assertRedirect();
        $this->assertDatabaseHas('report_ai_analyses', ['disaster_report_id' => $report->id, 'verification_status' => 'verified', 'verified_by' => $user->id]);
        $this->assertDatabaseHas('disaster_reports', ['id' => $report->id, 'status' => 'submitted']);
        $this->assertDatabaseHas('admin_audit_logs', ['action' => 'report.ai_verification_changed', 'subject_id' => $report->id]);
    }

    public function test_report_status_action_enforces_permissions_before_any_side_effect(): void
    {
        $reportOwner = User::factory()->create();
        $report = DisasterReport::create(['user_id' => $reportOwner->id, 'title' => 'Laporan uji otorisasi', 'latitude' => -0.95, 'longitude' => 100.42, 'occurred_at' => now(), 'event_type' => 'Banjir', 'injured' => 0, 'deceased' => 0, 'damage_level' => 'Rendah', 'description' => 'Uji pembatasan perubahan status.', 'status' => 'submitted']);
        $payload = ['status' => 'under_review'];

        $this->patch(route('admin.reports.status', $report), $payload)->assertRedirect(route('admin.login'));

        $ordinaryUser = User::factory()->create();
        $this->actingAs($ordinaryUser)->patch(route('admin.reports.status', $report), $payload)->assertForbidden();

        $contentAdmin = User::factory()->create();
        $contentAdmin->adminRoles()->attach(AdminRole::query()->where('slug', 'content-admin')->value('id'));
        $this->actingAs($contentAdmin)->patch(route('admin.reports.status', $report), $payload)->assertForbidden();

        $this->assertDatabaseHas('disaster_reports', ['id' => $report->id, 'status' => 'submitted']);
        $this->assertDatabaseMissing('admin_audit_logs', ['action' => 'report.status_changed', 'subject_id' => $report->id]);

        $officer = User::factory()->create(['account_status' => 'active']);
        $officer->adminRoles()->attach(AdminRole::query()->where('slug', 'disaster-officer')->value('id'));
        $this->actingAs($officer)->patch(route('admin.reports.status', $report), $payload)->assertRedirect();
        $this->assertDatabaseHas('disaster_reports', ['id' => $report->id, 'status' => 'under_review']);
        $this->assertDatabaseHas('admin_audit_logs', ['actor_user_id' => $officer->id, 'action' => 'report.status_changed', 'subject_id' => $report->id]);
        $this->actingAs($officer)->patch(route('admin.reports.status', $report), ['status' => 'safe'])->assertSessionHasErrors('status');
        $this->assertDatabaseHas('disaster_reports', ['id' => $report->id, 'status' => 'under_review']);

        $this->actingAs($officer)->patch('/admin/reports/999999/status', ['status' => 'verified'])->assertNotFound();
    }

    public function test_inactive_admin_cannot_access_or_mutate_admin_resources(): void
    {
        $admin = User::factory()->create(['account_status' => 'inactive']);
        $admin->adminRoles()->attach(AdminRole::query()->where('slug', 'super-admin')->value('id'));
        $article = NewsArticle::query()->create([
            'title' => 'Draft to protect', 'slug' => 'draft-to-protect', 'category' => 'Banjir',
            'summary' => 'Draft.', 'body' => 'Not published.', 'publication_status' => 'draft',
        ]);

        $this->actingAs($admin)->get(route('admin.news.index'))->assertForbidden();
        $this->actingAs($admin)->patch(route('admin.news.publication', $article), ['publication_status' => 'published'])->assertForbidden();
        $target = User::factory()->create(['account_status' => 'active']);
        $this->actingAs($admin)->patch(route('admin.users.status', $target), ['account_status' => 'suspended'])->assertForbidden();
        $this->actingAs($admin)->patch(route('admin.users.roles', $target), ['role_ids' => []])->assertForbidden();

        $this->assertDatabaseHas('news_articles', ['id' => $article->id, 'publication_status' => 'draft']);
        $this->assertDatabaseHas('users', ['id' => $target->id, 'account_status' => 'active']);
        $this->assertFalse($target->fresh()->adminRoles()->exists());
        $this->assertDatabaseMissing('admin_audit_logs', ['action' => 'news.publication_changed', 'subject_id' => $article->id]);
        $this->assertDatabaseMissing('admin_audit_logs', ['action' => 'user.status_changed', 'subject_id' => $target->id]);
    }

    public function test_user_status_and_role_mutations_require_users_manage_and_are_audited(): void
    {
        $target = User::factory()->create(['account_status' => 'active']);
        $status = ['account_status' => 'suspended'];

        $this->patch(route('admin.users.status', $target), $status)->assertRedirect(route('admin.login'));
        $ordinary = User::factory()->create();
        $this->actingAs($ordinary)->patch(route('admin.users.status', $target), $status)->assertForbidden();
        $contentAdmin = User::factory()->create();
        $contentAdmin->adminRoles()->attach(AdminRole::query()->where('slug', 'content-admin')->value('id'));
        $this->actingAs($contentAdmin)->patch(route('admin.users.roles', $target), [])->assertForbidden();
        $this->assertDatabaseHas('users', ['id' => $target->id, 'account_status' => 'active']);
        $this->assertDatabaseMissing('admin_audit_logs', ['action' => 'user.status_changed', 'subject_id' => $target->id]);
        $this->assertDatabaseMissing('admin_audit_logs', ['action' => 'user.roles_changed', 'subject_id' => $target->id]);

        $admin = User::factory()->create(['account_status' => 'active']);
        $admin->adminRoles()->attach(AdminRole::query()->where('slug', 'super-admin')->value('id'));
        $this->actingAs($admin)->patch(route('admin.users.status', $target), ['account_status' => 'disabled'])->assertSessionHasErrors('account_status');
        $this->assertDatabaseHas('users', ['id' => $target->id, 'account_status' => 'active']);
        $this->actingAs($admin)->patch(route('admin.users.status', $target), $status)->assertRedirect();
        $this->assertDatabaseHas('users', ['id' => $target->id, 'account_status' => 'suspended']);
        $this->assertDatabaseHas('admin_audit_logs', ['actor_user_id' => $admin->id, 'action' => 'user.status_changed', 'subject_id' => $target->id]);
        $this->actingAs($admin)->patch(route('admin.users.status', $target), ['account_status' => 'active'])->assertRedirect();
        $this->assertDatabaseHas('users', ['id' => $target->id, 'account_status' => 'active']);

        $contentRoleId = AdminRole::query()->where('slug', 'content-admin')->value('id');
        $this->actingAs($admin)->patch(route('admin.users.roles', $target), ['role_ids' => [$contentRoleId]])->assertRedirect();
        $this->assertTrue($target->fresh()->adminRoles()->whereKey($contentRoleId)->exists());
        $this->assertDatabaseHas('admin_audit_logs', ['actor_user_id' => $admin->id, 'action' => 'user.roles_changed', 'subject_id' => $target->id]);
        $this->actingAs($admin)->patch(route('admin.users.roles', $target), ['role_ids' => []])->assertRedirect();
        $this->assertFalse($target->fresh()->adminRoles()->exists());
        $this->actingAs($admin)->patch('/admin/users/999999/status', $status)->assertNotFound();
        $this->actingAs($admin)->patch(route('admin.users.roles', $admin), ['role_ids' => []])->assertUnprocessable();
    }

    public function test_last_super_admin_cli_rejects_confirmed_revocation_with_suspended_backup(): void
    {
        $last = $this->invariantUser('super-admin');
        $suspended = $this->invariantUser('super-admin', 'suspended');

        $this->artisan('admin:revoke-role', ['email' => $last->email, 'role' => 'super-admin'])
            ->expectsConfirmation("Cabut role Super Admin dari akun {$last->email}?", 'yes')
            ->assertExitCode(1);
        $this->assertTrue($last->adminRoles()->where('slug', 'super-admin')->exists());
        $this->assertTrue($suspended->adminRoles()->where('slug', 'super-admin')->exists());
        $this->assertSame('suspended', $suspended->fresh()->account_status);
        $this->assertDatabaseMissing('admin_audit_logs', ['action' => 'admin.role_revoked', 'subject_id' => $last->id]);
    }

    public function test_last_super_admin_http_blocks_status_and_roles_despite_noncanonical_wildcard(): void
    {
        $wildcard = AdminRole::create(['name' => 'Synthetic wildcard', 'slug' => 'synthetic-wildcard', 'permissions' => ['*']]);
        $operator = $this->invariantUser($wildcard->slug);
        $last = $this->invariantUser('super-admin');
        $this->invariantUser('super-admin', 'suspended');
        $this->actingAs($operator);

        $this->patchJson(route('admin.users.status', $last), ['account_status' => 'suspended'], ['X-Test-Fixture' => 'invariant-last-status'])
            ->assertUnprocessable()->assertJsonPath('message', 'Setidaknya satu Super Admin aktif harus dipertahankan.');
        $this->patchJson(route('admin.users.roles', $last), ['role_ids' => []], ['X-Test-Fixture' => 'invariant-last-roles'])
            ->assertUnprocessable()->assertJsonPath('message', 'Role Super Admin terakhir tidak boleh dicabut.');
        $this->assertSame('active', $last->fresh()->account_status);
        $this->assertTrue($last->adminRoles()->where('slug', 'super-admin')->exists());
        $this->assertDatabaseMissing('admin_audit_logs', ['action' => 'user.status_changed', 'subject_id' => $last->id]);
        $this->assertDatabaseMissing('admin_audit_logs', ['action' => 'user.roles_changed', 'subject_id' => $last->id]);
    }

    public function test_last_super_admin_invariant_does_not_guard_a_limited_dashboard_role(): void
    {
        $operator = $this->invariantOperator();
        $limited = $this->invariantUser('disaster-officer');

        $this->actingAs($operator)->patch(route('admin.users.status', $limited), ['account_status' => 'suspended'],
            ['X-Test-Fixture' => 'invariant-limited-suspension'])->assertRedirect();
        $this->assertSame('suspended', $limited->fresh()->account_status);
        $this->assertDatabaseHas('admin_audit_logs', ['actor_user_id' => $operator->id, 'action' => 'user.status_changed', 'subject_id' => $limited->id]);
    }

    public function test_last_super_admin_mutations_allow_cli_and_http_recovery_then_valid_removals(): void
    {
        $operator = $this->invariantOperator();
        $recoverable = $this->invariantUser('super-admin', 'suspended');
        $ordinary = User::factory()->create();

        $this->artisan('admin:assign-role', ['email' => $ordinary->email, 'role' => 'super-admin'])
            ->expectsConfirmation("Tetapkan role Super Admin pada akun {$ordinary->email}?", 'yes')->assertExitCode(0);
        $this->assertTrue($ordinary->adminRoles()->where('slug', 'super-admin')->exists());
        $this->assertDatabaseHas('admin_audit_logs', ['actor_user_id' => null, 'action' => 'admin.role_assigned', 'subject_id' => $ordinary->id]);

        $this->actingAs($operator)->patch(route('admin.users.status', $recoverable), ['account_status' => 'active'],
            ['X-Test-Fixture' => 'invariant-reactivation'])->assertRedirect();
        $this->assertSame('active', $recoverable->fresh()->account_status);

        $this->patch(route('admin.users.roles', $ordinary), ['role_ids' => []], ['X-Test-Fixture' => 'invariant-allowed-role-removal'])->assertRedirect();
        $this->assertFalse($ordinary->adminRoles()->exists());
        $this->assertDatabaseHas('admin_audit_logs', ['actor_user_id' => $operator->id, 'action' => 'user.roles_changed', 'subject_id' => $ordinary->id]);

        $another = $this->invariantUser('super-admin');
        $this->patch(route('admin.users.status', $another), ['account_status' => 'suspended'],
            ['X-Test-Fixture' => 'invariant-allowed-suspension'])->assertRedirect();
        $this->assertSame('suspended', $another->fresh()->account_status);
        $this->artisan('admin:revoke-role', ['email' => $another->email, 'role' => 'super-admin'])
            ->expectsConfirmation("Cabut role Super Admin dari akun {$another->email}?", 'yes')->assertExitCode(0);
        $this->assertFalse($another->adminRoles()->exists());
        $this->assertTrue($recoverable->adminRoles()->where('slug', 'super-admin')->exists());
        $this->assertDatabaseHas('admin_audit_logs', ['actor_user_id' => null, 'action' => 'admin.role_revoked', 'subject_id' => $another->id]);
    }

    public function test_last_super_admin_cli_cancellation_and_no_op_mutations_do_not_log_success(): void
    {
        $last = $this->invariantUser('super-admin');
        $operator = $this->invariantOperator();
        $roleId = $last->adminRoles()->value('admin_roles.id');

        $this->artisan('admin:revoke-role', ['email' => $last->email, 'role' => 'super-admin'])
            ->expectsConfirmation("Cabut role Super Admin dari akun {$last->email}?", 'no')->assertExitCode(0);
        $this->actingAs($operator)->patch(route('admin.users.status', $last), ['account_status' => 'active'])->assertRedirect();
        $this->patch(route('admin.users.roles', $last), ['role_ids' => [$roleId]])->assertRedirect();
        $this->artisan('admin:assign-role', ['email' => $last->email, 'role' => 'super-admin'])
            ->expectsConfirmation("Tetapkan role Super Admin pada akun {$last->email}?", 'yes')->assertExitCode(0);
        $this->artisan('admin:revoke-role', ['email' => $last->email, 'role' => 'content-admin'])
            ->expectsConfirmation("Cabut role Admin Konten dan Donasi dari akun {$last->email}?", 'yes')->assertExitCode(0);

        $this->assertSame('active', $last->fresh()->account_status);
        $this->assertSame(1, $last->adminRoles()->count());
        $this->assertDatabaseMissing('admin_audit_logs', ['subject_id' => $last->id]);
    }

    public function test_last_super_admin_guard_ignores_stale_route_bound_membership(): void
    {
        $operator = $this->invariantOperator();
        $target = User::factory()->create()->load('adminRoles');
        $target->adminRoles()->attach(AdminRole::where('slug', 'super-admin')->sole()->id);
        Route::bind('user', fn () => $target);

        $this->actingAs($operator)->patchJson(route('admin.users.status', $target), ['account_status' => 'suspended'],
            ['X-Test-Fixture' => 'invariant-stale-target'])->assertUnprocessable();
        $this->assertSame('active', $target->fresh()->account_status);
        $this->assertDatabaseMissing('admin_audit_logs', ['subject_id' => $target->id]);
    }

    public function test_last_super_admin_guard_rechecks_preloaded_actor_permissions(): void
    {
        $operator = $this->invariantOperator()->load('adminRoles');
        $target = User::factory()->create();
        $operator->adminRoles()->detach();

        $this->actingAs($operator)->patchJson(route('admin.users.status', $target), ['account_status' => 'suspended'],
            ['X-Test-Fixture' => 'invariant-stale-actor'])->assertForbidden();
        $this->assertSame('active', $target->fresh()->account_status);
        $this->assertDatabaseMissing('admin_audit_logs', ['subject_id' => $target->id]);
    }

    public function test_last_super_admin_http_self_mutations_are_still_rejected(): void
    {
        $last = $this->invariantUser('super-admin');
        $this->actingAs($last)->patchJson(route('admin.users.status', $last), ['account_status' => 'suspended'])->assertUnprocessable();
        $this->patchJson(route('admin.users.roles', $last), ['role_ids' => []])->assertUnprocessable();
        $this->assertSame('active', $last->fresh()->account_status);
        $this->assertTrue($last->adminRoles()->where('slug', 'super-admin')->exists());
        $this->assertDatabaseMissing('admin_audit_logs', ['subject_id' => $last->id]);
    }

    public function test_last_super_admin_mutation_rolls_back_when_success_audit_fails(): void
    {
        $operator = $this->invariantUser('super-admin');
        $target = $this->invariantUser('super-admin');
        $this->mock(\App\Services\AdminAuditLogger::class, function ($mock) {
            $mock->shouldReceive('record')->once()->andThrow(new \RuntimeException('Synthetic audit write failure.'));
        });

        $this->actingAs($operator)->patchJson(route('admin.users.roles', $target), ['role_ids' => []],
            ['X-Test-Fixture' => 'invariant-audit-rollback'])->assertInternalServerError();
        $this->assertTrue($target->adminRoles()->where('slug', 'super-admin')->exists());
        $this->assertDatabaseMissing('admin_audit_logs', ['subject_id' => $target->id]);
    }

    private function invariantOperator(): User
    {
        $role = AdminRole::create(['name' => 'Synthetic user operator', 'slug' => 'synthetic-user-operator', 'permissions' => ['users.manage']]);

        return $this->invariantUser($role->slug);
    }

    private function invariantUser(string $role, string $status = 'active'): User
    {
        $user = User::factory()->create(['account_status' => $status]);
        $user->adminRoles()->attach(AdminRole::where('slug', $role)->sole()->id);

        return $user;
    }

    public function test_disaster_officer_can_create_and_verify_alert_shelter_and_hazard_zone(): void
    {
        $officer = User::factory()->create(['account_status' => 'active']);
        $officer->adminRoles()->attach(AdminRole::query()->where('slug', 'disaster-officer')->value('id'));
        $this->actingAs($officer);

        $alertPayload = [
            'title' => 'Peringatan uji', 'hazard_type' => 'Banjir', 'risk_level' => 'waspada',
            'affected_area' => 'Kawasan uji', 'description' => 'Uji admin saja.',
            'source_name' => 'BPBD uji', 'source_url' => 'https://example.test/alert',
        ];
        $this->post(route('admin.alerts.store'), $alertPayload)->assertRedirect();
        $alert = AdminAlert::query()->firstOrFail();
        $this->assertSame('draft', $alert->status);
        $this->assertDatabaseHas('admin_audit_logs', ['action' => 'alert.created', 'subject_id' => $alert->id]);
        $this->put(route('admin.alerts.update', $alert), [...$alertPayload, 'title' => 'Peringatan diperbarui'])->assertRedirect();
        $this->assertSame('Peringatan diperbarui', $alert->fresh()->title);
        $this->patch(route('admin.alerts.verify', $alert), ['verified' => true, 'revision' => app(\App\Services\VerificationRevision::class)->fingerprint($alert->fresh())])->assertRedirect();
        $this->assertNotNull($alert->fresh()->verified_at);
        $this->patch(route('admin.alerts.status', $alert), ['status' => 'active'])->assertRedirect();
        $this->assertSame('active', $alert->fresh()->status);
        $this->assertDatabaseHas('admin_audit_logs', ['action' => 'alert.status_changed', 'subject_id' => $alert->id]);

        $this->post(route('admin.shelters.store'), [
            'name' => 'Shelter uji', 'address' => 'Alamat uji', 'latitude' => -0.95, 'longitude' => 100.42,
            'capacity' => 0, 'status' => 'unknown', 'source' => 'BPBD uji', 'source_url' => 'https://example.test/shelter',
        ])->assertRedirect();
        $shelter = Shelter::query()->firstOrFail();
        $this->assertNull($shelter->verified_at);
        $this->put(route('admin.shelters.update', $shelter), [
            'name' => 'Shelter uji diperbarui', 'address' => 'Alamat uji', 'latitude' => -0.95,
            'longitude' => 100.42, 'capacity' => 0, 'status' => 'open', 'source' => 'BPBD uji',
            'source_url' => 'https://example.test/shelter',
        ])->assertRedirect();
        $this->assertSame('Shelter uji diperbarui', $shelter->fresh()->name);
        $this->patch(route('admin.shelters.verify', $shelter), ['verified' => true, 'revision' => app(\App\Services\VerificationRevision::class)->fingerprint($shelter->fresh())])->assertRedirect();
        $this->assertNotNull($shelter->fresh()->verified_at);
        $this->assertDatabaseHas('admin_audit_logs', ['action' => 'shelter.verified', 'subject_id' => $shelter->id]);

        $this->post(route('admin.zones.store'), [
            'name' => 'Zona uji', 'hazard_type' => 'Banjir', 'severity' => 'unknown',
            'area_geojson' => '{"type":"Polygon","coordinates":[[[0,0],[2,0],[2,2],[0,0]]]}', 'source' => 'BPBD uji',
            'source_url' => 'https://example.test/zone',
        ])->assertRedirect();
        $zone = HazardZone::query()->firstOrFail();
        $this->assertNull($zone->verified_at);
        $this->put(route('admin.zones.update', $zone), [
            'name' => 'Zona uji diperbarui', 'hazard_type' => 'Banjir', 'severity' => 'unknown',
            'area_geojson' => '{"type":"Polygon","coordinates":[[[0,0],[2,0],[2,2],[0,0]]]}', 'source' => 'BPBD uji',
            'source_url' => 'https://example.test/zone',
        ])->assertRedirect();
        $this->assertSame('Zona uji diperbarui', $zone->fresh()->name);
        $this->patch(route('admin.zones.verify', $zone), ['verified' => true, 'revision' => app(\App\Services\VerificationRevision::class)->fingerprint($zone->fresh())])->assertRedirect();
        $this->assertNotNull($zone->fresh()->verified_at);
        $this->assertDatabaseHas('admin_audit_logs', ['action' => 'zone.verified', 'subject_id' => $zone->id]);
    }

    public function test_content_admin_cannot_create_disaster_operations_records(): void
    {
        $contentAdmin = User::factory()->create();
        $contentAdmin->adminRoles()->attach(AdminRole::query()->where('slug', 'content-admin')->value('id'));
        $this->actingAs($contentAdmin);

        $this->post(route('admin.alerts.store'), [
            'title' => 'Denied alert', 'hazard_type' => 'Banjir', 'risk_level' => 'waspada',
            'affected_area' => 'Area', 'description' => 'No authorization.', 'source_name' => 'Source',
            'source_url' => 'https://example.test/alert',
        ])->assertForbidden();
        $this->post(route('admin.shelters.store'), [
            'name' => 'Denied shelter', 'address' => 'Address', 'status' => 'unknown', 'source' => 'Source',
        ])->assertForbidden();
        $this->post(route('admin.zones.store'), [
            'name' => 'Denied zone', 'hazard_type' => 'Banjir', 'area_geojson' => '{"type":"FeatureCollection","features":[]}',
            'source' => 'Source', 'source_url' => 'https://example.test/zone',
        ])->assertForbidden();

        $this->assertDatabaseCount('admin_alerts', 0);
        $this->assertDatabaseCount('shelters', 0);
        $this->assertDatabaseCount('hazard_zones', 0);
        $this->assertDatabaseCount('admin_audit_logs', 0);
    }

    public function test_news_update_and_delete_require_news_manage_and_audit_changes(): void
    {
        $article = NewsArticle::query()->create([
            'title' => 'Draft awal', 'slug' => 'draft-awal', 'category' => 'Banjir',
            'summary' => 'Ringkasan lama', 'body' => 'Isi lama', 'publication_status' => 'draft',
        ]);
        $payload = [
            'title' => 'Draft diperbarui', 'category' => 'Banjir', 'summary' => 'Ringkasan baru',
            'body' => 'Isi baru', 'publication_status' => 'draft', 'source_name' => 'BPBD uji',
            'source_url' => 'https://example.test/article',
        ];
        $wrongAdmin = User::factory()->create();
        $wrongAdmin->adminRoles()->attach(AdminRole::query()->where('slug', 'disaster-officer')->value('id'));
        $this->actingAs($wrongAdmin)->put(route('admin.news.update', $article), $payload)->assertForbidden();
        $this->actingAs($wrongAdmin)->delete(route('admin.news.destroy', $article))->assertForbidden();
        $this->assertDatabaseHas('news_articles', ['id' => $article->id, 'title' => 'Draft awal']);
        $this->assertDatabaseMissing('admin_audit_logs', ['subject_id' => $article->id, 'action' => 'news.updated']);
        $this->assertDatabaseMissing('admin_audit_logs', ['subject_id' => $article->id, 'action' => 'news.deleted']);

        $contentAdmin = User::factory()->create(['account_status' => 'active']);
        $contentAdmin->adminRoles()->attach(AdminRole::query()->where('slug', 'content-admin')->value('id'));
        $this->actingAs($contentAdmin)->put(route('admin.news.update', $article), [])->assertSessionHasErrors(['title', 'category', 'summary', 'body', 'publication_status']);
        $this->assertDatabaseHas('news_articles', ['id' => $article->id, 'title' => 'Draft awal']);
        $this->actingAs($contentAdmin)->put(route('admin.news.update', $article), $payload)->assertRedirect();
        $this->assertDatabaseHas('news_articles', ['id' => $article->id, 'title' => 'Draft diperbarui']);
        $this->assertDatabaseHas('admin_audit_logs', ['actor_user_id' => $contentAdmin->id, 'subject_id' => $article->id, 'action' => 'news.updated']);
        $this->actingAs($contentAdmin)->patch(route('admin.news.publication', $article), ['publication_status' => 'published'])->assertRedirect();
        $this->assertDatabaseHas('news_articles', ['id' => $article->id, 'publication_status' => 'published']);
        $this->assertDatabaseHas('admin_audit_logs', ['actor_user_id' => $contentAdmin->id, 'subject_id' => $article->id, 'action' => 'news.publication_changed']);
        $this->actingAs($contentAdmin)->patch(route('admin.news.publication', $article), ['publication_status' => 'unsafe'])->assertSessionHasErrors('publication_status');
        $this->actingAs($contentAdmin)->delete(route('admin.news.destroy', $article))->assertRedirect(route('admin.news.index'));
        $this->assertDatabaseMissing('news_articles', ['id' => $article->id]);
        $this->assertDatabaseHas('admin_audit_logs', ['actor_user_id' => $contentAdmin->id, 'subject_id' => $article->id, 'action' => 'news.deleted']);
        $this->actingAs($contentAdmin)->delete('/admin/news/999999')->assertNotFound();
    }

    public function test_ai_camera_and_detection_mutations_require_ai_manage_and_preserve_unknown(): void
    {
        $cameraPayload = ['name' => 'Camera fixture', 'location' => 'Lab', 'is_enabled' => true];
        $wrongAdmin = User::factory()->create();
        $wrongAdmin->adminRoles()->attach(AdminRole::query()->where('slug', 'content-admin')->value('id'));
        $this->actingAs($wrongAdmin)->post(route('admin.ai.cameras.store'), $cameraPayload)->assertForbidden();
        $this->assertDatabaseCount('ai_camera_sources', 0);
        $this->assertDatabaseCount('admin_audit_logs', 0);

        $officer = User::factory()->create(['account_status' => 'active']);
        $officer->adminRoles()->attach(AdminRole::query()->where('slug', 'disaster-officer')->value('id'));
        $this->actingAs($officer)->post(route('admin.ai.cameras.store'), $cameraPayload)->assertRedirect();
        $camera = AiCameraSource::query()->firstOrFail();
        $this->assertTrue($camera->is_enabled);
        $this->put(route('admin.ai.cameras.update', $camera), [...$cameraPayload, 'is_enabled' => false])->assertRedirect();
        $this->assertFalse($camera->fresh()->is_enabled);
        $this->assertDatabaseHas('admin_audit_logs', ['action' => 'ai.camera_created', 'subject_id' => $camera->id]);
        $this->assertDatabaseHas('admin_audit_logs', ['action' => 'ai.camera_updated', 'subject_id' => $camera->id]);

        $unknown = AiDetection::query()->create(['camera_source_id' => $camera->id, 'risk_status' => 'unknown', 'verification_status' => 'pending', 'is_simulation' => true]);
        $this->patch(route('admin.ai.detections.verify', $unknown), ['verification_status' => 'verified'])->assertSessionHasErrors('verification_status');
        $this->assertDatabaseHas('ai_detections', ['id' => $unknown->id, 'risk_status' => 'unknown', 'verification_status' => 'pending', 'verified_by' => null]);
        $this->assertDatabaseMissing('admin_audit_logs', ['action' => 'ai.detection_reviewed', 'subject_id' => $unknown->id]);

        $observed = AiDetection::query()->create(['camera_source_id' => $camera->id, 'risk_status' => 'warning', 'verification_status' => 'pending', 'is_simulation' => true]);
        $this->patch(route('admin.ai.detections.verify', $observed), ['verification_status' => 'verified'])->assertRedirect();
        $this->assertDatabaseHas('ai_detections', ['id' => $observed->id, 'risk_status' => 'warning', 'verification_status' => 'verified', 'verified_by' => $officer->id]);
        $this->assertDatabaseHas('admin_audit_logs', ['action' => 'ai.detection_reviewed', 'subject_id' => $observed->id]);
        $this->patch('/admin/ai/detections/999999/verification', ['verification_status' => 'rejected'])->assertNotFound();
    }

    public function test_disaster_officer_can_create_update_verify_and_activate_affected_road(): void
    {
        $officer = User::factory()->create(['account_status' => 'active']);
        $officer->adminRoles()->attach(AdminRole::query()->where('slug', 'disaster-officer')->value('id'));
        $payload = [
            'name' => 'Ruas uji', 'area_description' => 'Area pengujian', 'impact_level' => 'unknown',
            'source_name' => 'BPBD uji', 'source_url' => 'https://example.test/road', 'is_simulation' => false,
        ];
        $this->actingAs($officer)->post(route('admin.roads.store'), $payload)->assertRedirect();
        $road = AffectedRoad::query()->firstOrFail();
        $this->assertSame('draft', $road->status);
        $this->put(route('admin.roads.update', $road), [...$payload, 'name' => 'Ruas diperbarui'])->assertRedirect();
        $this->assertSame('Ruas diperbarui', $road->fresh()->name);
        $this->patch(route('admin.roads.verify', $road), ['revision' => app(\App\Services\VerificationRevision::class)->fingerprint($road->fresh())])->assertRedirect();
        $this->assertNotNull($road->fresh()->verified_at);
        $this->patch(route('admin.roads.status', $road), ['status' => 'active'])->assertRedirect();
        $this->assertSame('active', $road->fresh()->status);
        $this->assertDatabaseHas('admin_audit_logs', ['action' => 'road.created', 'subject_id' => $road->id]);
        $this->assertDatabaseHas('admin_audit_logs', ['action' => 'road.updated', 'subject_id' => $road->id]);
        $this->assertDatabaseHas('admin_audit_logs', ['action' => 'road.verified', 'subject_id' => $road->id]);
        $this->assertDatabaseHas('admin_audit_logs', ['action' => 'road.status_changed', 'subject_id' => $road->id]);
        $this->patch(route('admin.roads.status', $road), ['status' => 'safe'])->assertSessionHasErrors('status');
        $this->assertSame('active', $road->fresh()->status);
        $this->put('/admin/roads/999999', $payload)->assertNotFound();
    }

    public function test_bound_admin_resources_return_not_found_for_missing_ids(): void
    {
        $admin = User::factory()->create(['account_status' => 'active']);
        $admin->adminRoles()->attach(AdminRole::query()->where('slug', 'super-admin')->value('id'));
        $this->actingAs($admin);

        foreach ([
            ['PUT', '/admin/alerts/999999', []], ['PATCH', '/admin/alerts/999999/status', []], ['PATCH', '/admin/alerts/999999/verification', []],
            ['PUT', '/admin/hazard-zones/999999', []], ['PATCH', '/admin/hazard-zones/999999/verification', []],
            ['PUT', '/admin/shelters/999999', []], ['PATCH', '/admin/shelters/999999/verification', []],
            ['PUT', '/admin/news/999999', []], ['DELETE', '/admin/news/999999', []], ['PATCH', '/admin/news/999999/publication', []],
            ['PATCH', '/admin/reports/999999/status', []], ['PATCH', '/admin/reports/999999/ai-verification', []],
            ['PATCH', '/admin/users/999999/status', []], ['PATCH', '/admin/users/999999/roles', []],
            ['PUT', '/admin/roads/999999', []], ['PATCH', '/admin/roads/999999/status', []], ['PATCH', '/admin/roads/999999/verification', []],
            ['PUT', '/admin/ai/cameras/999999', []], ['PATCH', '/admin/ai/detections/999999/verification', []],
        ] as [$method, $uri, $payload]) {
            $this->call($method, $uri, $payload)->assertNotFound();
        }
    }

    public function test_admin_module_pages_render_with_empty_database_state(): void
    {
        config(['siaganow.bmkg_adm4' => 'not-configured']);
        $user = User::factory()->create();
        $user->adminRoles()->attach(AdminRole::query()->where('slug', 'super-admin')->value('id'));

        foreach ([
            'admin.alerts.index', 'admin.alerts.create', 'admin.zones.index', 'admin.zones.create',
            'admin.shelters.index', 'admin.shelters.create', 'admin.reports.index', 'admin.news.index',
            'admin.news.create', 'admin.users.index',
            'admin.ai.index', 'admin.roads.index', 'admin.roads.create', 'admin.audit.index', 'admin.weather',
        ] as $routeName) {
            $this->actingAs($user)->get(route($routeName))->assertOk();
        }
    }

    public function test_published_admin_article_is_available_to_public_api_with_simulation_label(): void
    {
        $user = User::factory()->create();
        $user->adminRoles()->attach(AdminRole::query()->where('slug', 'super-admin')->value('id'));

        $this->actingAs($user)->post(route('admin.news.store'), [
            'title' => 'Contoh edukasi kesiapsiagaan',
            'category' => 'Edukasi',
            'summary' => 'Konten demonstrasi.',
            'body' => 'Ini bukan laporan kejadian aktual.',
            'publication_status' => 'published',
            'is_simulation' => '1',
        ])->assertRedirect();

        $this->assertDatabaseHas('news_articles', [
            'title' => 'Contoh edukasi kesiapsiagaan',
            'publication_status' => 'published',
            'is_simulation' => true,
        ]);

        $this->getJson('/api/news')
            ->assertOk()
            ->assertJsonPath('data.0.is_simulated', true)
            ->assertJsonPath('data.0.source', 'Contoh Data SiagaNow');
    }

    public function test_public_article_image_url_uses_the_current_request_host(): void
    {
        Storage::fake('public');
        Storage::disk('public')->put('news/flood.jpg', 'image-bytes');

        $article = NewsArticle::query()->create([
            'title' => 'Banjir historis dengan foto',
            'slug' => 'banjir-historis-dengan-foto',
            'category' => 'Banjir',
            'summary' => 'Ringkasan historis.',
            'body' => 'Laporan historis.',
            'image_path' => 'news/flood.jpg',
            'source_name' => 'BNPB',
            'source_url' => 'https://bnpb.go.id/berita',
            'is_simulation' => false,
            'publication_status' => 'published',
            'published_at' => now(),
        ]);

        $this->getJson('http://192.168.1.25:8000/api/news')
            ->assertOk()
            ->assertJsonPath('data.0.image_url', 'http://192.168.1.25:8000/media/berita/'.$article->id);
    }
}
