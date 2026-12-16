<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('news_articles', 'location')) {
            Schema::table('news_articles', function (Blueprint $table): void {
                $table->string('location', 120)->nullable()->after('category');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('news_articles', 'location')) {
            Schema::table('news_articles', function (Blueprint $table): void {
                $table->dropColumn('location');
            });
        }
    }
};
