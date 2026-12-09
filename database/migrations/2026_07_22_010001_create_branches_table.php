<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('branches', function (Blueprint $table) {
            $table->id();
            $table->string('nama_cabang');
            $table->string('kode', 20)->unique()->nullable();
            $table->text('alamat')->nullable();

            // Presisi 7 desimal ~ 1.1 cm, cukup untuk geofence.
            $table->decimal('latitude', 10, 7);
            $table->decimal('longitude', 10, 7);

            // Divalidasi 20-500 m di layer aplikasi (FormRequest / Livewire rule).
            $table->unsignedSmallInteger('radius_meter')->default(100);

            $table->boolean('is_active')->default(true);
            $table->timestamps();
            $table->softDeletes();

            $table->index('is_active');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('branches');
    }
};
