<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Data bank karyawan untuk export gaji ke template Bank Mandiri KOPRA.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('bank_code', 11)->nullable()->after('auto_finalize_payroll'); // SWIFT (config/kopra_banks)
            $table->string('bank_account_no', 40)->nullable()->after('bank_code');
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn(['bank_code', 'bank_account_no']);
        });
    }
};
