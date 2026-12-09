<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('nip', 30)->unique()->nullable()->after('id');

            // Cabang home base. Absen visit ke cabang lain disimpan di attendances.branch_id.
            $table->foreignId('branch_id')->nullable()->after('email')
                ->constrained('branches')->nullOnDelete();

            // Hierarki atasan-bawahan; dasar approval flow berbasis tim.
            $table->foreignId('supervisor_id')->nullable()->after('branch_id')
                ->constrained('users')->nullOnDelete();

            $table->string('jabatan')->nullable()->after('supervisor_id');
            $table->string('phone', 30)->nullable()->after('jabatan');
            $table->string('avatar_path')->nullable()->after('phone');
            $table->date('joined_at')->nullable()->after('avatar_path');
            $table->boolean('is_active')->default(true)->after('joined_at');

            $table->index(['branch_id', 'is_active']);
        });
    }

    public function down(): void
    {
        // Urutan wajib: constraint -> index -> kolom. MySQL menolak drop index yang
        // masih dipakai foreign key, dan menolak drop index yang kolomnya sudah hilang.
        Schema::table('users', function (Blueprint $table) {
            $table->dropForeign(['supervisor_id']);
            $table->dropForeign(['branch_id']);
        });

        Schema::table('users', function (Blueprint $table) {
            $table->dropIndex(['branch_id', 'is_active']);
        });

        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn([
                'nip', 'branch_id', 'supervisor_id', 'jabatan',
                'phone', 'avatar_path', 'joined_at', 'is_active',
            ]);
        });
    }
};
