<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Nilai komponen yang berbeda per karyawan (enrollment). Baris ada = komponen
 * berlaku untuk karyawan itu. Gaji pokok penuh tetap di users.gaji_pokok.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('payroll_component_user', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('payroll_component_id')->constrained('payroll_components')->cascadeOnDelete();

            // Nominal tetap khusus karyawan ini (mis. T. BPJS Kesehatan 51.000,
            // Telepon). Dipakai komponen bermetode 'tetap'.
            $table->unsignedBigInteger('nominal')->nullable();

            // Override rate perusahaan bila berbeda untuk karyawan ini.
            $table->unsignedBigInteger('rate_override')->nullable();

            $table->boolean('aktif')->default(true);
            $table->timestamps();

            $table->unique(['user_id', 'payroll_component_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('payroll_component_user');
    }
};
