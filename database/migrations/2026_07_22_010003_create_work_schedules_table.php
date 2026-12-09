<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('work_schedules', function (Blueprint $table) {
            $table->id();
            $table->string('nama');

            // NULL = jadwal default global. Terisi = override khusus cabang tsb.
            $table->foreignId('branch_id')->nullable()->constrained('branches')->cascadeOnDelete();

            $table->time('jam_masuk')->default('08:00:00');
            $table->time('jam_pulang')->default('17:00:00');

            // Menit toleransi sebelum status dihitung "telat".
            $table->unsignedSmallInteger('toleransi_menit')->default(10);

            // ISO-8601: 1=Senin ... 7=Minggu. Contoh: [1,2,3,4,5]
            $table->json('hari_kerja');

            $table->boolean('is_active')->default(true);
            $table->timestamps();

            $table->index(['branch_id', 'is_active']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('work_schedules');
    }
};
