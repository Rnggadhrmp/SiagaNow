<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('flood_alert_events', function (Blueprint $table) {
            $table->uuid('idempotency_key')->nullable()->unique();
        });

        Schema::create('flood_alert_event_reads', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignUuid('flood_alert_event_id')->constrained('flood_alert_events')->cascadeOnDelete();
            $table->timestamp('read_at');
            $table->timestamps();
            $table->unique(['user_id', 'flood_alert_event_id'], 'flood_event_reads_user_event_unique');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('flood_alert_event_reads');
        Schema::table('flood_alert_events', fn (Blueprint $table) => $table->dropUnique(['idempotency_key']));
        Schema::table('flood_alert_events', fn (Blueprint $table) => $table->dropColumn('idempotency_key'));
    }
};
