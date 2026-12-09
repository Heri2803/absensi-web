<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * M9: pengajuan WFH/visit kini membawa durasi (sehari / sebagian) dan —
     * khusus visit — titik lokasi tujuan yang di-pin di peta, menggantikan
     * pemilihan cabang. Kolom branch_id lama dibiarkan (nullable) untuk data
     * historis, tapi tidak dipakai lagi oleh alur baru.
     */
    public function up(): void
    {
        Schema::table('special_requests', function (Blueprint $table) {
            // App\Enums\DurasiMode: sehari | sebagian
            $table->string('durasi_mode', 10)->default('sehari')->after('jenis');

            // Hanya terisi untuk mode sebagian. jam_kembali = batas auto check-out.
            $table->time('jam_keluar')->nullable()->after('durasi_mode');
            $table->time('jam_kembali')->nullable()->after('jam_keluar');

            // Titik lokasi visit (pin peta) + radius geofence-nya sendiri.
            $table->decimal('lat', 10, 7)->nullable()->after('branch_id');
            $table->decimal('lng', 10, 7)->nullable()->after('lat');
            $table->unsignedSmallInteger('radius_meter')->nullable()->after('lng');
            $table->string('alamat', 500)->nullable()->after('radius_meter');
        });
    }

    public function down(): void
    {
        Schema::table('special_requests', function (Blueprint $table) {
            $table->dropColumn([
                'durasi_mode', 'jam_keluar', 'jam_kembali',
                'lat', 'lng', 'radius_meter', 'alamat',
            ]);
        });
    }
};
