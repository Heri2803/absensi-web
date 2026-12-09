<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Mapping tool dipindah dari per-role ke per-karyawan (M16 #3). Mapping lama
 * berbasis role dibuang total sesuai keputusan.
 */
return new class extends Migration
{
    public function up(): void
    {
        DB::table('job_tool_mappings')->delete();

        // FK role_id memakai index unik (role_id, url_domain), jadi FK harus
        // dilepas dulu sebelum index-nya bisa di-drop.
        Schema::table('job_tool_mappings', function (Blueprint $table) {
            $table->dropForeign(['role_id']);
            $table->dropUnique(['role_id', 'url_domain']);
            $table->dropColumn('role_id');
        });

        Schema::table('job_tool_mappings', function (Blueprint $table) {
            $table->foreignId('user_id')->after('id')->constrained('users')->cascadeOnDelete();
            $table->unique(['user_id', 'url_domain']);
        });
    }

    public function down(): void
    {
        $rolesTable = config('permission.table_names.roles');

        DB::table('job_tool_mappings')->delete();

        Schema::table('job_tool_mappings', function (Blueprint $table) {
            $table->dropForeign(['user_id']);
            $table->dropUnique(['user_id', 'url_domain']);
            $table->dropColumn('user_id');
        });

        Schema::table('job_tool_mappings', function (Blueprint $table) use ($rolesTable) {
            $table->foreignId('role_id')->nullable()->after('id')->constrained($rolesTable)->cascadeOnDelete();
            $table->unique(['role_id', 'url_domain']);
        });
    }
};
