<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('flood_alert_events', function (Blueprint $table) {
            $table->timestamp('recovery_queued_at')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('flood_alert_events', function (Blueprint $table) {
            $table->dropColumn('recovery_queued_at');
        });
    }
};
