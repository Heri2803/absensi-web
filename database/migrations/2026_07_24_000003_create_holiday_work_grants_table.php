<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('holiday_work_grants', function (Blueprint $table) {
            $table->id();

            // User yang diberi izin masuk pada hari libur / hari non-kerja.
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->date('tanggal');
            $table->foreignId('granted_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('alasan')->nullable();

            $table->timestamps();

            // Satu grant per user per tanggal.
            $table->unique(['user_id', 'tanggal']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('holiday_work_grants');
    }
};
