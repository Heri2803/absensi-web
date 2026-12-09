<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Melengkapi tabel bawaan laravel-notification-channels/webpush dengan metadata
     * device, supaya satu user bisa punya banyak subscription yang bisa dibedakan
     * di dashboard HR ("status push per karyawan").
     */
    public function up(): void
    {
        Schema::table(config('webpush.table_name'), function (Blueprint $table) {
            $table->string('device_label')->nullable()->after('content_encoding');
            $table->string('user_agent', 500)->nullable()->after('device_label');
            $table->timestamp('last_used_at')->nullable()->after('user_agent');
        });
    }

    public function down(): void
    {
        Schema::table(config('webpush.table_name'), function (Blueprint $table) {
            $table->dropColumn(['device_label', 'user_agent', 'last_used_at']);
        });
    }
};
