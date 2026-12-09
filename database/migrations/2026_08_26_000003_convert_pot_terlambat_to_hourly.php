<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * M19: ubah komponen potongan telat ke perhitungan per-jam + tambah komponen
 * Pot Pulang Cepat. Hanya menyentuh dua baris ini — TIDAK mengubah tarif
 * (default_rate) komponen lain, sehingga nominal yang sudah disesuaikan HR di
 * production tetap aman. (Bandingkan: menjalankan PayrollComponentSeeder akan
 * mereset semua default_rate — karena itu upgrade produksi pakai migrasi ini,
 * bukan seed.)
 *
 * Instalasi baru / test DB tidak terpengaruh: katalog di sana diisi
 * PayrollComponentSeeder yang metodenya sudah per_jam sejak awal.
 */
return new class extends Migration
{
    public function up(): void
    {
        // Hanya untuk instalasi yang katalognya sudah terisi (upgrade).
        if (! DB::table('payroll_components')->where('code', 'pot_terlambat')->exists()) {
            return;
        }

        // Tidak mengubah default_rate — hanya metode perhitungannya.
        DB::table('payroll_components')
            ->where('code', 'pot_terlambat')
            ->update(['metode' => 'per_jam', 'updated_at' => now()]);

        if (! DB::table('payroll_components')->where('code', 'pot_pulang_cepat')->exists()) {
            DB::table('payroll_components')->insert([
                'code' => 'pot_pulang_cepat',
                'nama' => 'Pot Pulang Cepat',
                'tipe' => 'deduction',
                'metode' => 'per_jam',
                'default_rate' => 10000,
                'grup' => 'utama',
                'urutan' => 205,
                'aktif' => true,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }
    }

    public function down(): void
    {
        DB::table('payroll_components')->where('code', 'pot_pulang_cepat')->delete();

        DB::table('payroll_components')
            ->where('code', 'pot_terlambat')
            ->update(['metode' => 'per_kejadian', 'updated_at' => now()]);
    }
};
