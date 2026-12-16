<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('ai_camera_sources', function (Blueprint $table) {
            $table->json('monitoring_state')->nullable();
        });
        Schema::table('ai_detections', function (Blueprint $table) {
            $table->decimal('water_level_cm', 10, 3)->nullable();
            $table->boolean('is_simulation')->default(false);
            $table->string('model_name', 120)->nullable();
            $table->string('model_version', 80)->nullable();
            $table->json('detection_metadata')->nullable();
        });
        Schema::create('flood_alert_events', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignId('camera_source_id')->constrained('ai_camera_sources');
            $table->foreignId('detection_id')->unique()->constrained('ai_detections');
            $table->string('previous_status', 20);
            $table->string('status', 20);
            $table->string('location');
            $table->decimal('water_level_cm', 10, 3)->nullable();
            $table->timestamp('observed_at');
            $table->string('delivery_status', 40);
            $table->string('provider_message_id')->nullable();
            $table->string('error_code')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('flood_alert_events');
        Schema::table('ai_detections', fn (Blueprint $table) => $table->dropColumn(['water_level_cm', 'is_simulation', 'model_name', 'model_version', 'detection_metadata']));
        Schema::table('ai_camera_sources', fn (Blueprint $table) => $table->dropColumn('monitoring_state'));
    }
};
