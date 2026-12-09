<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('leave_balances', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->unsignedSmallInteger('tahun');

            $table->unsignedSmallInteger('total_cuti')->default(12);
            $table->unsignedSmallInteger('carried_over')->default(0);
            $table->unsignedSmallInteger('terpakai')->default(0);

            // `sisa` sengaja tidak disimpan sebagai kolom biasa agar tidak pernah
            // out-of-sync. Dihitung DB-side: total_cuti + carried_over - terpakai.
            $table->integer('sisa')->storedAs('total_cuti + carried_over - terpakai');

            $table->timestamps();

            $table->unique(['user_id', 'tahun']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('leave_balances');
    }
};
