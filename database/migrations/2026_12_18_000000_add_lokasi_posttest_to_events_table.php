<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('events', function (Blueprint $table) {
            $table->boolean('posttest_gps_wajib')->default(false);
            $table->decimal('posttest_lintang', 10, 7)->nullable();
            $table->decimal('posttest_bujur', 10, 7)->nullable();
            $table->unsignedInteger('posttest_radius_meter')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('events', function (Blueprint $table) {
            $table->dropColumn(['posttest_gps_wajib', 'posttest_lintang', 'posttest_bujur', 'posttest_radius_meter']);
        });
    }
};
