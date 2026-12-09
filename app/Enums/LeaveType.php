<?php

namespace App\Enums;

enum LeaveType: string
{
    case Sakit = 'sakit';
    case Izin = 'izin';
    case CutiTahunan = 'cuti_tahunan';

    public function label(): string
    {
        return match ($this) {
            self::Sakit => 'Sakit',
            self::Izin => 'Izin',
            self::CutiTahunan => 'Cuti Tahunan',
        };
    }

    /**
     * Hanya cuti tahunan yang memotong saldo di leave_balances.
     */
    public function deductsBalance(): bool
    {
        return $this === self::CutiTahunan;
    }

    /**
     * Sakit sebaiknya disertai surat dokter.
     */
    public function requiresAttachment(): bool
    {
        return $this === self::Sakit;
    }

    public function toAttendanceStatus(): AttendanceStatus
    {
        return $this === self::CutiTahunan
            ? AttendanceStatus::Cuti
            : AttendanceStatus::Izin;
    }
}
