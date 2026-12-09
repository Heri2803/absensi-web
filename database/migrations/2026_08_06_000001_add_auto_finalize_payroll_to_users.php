<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            // Bila true, payroll karyawan ini otomatis difinalkan oleh penjadwal
            // di akhir periode (tanpa review manual HR).
            $table->boolean('auto_finalize_payroll')->default(false)->after('gaji_pokok');
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn('auto_finalize_payroll');
        });
    }
};
