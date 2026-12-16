<?php

namespace Tests\Feature;

use Illuminate\Database\Migrations\Migration;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use RuntimeException;
use Tests\TestCase;

class ManualFloodPermissionOwnershipTest extends TestCase
{
    use RefreshDatabase;

    public function test_migration_owned_permission_is_reversible_and_can_be_reapplied(): void
    {
        $migration = $this->migration();
        for ($iteration = 0; $iteration < 2; $iteration++) {
            $this->assertTrue($this->hasPermission());
            $this->assertSame(1, DB::table('manual_flood_permission_ownership')->count());
            $migration->down();
            $this->assertFalse($this->hasPermission());
            $this->assertFalse(Schema::hasTable('manual_flood_permission_ownership'));
            $migration->up();
        }
    }

    public function test_existing_and_legacy_untracked_permissions_survive_rollback(): void
    {
        $migration = $this->migration();
        // Simulate a historical installation with no ownership marker.
        Schema::drop('manual_flood_permission_ownership');
        $migration->down();
        $this->assertTrue($this->hasPermission());

        // A fresh up run must leave the independently existing grant untracked.
        $migration->up();
        $this->assertSame(0, DB::table('manual_flood_permission_ownership')->count());
        $migration->down();
        $this->assertTrue($this->hasPermission());
    }

    public function test_changed_permissions_are_preserved_conservatively(): void
    {
        $role = fn () => DB::table('admin_roles')->where('slug', 'disaster-officer');
        $permissions = json_decode($role()->value('permissions'), true, flags: JSON_THROW_ON_ERROR);
        $permissions[] = 'synthetic.independent.permission';
        $role()->update(['permissions' => json_encode($permissions, JSON_THROW_ON_ERROR)]);

        $this->migration()->down();

        $this->assertSame($permissions, json_decode($role()->value('permissions'), true, flags: JSON_THROW_ON_ERROR));
    }

    public function test_null_manual_alert_refuses_rollback_before_mutating_schema_or_grants(): void
    {
        DB::table('flood_alert_events')->insert([
            'id' => '1610c3be-b75e-4527-a79b-39db00000001',
            'camera_source_id' => null, 'detection_id' => null,
            'previous_status' => 'manual', 'status' => 'danger', 'location' => 'Synthetic alert',
            'source' => 'admin_manual_simulation', 'message' => 'Preserve this alert',
            'observed_at' => now(), 'delivery_status' => 'pending',
        ]);

        try {
            $this->migration()->down();
            $this->fail('Expected the rollback to reject a nullable relationship.');
        } catch (RuntimeException $exception) {
            $this->assertStringContainsString('use the documented forward recovery', $exception->getMessage());
        }

        $this->assertTrue(Schema::hasColumns('flood_alert_events', ['source', 'message']));
        $this->assertDatabaseHas('flood_alert_events', ['message' => 'Preserve this alert']);
        $this->assertSame(1, DB::table('manual_flood_permission_ownership')->count());
        $this->assertTrue($this->hasPermission());
    }

    private function migration(): Migration
    {
        return require database_path('migrations/2026_11_23_000001_add_manual_flood_simulation_events.php');
    }

    private function hasPermission(): bool
    {
        $permissions = DB::table('admin_roles')->where('slug', 'disaster-officer')->value('permissions');

        return in_array('flood.simulate', json_decode($permissions, true, flags: JSON_THROW_ON_ERROR), true);
    }
}
