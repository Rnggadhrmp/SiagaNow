<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('flood_alert_events', function (Blueprint $table) {
            $table->foreignId('camera_source_id')->nullable()->change();
            $table->foreignId('detection_id')->nullable()->change();
            $table->string('source', 60)->default('ai_webcam');
            $table->text('message')->nullable();
        });

        Schema::create('manual_flood_permission_ownership', function (Blueprint $table) {
            $table->unsignedBigInteger('role_id')->primary();
            $table->json('permissions_after');
        });

        DB::transaction(function () {
            $role = DB::table('admin_roles')->where('slug', 'disaster-officer')->lockForUpdate()->first();
            $permissions = json_decode($role?->permissions ?? '[]', true) ?: [];
            if (in_array('flood.simulate', $permissions, true)
                || (! in_array('*', $permissions, true) && ! in_array('alerts.manage', $permissions, true))) {
                return;
            }
            $permissions[] = 'flood.simulate';
            $encoded = json_encode($permissions, JSON_THROW_ON_ERROR);
            DB::table('admin_roles')->where('id', $role->id)->update(['permissions' => $encoded]);
            DB::table('manual_flood_permission_ownership')->insert(['role_id' => $role->id, 'permissions_after' => $encoded]);
        });
    }

    public function down(): void
    {
        if (DB::table('flood_alert_events')->whereNull('camera_source_id')->orWhereNull('detection_id')->exists()) {
            throw new RuntimeException('Manual flood alerts require nullable relationships. Preserve the rows and use the documented forward recovery.');
        }

        Schema::table('flood_alert_events', function (Blueprint $table) {
            $table->dropColumn(['source', 'message']);
            $table->foreignId('camera_source_id')->nullable(false)->change();
            $table->foreignId('detection_id')->nullable(false)->change();
        });

        // Historical runs never recorded ownership. Changed permission sets also require explicit reconciliation.
        if (Schema::hasTable('manual_flood_permission_ownership')) {
            DB::transaction(function () {
                $role = DB::table('admin_roles')->where('slug', 'disaster-officer')->lockForUpdate()->first();
                $owned = $role ? DB::table('manual_flood_permission_ownership')->where('role_id', $role->id)->first() : null;
                if ($owned && json_decode($role->permissions, true) === json_decode($owned->permissions_after, true)) {
                    $permissions = array_values(array_diff(json_decode($role->permissions, true), ['flood.simulate']));
                    DB::table('admin_roles')->where('id', $role->id)->update(['permissions' => json_encode($permissions, JSON_THROW_ON_ERROR)]);
                }
            });
            Schema::drop('manual_flood_permission_ownership');
        }
    }
};
