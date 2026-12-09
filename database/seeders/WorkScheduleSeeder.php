<?php

namespace Database\Seeders;

use App\Models\Branch;
use App\Models\WorkSchedule;
use Illuminate\Database\Seeder;

class WorkScheduleSeeder extends Seeder
{
    public function run(): void
    {
        // Jadwal global: 6 hari kerja Senin–Sabtu (operasional perusahaan).
        WorkSchedule::updateOrCreate(
            ['branch_id' => null, 'nama' => 'Jadwal Standar'],
            [
                'jam_masuk' => '08:00:00',
                'jam_pulang' => '17:00:00',
                'toleransi_menit' => 10,
                'hari_kerja' => [1, 2, 3, 4, 5, 6],
                'is_active' => true,
            ]
        );

        // Contoh override per cabang; Bandung masuk lebih siang & hanya 5 hari.
        $bandung = Branch::where('kode', 'BDG')->first();

        if ($bandung) {
            WorkSchedule::updateOrCreate(
                ['branch_id' => $bandung->id, 'nama' => 'Jadwal Cabang Bandung'],
                [
                    'jam_masuk' => '08:30:00',
                    'jam_pulang' => '17:30:00',
                    'toleransi_menit' => 15,
                    'hari_kerja' => [1, 2, 3, 4, 5],
                    'is_active' => true,
                ]
            );
        }
    }
}
