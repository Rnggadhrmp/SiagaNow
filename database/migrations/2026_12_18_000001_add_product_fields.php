<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', fn (Blueprint $table) => $table->string('avatar_path')->nullable());
        Schema::table('family_groups', fn (Blueprint $table) => $table->json('meeting_point')->nullable());
        Schema::table('shelters', function (Blueprint $table): void {
            $table->unsignedInteger('occupied')->nullable();
            $table->json('facilities')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('shelters', fn (Blueprint $table) => $table->dropColumn(['occupied', 'facilities']));
        Schema::table('family_groups', fn (Blueprint $table) => $table->dropColumn('meeting_point'));
        Schema::table('users', fn (Blueprint $table) => $table->dropColumn('avatar_path'));
    }
};
