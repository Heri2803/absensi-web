<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('work_schedules', function (Blueprint $table) {
            // Toleransi pulang cepat (menit) per jadwal/cabang. Pulang sebelum
            // (jam_pulang - toleransi ini) baru dihitung pulang cepat, mirip
            // toleransi_menit untuk keterlambatan. Default 0 = tanpa toleransi.
            $table->unsignedSmallInteger('toleransi_pulang_menit')->default(0)->after('toleransi_menit');
        });
    }

    public function down(): void
    {
        Schema::table('work_schedules', function (Blueprint $table) {
            $table->dropColumn('toleransi_pulang_menit');
        });
    }
};
