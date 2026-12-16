<?php

namespace Tests\Feature;

use App\Models\AdminAlert;
use App\Models\AdminAuditLog;
use App\Models\AdminRole;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class AdminAlertEffectiveStatusTest extends TestCase
{
    use RefreshDatabase;

    public function test_active_alert_exclusions_are_visible_to_administrators(): void
    {
        $this->travelTo(Carbon::parse('2026-01-01T12:00:00Z'));
        $admin = User::factory()->create();
        $admin->adminRoles()->attach(AdminRole::where('slug', 'disaster-officer')->value('id'));
        $this->actingAs($admin);
        $future = $this->alert('Future fixture', ['starts_at' => now()->addSecond()]);
        $expired = $this->alert('Expired fixture', ['expires_at' => now()->subSecond()]);
        $edited = $this->alert('Edited fixture', ['verified_by' => $admin->id]);
        $this->put(route('admin.alerts.update', $edited), [
            ...$edited->only(['title', 'hazard_type', 'risk_level', 'affected_area', 'source_name', 'source_url']),
            'description' => 'Material change',
        ])->assertRedirect();
        $this->assertNull($edited->fresh()->verified_at);
        $this->getJson('/api/managed-alerts')->assertOk()->assertJsonCount(0, 'data');
        $results = [];
        foreach ([[$future, 'scheduled'], [$expired, 'expired'], [$edited, 'unverified']] as [$alert, $status]) {
            $view = $this->get(route('admin.alerts.edit', $alert))->assertOk();
            $html = $view->getContent();
            preg_match('~<div data-effective-status="[^"]+">.*?</div>~s', $html, $match);
            $results[] = [
                'fixture' => $alert->title, 'clock' => now()->toIso8601String(),
                'stored' => $alert->fresh()->getRawOriginal('status'), 'public' => false,
                'expected' => $status, 'excerpt' => $match[0] ?? null,
            ];
        }
        if ($path = getenv('IMP_ALERT_EVIDENCE')) {
            file_put_contents($path, json_encode($results, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE));
        }
        foreach ($results as $result) {
            $this->assertSame('active', $result['stored']);
            $this->assertStringContainsString('data-effective-status="'.$result['expected'].'"', $result['excerpt'] ?? '');
        }
    }

    public function test_sql_api_and_admin_agree_at_inclusive_boundaries_without_writes(): void
    {
        $this->travelTo(Carbon::parse('2026-01-01T12:00:00.500000Z'));
        $at = now();
        $base = $at->copy()->startOfSecond();
        $cases = [
            'draft' => ['draft', ['status' => 'draft']],
            'closed' => ['closed', ['status' => 'closed']],
            'scheduled' => ['scheduled', ['starts_at' => $base->copy()->addSecond()]],
            'start' => ['effective', ['starts_at' => $base]],
            'expiry' => ['effective', ['expires_at' => $base]],
            'expired' => ['expired', ['expires_at' => $base->copy()->subSecond()]],
            'open' => ['effective', []],
            'instant' => ['effective', ['starts_at' => $base, 'expires_at' => $base]],
            'unverified' => ['unverified', ['verified_at' => null, 'starts_at' => $base->copy()->addHour()]],
            'simulation' => ['simulation', ['is_simulation' => true, 'verified_at' => null]],
            'invalid_period' => ['invalid_period', ['starts_at' => $base->copy()->addHour(), 'expires_at' => $base]],
            'legacy_source' => ['effective', ['source_url' => '', 'verified_by' => null]],
        ];
        $expected = [];
        $evidence = [];
        foreach ($cases as $name => [$status, $options]) {
            $alert = $this->alert($name, $options)->fresh();
            $this->assertSame($status, $alert->effectiveStatus($at), $name);
            if ($status === 'effective') {
                $expected[] = $alert->id;
            }
            $evidence[] = [
                'case' => $name, 'stored' => $alert->status, 'effective' => $status,
                'starts_at' => $alert->starts_at?->toIso8601String(), 'expires_at' => $alert->expires_at?->toIso8601String(),
                'public' => $status === 'effective', 'evaluated_at' => $at->format('Y-m-d H:i:s.uP'),
            ];
        }

        $before = AdminAlert::orderBy('id')->get()->map->getRawOriginal()->all();
        $this->assertEqualsCanonicalizing($expected, AdminAlert::publiclyActive($at)->pluck('id')->all());
        $public = $this->getJson('/api/managed-alerts')->assertOk()->assertJsonCount(count($expected), 'data');
        $this->assertEqualsCanonicalizing($expected, array_column($public->json('data'), 'id'));

        $this->get(route('admin.alerts.index'))->assertRedirect(route('admin.login'));
        $admin = User::factory()->create();
        $admin->adminRoles()->attach(AdminRole::where('slug', 'disaster-officer')->value('id'));
        $list = $this->actingAs($admin)->get(route('admin.alerts.index', ['status' => 'active']))->assertOk()
            ->assertSee('Status tersimpan')->assertSee('Status efektif')->assertSee('Terjadwal')->assertSee('Kedaluwarsa')
            ->assertSee('Perlu verifikasi')->assertSee('Simulasi')->assertSee('Masa berlaku tidak valid')
            ->assertSee('2026-01-01 12:00:00');
        $this->assertTrue($list->viewData('alerts')->every(fn ($item) => $item->status === 'active'));
        $this->get(route('admin.dashboard'))->assertOk()
            ->assertViewHas('stats', fn ($stats) => $stats['activeAlerts'] === count($expected))
            ->assertSee('Peringatan efektif di feed publik');
        $this->assertSame($before, AdminAlert::orderBy('id')->get()->map->getRawOriginal()->all());
        $this->assertDatabaseCount('admin_audit_logs', 0);
        if ($path = getenv('IMP_ALERT_MATRIX')) {
            file_put_contents($path, json_encode($evidence, JSON_THROW_ON_ERROR));
        }
    }

    public function test_activation_remains_allowed_for_scheduled_and_expired_reviewed_alerts(): void
    {
        $this->travelTo(Carbon::parse('2026-01-01T12:00:00Z'));
        $admin = User::factory()->create();
        $admin->adminRoles()->attach(AdminRole::where('slug', 'disaster-officer')->value('id'));
        $this->actingAs($admin);
        foreach ([
            'scheduled' => ['starts_at' => now()->addHour()],
            'expired' => ['expires_at' => now()->subHour()],
        ] as $status => $bounds) {
            $alert = $this->alert($status, ['status' => 'draft'] + $bounds);
            $this->patchJson(route('admin.alerts.status', $alert), ['status' => 'active'])->assertRedirect();
            $this->assertSame('active', $alert->fresh()->status);
            $this->assertSame($status, $alert->fresh()->effectiveStatus(now()));
        }
        $this->getJson('/api/managed-alerts')->assertOk()->assertJsonCount(0, 'data');
        $this->assertSame(2, AdminAuditLog::where('action', 'alert.status_changed')->count());
    }

    private function alert(string $title, array $options = []): AdminAlert
    {
        return AdminAlert::create($options + [
            'title' => $title, 'hazard_type' => 'Banjir', 'risk_level' => 'waspada',
            'description' => 'Synthetic description', 'affected_area' => 'Synthetic area',
            'source_name' => 'Synthetic source', 'source_url' => 'https://example.test/alert',
            'status' => 'active', 'verified_at' => now(), 'is_simulation' => false,
        ]);
    }
}
