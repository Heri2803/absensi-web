<?php

namespace App\Enums;

enum AttendanceStatus: string
{
    case Hadir = 'hadir';
    case Telat = 'telat';
    case PulangCepat = 'pulang_cepat';
    case Alpha = 'alpha';
    case Izin = 'izin';
    case Cuti = 'cuti';

    public function label(): string
    {
        return match ($this) {
            self::Hadir => 'Tepat Waktu',
            self::Telat => 'Telat',
            self::PulangCepat => 'Pulang Cepat',
            self::Alpha => 'Tidak Absen',
            self::Izin => 'Izin',
            self::Cuti => 'Cuti',
        };
    }

    /**
     * Kelas Tailwind ditulis utuh, bukan dirakit dari potongan string, karena
     * JIT hanya memindai kelas literal di sumber — nama yang dibentuk saat
     * runtime tidak akan ikut ter-generate.
     */
    public function badgeClasses(): string
    {
        return match ($this) {
            self::Hadir => 'bg-green-100 text-green-800',
            self::Telat, self::PulangCepat => 'bg-amber-100 text-amber-800',
            self::Alpha => 'bg-red-100 text-red-800',
            self::Izin, self::Cuti => 'bg-blue-100 text-blue-800',
        };
    }

    /**
     * Status yang berasal dari pengajuan, bukan dari aksi absen.
     */
    public function isFromRequest(): bool
    {
        return in_array($this, [self::Izin, self::Cuti], true);
    }
}
