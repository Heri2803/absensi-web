<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('leave_requests', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();

            // App\Enums\LeaveType: sakit | izin | cuti_tahunan
            $table->string('jenis', 20);

            $table->date('tanggal_mulai');
            $table->date('tanggal_selesai');

            // Hari kerja efektif (weekend + holidays sudah dikecualikan).
            // Hanya jenis cuti_tahunan yang memotong leave_balances.
            $table->unsignedSmallInteger('total_hari');

            $table->text('alasan');
            $table->string('lampiran_path')->nullable();

            // App\Enums\RequestStatus: pending | approved | rejected | cancelled
            $table->string('status', 20)->default('pending');

            $table->foreignId('approved_by')->nullable()->constrained('users')->nullOnDelete();
            $table->dateTime('approved_at')->nullable();
            $table->text('rejection_reason')->nullable();

            $table->timestamps();

            $table->index(['user_id', 'status']);
            $table->index(['status', 'created_at']);
            $table->index(['tanggal_mulai', 'tanggal_selesai']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('leave_requests');
    }
};
