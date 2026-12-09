<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            // Saklar HR/Super Admin: apakah karyawan ini boleh melihat estimasi
            // gaji berjalannya sendiri. Default false agar tidak bocor sebelum
            // HR memutuskan (bisa semua / sebagian / tidak).
            $table->boolean('estimasi_gaji_visible')->default(false)->after('auto_finalize_payroll');
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn('estimasi_gaji_visible');
        });
    }
};
