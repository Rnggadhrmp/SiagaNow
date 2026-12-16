<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('flood_alert_events', function (Blueprint $table) {
            $table->index(['delivery_status', 'created_at'], 'flood_alert_events_delivery_created_idx');
            $table->index(['delivery_status', 'updated_at'], 'flood_alert_events_delivery_updated_idx');
        });
    }

    public function down(): void
    {
        Schema::table('flood_alert_events', function (Blueprint $table) {
            $table->dropIndex('flood_alert_events_delivery_created_idx');
            $table->dropIndex('flood_alert_events_delivery_updated_idx');
        });
    }
};
