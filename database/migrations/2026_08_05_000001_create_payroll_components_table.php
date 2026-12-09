<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('payroll_components', function (Blueprint $table) {
            $table->id();

            // Kode stabil dipakai mesin payroll, mis. 'uang_makan', 'pot_terlambat'.
            $table->string('code', 40)->unique();
            $table->string('nama');

            // App\Enums\PayrollComponentType: earning | deduction
            $table->string('tipe', 20);

            // App\Enums\PayrollComponentMethod:
            //   prorata_pokok | per_hari_masuk | per_kejadian | tetap | manual
            $table->string('metode', 20);

            // Rate default perusahaan (mis. 11000 utk uang makan). Null bila
            // nilainya per-karyawan atau diinput manual.
            $table->unsignedBigInteger('default_rate')->nullable();

            // Pengelompokan tampilan slip: utama | tunjangan | bpjs
            $table->string('grup', 20)->nullable();

            $table->unsignedSmallInteger('urutan')->default(0);
            $table->boolean('aktif')->default(true);

            $table->timestamps();

            $table->index(['tipe', 'urutan']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('payroll_components');
    }
};
