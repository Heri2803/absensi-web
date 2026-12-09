<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Gaji dipindah dari per-role ke per-user (M16 #1).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->unsignedBigInteger('gaji_pokok')->default(0)->after('joined_at');
        });

        Schema::dropIfExists('role_salaries');
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn('gaji_pokok');
        });

        Schema::create('role_salaries', function (Blueprint $table) {
            $table->id();
            $table->foreignId('role_id')->unique()->constrained('roles')->cascadeOnDelete();
            $table->unsignedBigInteger('gaji_pokok')->default(0);
            $table->timestamps();
        });
    }
};
