<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Header slip gaji — 1 baris per karyawan per periode. Menyimpan snapshot dasar
 * perhitungan agar slip bisa direproduksi identik & tidak berubah surut.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('payrolls', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();

            // Periode "gaji bulan X": bulan 8 = 26 Jul – 25 Agu.
            $table->unsignedSmallInteger('tahun');
            $table->unsignedTinyInteger('bulan');
            $table->date('periode_mulai');
            $table->date('periode_selesai');

            // Snapshot dasar gaji pokok (reproducible walau users.gaji_pokok berubah).
            $table->unsignedSmallInteger('basis_hari')->default(26);
            $table->unsignedBigInteger('gaji_pokok_penuh')->default(0);

            // Rincian hari (transparansi + audit). Pengali gaji pokok =
            // min(hari_masuk + hari_libur_dibayar + hari_cuti_dibayar, basis_hari).
            $table->unsignedSmallInteger('hari_masuk')->default(0);
            $table->unsignedSmallInteger('hari_libur_dibayar')->default(0); // tanggal merah nasional non-Minggu
            $table->unsignedSmallInteger('hari_cuti_dibayar')->default(0);  // cuti/izin/sakit disetujui

            $table->unsignedBigInteger('total_penerimaan')->default(0);
            $table->unsignedBigInteger('total_potongan')->default(0);
            $table->unsignedBigInteger('total_ditransfer')->default(0); // dibulatkan ke Rp100

            // App\Enums\PayrollStatus: draft | final | paid
            $table->string('status', 20)->default('draft');
            $table->text('catatan')->nullable();

            $table->foreignId('generated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->dateTime('generated_at')->nullable();
            $table->foreignId('approved_by')->nullable()->constrained('users')->nullOnDelete();
            $table->dateTime('approved_at')->nullable();
            $table->dateTime('paid_at')->nullable();

            $table->timestamps();

            $table->unique(['user_id', 'tahun', 'bulan']);
            $table->index(['tahun', 'bulan', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('payrolls');
    }
};
