<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        $mysql = in_array(Schema::getConnection()->getDriverName(), ['mysql', 'mariadb'], true);
        Schema::create('report_submission_keys', function (Blueprint $table) use ($mysql) {
            if ($mysql) {
                $table->engine = 'InnoDB';
            }
            $table->id();
            $table->foreignId('user_id');
            $operation = $table->string('operation', 32);
            $table->binary('key_uuid', 16, fixed: true);
            $table->unsignedSmallInteger('fingerprint_version');
            $keyId = $table->string('fingerprint_key_id', 32);
            if ($mysql) {
                $operation->charset('ascii')->collation('ascii_bin');
                $keyId->charset('ascii')->collation('ascii_bin');
            }
            $table->binary('payload_hmac', 32, fixed: true);
            $table->foreignId('report_id')->nullable();
            $table->dateTime('created_at', 6);
            $table->dateTime('committed_at', 6)->nullable();
            $table->unique(['user_id', 'operation', 'key_uuid'], 'uq_report_submission_owner_op_key');
            $table->unique('report_id', 'uq_report_submission_report_id');
            $table->foreign('user_id', 'fk_report_submission_user')->references('id')->on('users')->cascadeOnDelete();
            $table->foreign('report_id', 'fk_report_submission_report')->references('id')->on('disaster_reports')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('report_submission_keys');
    }
};
