<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('attendances', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();

            // Cabang tempat absen dilakukan (bisa beda dari users.branch_id saat visit).
            // NULL saat WFH.
            $table->foreignId('branch_id')->nullable()->constrained('branches')->nullOnDelete();

            $table->date('tanggal');

            // App\Enums\AttendanceType: office | wfh | visit
            $table->string('type', 10)->default('office');

            // --- Check-in ---
            $table->dateTime('waktu_in')->nullable();
            $table->string('foto_in_path')->nullable();
            $table->decimal('lat_in', 10, 7)->nullable();
            $table->decimal('lng_in', 10, 7)->nullable();
            $table->decimal('accuracy_in_meter', 8, 2)->nullable();
            $table->unsignedInteger('distance_in_meter')->nullable();

            // --- Check-out ---
            $table->dateTime('waktu_out')->nullable();
            $table->string('foto_out_path')->nullable();
            $table->decimal('lat_out', 10, 7)->nullable();
            $table->decimal('lng_out', 10, 7)->nullable();
            $table->decimal('accuracy_out_meter', 8, 2)->nullable();
            $table->unsignedInteger('distance_out_meter')->nullable();

            // App\Enums\AttendanceStatus: hadir | telat | pulang_cepat | alpha | izin | cuti
            $table->string('status', 20)->default('hadir');
            $table->unsignedSmallInteger('late_minutes')->default(0);
            $table->unsignedSmallInteger('early_leave_minutes')->default(0);
            $table->unsignedInteger('work_minutes')->nullable();

            // Ditandai saat akurasi GPS mencurigakan / jarak anomali, untuk ditinjau HR.
            $table->boolean('is_flagged')->default(false);
            $table->text('flag_reason')->nullable();

            $table->text('catatan')->nullable();
            $table->timestamps();

            // Kunci utama integritas: satu baris absensi per user per hari.
            $table->unique(['user_id', 'tanggal']);
            $table->index(['tanggal', 'status']);
            $table->index(['branch_id', 'tanggal']);
            $table->index('is_flagged');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('attendances');
    }
};
