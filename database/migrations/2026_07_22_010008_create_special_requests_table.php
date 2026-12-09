<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('special_requests', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();

            // App\Enums\SpecialRequestType: visit_cabang | wfh
            $table->string('jenis', 20);

            // Cabang tujuan; wajib untuk visit_cabang, NULL untuk wfh.
            $table->foreignId('branch_id')->nullable()->constrained('branches')->nullOnDelete();

            // Rentang tanggal agar WFH beberapa hari cukup satu pengajuan.
            $table->date('tanggal_mulai');
            $table->date('tanggal_selesai');

            $table->text('alasan')->nullable();

            // App\Enums\RequestStatus: pending | approved | rejected | cancelled
            $table->string('status', 20)->default('pending');

            $table->foreignId('approved_by')->nullable()->constrained('users')->nullOnDelete();
            $table->dateTime('approved_at')->nullable();
            $table->text('rejection_reason')->nullable();

            $table->timestamps();

            $table->index(['user_id', 'status']);
            $table->index(['status', 'created_at']);
            // Dipakai AttendanceService untuk cek "ada approval aktif di tanggal ini?".
            $table->index(['tanggal_mulai', 'tanggal_selesai']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('special_requests');
    }
};
