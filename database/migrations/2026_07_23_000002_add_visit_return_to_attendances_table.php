<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * M9: mendukung visit "sebagian" dengan aksi "Absen Kembali ke Kantor"
     * (event ketiga di tengah in/out), plus penanda check-out otomatis oleh
     * sistem.
     */
    public function up(): void
    {
        Schema::table('attendances', function (Blueprint $table) {
            // Menautkan absensi ke pengajuan yang mendasarinya, supaya command
            // auto-checkout tahu mode durasi & jam kembalinya tanpa menebak.
            $table->foreignId('special_request_id')->nullable()->after('branch_id')
                ->constrained('special_requests')->nullOnDelete();

            // Waktu pulang diisi sistem, bukan karyawan (tanpa foto/GPS).
            $table->boolean('is_auto_checkout')->default(false)->after('work_minutes');

            // --- Event "Absen Kembali ke Kantor" (visit sebagian) ---
            $table->dateTime('waktu_kembali')->nullable()->after('is_auto_checkout');
            $table->string('foto_kembali_path')->nullable()->after('waktu_kembali');
            $table->decimal('lat_kembali', 10, 7)->nullable()->after('foto_kembali_path');
            $table->decimal('lng_kembali', 10, 7)->nullable()->after('lat_kembali');
            $table->decimal('accuracy_kembali_meter', 8, 2)->nullable()->after('lng_kembali');
            $table->unsignedInteger('distance_kembali_meter')->nullable()->after('accuracy_kembali_meter');
        });
    }

    public function down(): void
    {
        Schema::table('attendances', function (Blueprint $table) {
            $table->dropConstrainedForeignId('special_request_id');
            $table->dropColumn([
                'is_auto_checkout', 'waktu_kembali', 'foto_kembali_path',
                'lat_kembali', 'lng_kembali', 'accuracy_kembali_meter', 'distance_kembali_meter',
            ]);
        });
    }
};
