<?php

namespace App\Enums;

/**
 * Cara sebuah komponen gaji dihitung saat payroll digenerate.
 */
enum PayrollComponentMethod: string
{
    /** tarif_harian × pengali_hari (khusus Gaji Pokok). */
    case ProrataPokok = 'prorata_pokok';

    /** rate × jumlah hari masuk (Uang Makan, Kehadiran, Transport). */
    case PerHariMasuk = 'per_hari_masuk';

    /** rate × jumlah kejadian (dari data absensi). */
    case PerKejadian = 'per_kejadian';

    /**
     * rate × jumlah blok jam (dibulatkan ke atas per hari). Dipakai Potongan
     * Terlambat & Pulang Cepat — keduanya memakai nominal Pot Terlambat.
     */
    case PerJam = 'per_jam';

    /** Nominal tetap per periode (BPJS Kesehatan, Telepon). */
    case Tetap = 'tetap';

    /** Diinput manual HR per periode (THR/Bonus, Cicilan, PPh21, Overtime). */
    case Manual = 'manual';

    public function label(): string
    {
        return match ($this) {
            self::ProrataPokok => 'Prorata Gaji Pokok',
            self::PerHariMasuk => 'Per Hari Masuk',
            self::PerKejadian => 'Per Kejadian',
            self::PerJam => 'Per Jam (dibulatkan ke atas)',
            self::Tetap => 'Nominal Tetap',
            self::Manual => 'Input Manual',
        };
    }

    /** Komponen yang dihitung otomatis oleh mesin payroll (bukan input HR). */
    public function isOtomatis(): bool
    {
        return $this !== self::Manual;
    }
}
