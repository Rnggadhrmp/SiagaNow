<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('family_reports', function (Blueprint $table) {
            $table->id();
            $table->foreignId('family_group_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('family_member_id')->nullable()->constrained()->cascadeOnDelete();
            $table->boolean('share_phone')->default(false);
            $table->string('safety_status', 12)->nullable();
            $table->string('message', 250)->nullable();
            $table->dateTime('confirmed_at')->nullable();
            $table->dateTime('expires_at')->nullable();
            $table->string('request_id', 100)->nullable();
            $table->unique(['family_group_id', 'user_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('family_reports');
    }
};
