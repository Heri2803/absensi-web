<?php

namespace Database\Seeders;

use App\Models\Branch;
use Illuminate\Database\Seeder;

class BranchSeeder extends Seeder
{
    public function run(): void
    {
        $branches = [
            [
                'nama_cabang' => 'Kantor Pusat Jakarta',
                'kode' => 'JKT',
                'alamat' => 'Jl. Jenderal Sudirman Kav. 52-53, Jakarta Selatan',
                'latitude' => -6.2249000,
                'longitude' => 106.8090000,
                'radius_meter' => 100,
            ],
            [
                'nama_cabang' => 'Cabang Bandung',
                'kode' => 'BDG',
                'alamat' => 'Jl. Asia Afrika No. 8, Bandung',
                'latitude' => -6.9214000,
                'longitude' => 107.6070000,
                'radius_meter' => 150,
            ],
        ];

        foreach ($branches as $branch) {
            Branch::updateOrCreate(['kode' => $branch['kode']], $branch);
        }
    }
}
