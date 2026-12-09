<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('attendances', function (Blueprint $table) {
            $table->string('ip_in', 45)->nullable()->after('distance_in_meter');
            $table->string('ip_kembali', 45)->nullable()->after('distance_kembali_meter');
            $table->string('ip_out', 45)->nullable()->after('distance_out_meter');
        });
    }

    public function down(): void
    {
        Schema::table('attendances', function (Blueprint $table) {
            $table->dropColumn(['ip_in', 'ip_kembali', 'ip_out']);
        });
    }
};
