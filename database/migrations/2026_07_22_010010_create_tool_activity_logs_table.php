<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('tool_activity_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();

            // NULL saat domain belum di-mapping ke tool mana pun; domain mentah tetap
            // disimpan agar HR bisa menambahkan mapping baru secara retroaktif.
            $table->foreignId('job_tool_mapping_id')->nullable()
                ->constrained('job_tool_mappings')->nullOnDelete();

            $table->string('domain', 191);

            $table->date('tanggal');
            $table->dateTime('waktu_mulai');
            $table->dateTime('waktu_selesai')->nullable();

            // Detik (bukan menit) supaya agregasi harian tidak kehilangan presisi.
            $table->unsignedInteger('durasi_detik')->default(0);

            $table->timestamps();

            $table->index(['user_id', 'tanggal']);
            $table->index(['job_tool_mapping_id', 'tanggal']);
            $table->index(['tanggal', 'domain']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('tool_activity_logs');
    }
};
