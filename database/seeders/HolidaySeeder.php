<?php

namespace Database\Seeders;

use App\Models\Holiday;
use Illuminate\Database\Seeder;

class HolidaySeeder extends Seeder
{
    /**
     * Hanya libur nasional bertanggal tetap yang di-seed. Hari raya yang
     * mengikuti kalender lunar (Idulfitri, Iduladha, Nyepi, Waisak, dst.) dan
     * cuti bersama berubah tiap tahun dan harus diinput HR lewat HolidayManager.
     */
    public function run(): void
    {
        $tahun = now()->year;

        $fixed = [
            '01-01' => 'Tahun Baru Masehi',
            '05-01' => 'Hari Buruh Internasional',
            '06-01' => 'Hari Lahir Pancasila',
            '08-17' => 'Hari Kemerdekaan RI',
            '12-25' => 'Hari Raya Natal',
        ];

        foreach ($fixed as $tanggal => $nama) {
            Holiday::updateOrCreate(
                ['tanggal' => "{$tahun}-{$tanggal}"],
                ['nama' => $nama, 'is_cuti_bersama' => false]
            );
        }
    }
}
