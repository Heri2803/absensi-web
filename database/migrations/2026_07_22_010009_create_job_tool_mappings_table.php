<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        $rolesTable = config('permission.table_names.roles');

        Schema::create('job_tool_mappings', function (Blueprint $table) use ($rolesTable) {
            $table->id();

            // NULL = tool berlaku untuk semua role.
            $table->foreignId('role_id')->nullable()->constrained($rolesTable)->cascadeOnDelete();

            $table->string('nama_tool');

            // Host tanpa skema/www, mis. "ads.tiktok.com". Dicocokkan oleh ToolActivityService.
            $table->string('url_domain', 191);

            $table->string('icon')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            $table->unique(['role_id', 'url_domain']);
            $table->index('url_domain');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('job_tool_mappings');
    }
};
