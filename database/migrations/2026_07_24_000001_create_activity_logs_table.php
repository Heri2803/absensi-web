<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('activity_logs', function (Blueprint $table) {
            $table->id();

            // Pelaku. NULL = tindakan sistem (command terjadwal, seeder) yang
            // tidak dijalankan oleh user login.
            $table->foreignId('user_id')->nullable()
                ->constrained('users')->nullOnDelete();

            // Slug jenis kejadian, mis. 'login', 'cuti-disetujui', 'absen-masuk'.
            $table->string('event', 50);

            // Kalimat siap tampil (Bahasa Indonesia).
            $table->string('description', 255);

            // Objek yang dikenai tindakan (morph), mis. LeaveRequest #12.
            $table->nullableMorphs('subject');

            // Detail tambahan, mis. daftar kolom yang berubah.
            $table->json('properties')->nullable();

            $table->string('ip_address', 45)->nullable();

            $table->timestamp('created_at')->nullable();

            $table->index(['user_id', 'created_at']);
            $table->index(['event', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('activity_logs');
    }
};
