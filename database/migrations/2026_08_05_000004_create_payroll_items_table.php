<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Baris-baris slip. Identitas komponen di-snapshot (code/nama/tipe) agar slip
 * lama tetap utuh walau katalog payroll_components diubah kemudian.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('payroll_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('payroll_id')->constrained('payrolls')->cascadeOnDelete();
            $table->foreignId('payroll_component_id')->nullable()->constrained('payroll_components')->nullOnDelete();

            // Snapshot identitas komponen.
            $table->string('code', 40);
            $table->string('nama');
            $table->string('tipe', 20); // earning | deduction

            // Rincian "qty × rate" bila ada (mis. 26 × 11.000).
            $table->decimal('rincian_qty', 8, 2)->nullable();
            $table->unsignedBigInteger('rincian_rate')->nullable();
            $table->unsignedBigInteger('jumlah')->default(0); // selalu positif; tipe menentukan tambah/kurang

            $table->unsignedSmallInteger('urutan')->default(0);
            $table->timestamps();

            $table->index(['payroll_id', 'tipe']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('payroll_items');
    }
};
