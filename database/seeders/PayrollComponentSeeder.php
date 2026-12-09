<?php

namespace Database\Seeders;

use App\Enums\PayrollComponentMethod;
use App\Enums\PayrollComponentType;
use App\Models\PayrollComponent;
use Illuminate\Database\Seeder;

/**
 * Katalog komponen gaji PT Urban Kreasi Bersama, sesuai template slip.
 * Idempoten (updateOrCreate by code) — aman dijalankan berulang.
 */
class PayrollComponentSeeder extends Seeder
{
    public function run(): void
    {
        $E = PayrollComponentType::Earning->value;
        $D = PayrollComponentType::Deduction->value;

        $components = [
            // ------------------------------------------------ PENERIMAAN
            ['gaji_pokok',        'Gaji Pokok',            $E, PayrollComponentMethod::ProrataPokok, null,  'utama',     10],
            ['uang_makan',        'Uang Makan',            $E, PayrollComponentMethod::PerHariMasuk, 11000, 'utama',     20],
            ['overtime',          'Overtime',              $E, PayrollComponentMethod::Manual,       null,  'utama',     30],
            ['kehadiran',         'Kehadiran',             $E, PayrollComponentMethod::PerHariMasuk, 20000, 'utama',     40],
            ['transport',         'Transport',             $E, PayrollComponentMethod::PerHariMasuk, 7500,  'utama',     50],
            ['telepon',           'Telepon',               $E, PayrollComponentMethod::Tetap,        null,  'tunjangan', 60],
            ['thr_bonus',         'THR / Bonus',           $E, PayrollComponentMethod::Manual,       null,  'tunjangan', 70],
            ['t_bpjs_kesehatan',  'T. BPJS Kesehatan',     $E, PayrollComponentMethod::Tetap,        51000, 'bpjs',      80],
            ['t_bpjs_jkk',        'T. BPJS TK Jaminan Kecelakaan Kerja', $E, PayrollComponentMethod::Tetap, null, 'bpjs', 90],
            ['t_bpjs_jkm',        'T. BPJS TK Kematian',   $E, PayrollComponentMethod::Tetap,        null,  'bpjs',      100],
            ['t_bpjs_jht',        'T. BPJS TK Hari Tua',   $E, PayrollComponentMethod::Tetap,        null,  'bpjs',      110],

            // ------------------------------------------------ POTONGAN
            // Pot Terlambat & Pulang Cepat: per blok jam (dibulatkan ke atas per
            // hari). Pulang Cepat memakai nominal yang sama dengan Pot Terlambat.
            ['pot_terlambat',     'Pot Terlambat',         $D, PayrollComponentMethod::PerJam,       10000, 'utama',     200],
            ['pot_pulang_cepat',  'Pot Pulang Cepat',      $D, PayrollComponentMethod::PerJam,       10000, 'utama',     205],
            ['cicilan_pinjaman',  'Cicilan Pinjaman',      $D, PayrollComponentMethod::Manual,       null,  'utama',     210],
            ['pot_bpjs_kesehatan','Potongan BPJS Kesehatan', $D, PayrollComponentMethod::Tetap,      null,  'bpjs',      220],
            ['pot_bpjs_jkk',      'Potongan BPJS TK Jaminan Kecelakaan Kerja', $D, PayrollComponentMethod::Tetap, null, 'bpjs', 230],
            ['pot_bpjs_jkm',      'Potongan BPJS TK Kematian', $D, PayrollComponentMethod::Tetap,    null,  'bpjs',      240],
            ['pot_bpjs_jht',      'Potongan BPJS TK Hari Tua', $D, PayrollComponentMethod::Tetap,    null,  'bpjs',      250],
            ['pph21',             'PPh21',                 $D, PayrollComponentMethod::Manual,       null,  'utama',     260],
        ];

        foreach ($components as [$code, $nama, $tipe, $metode, $rate, $grup, $urutan]) {
            PayrollComponent::updateOrCreate(
                ['code' => $code],
                [
                    'nama' => $nama,
                    'tipe' => $tipe,
                    'metode' => $metode->value,
                    'default_rate' => $rate,
                    'grup' => $grup,
                    'urutan' => $urutan,
                    'aktif' => true,
                ],
            );
        }
    }
}
