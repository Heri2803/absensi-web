<?php

namespace App\Enums;

enum SpecialRequestType: string
{
    case VisitCabang = 'visit_cabang';
    case Wfh = 'wfh';

    public function label(): string
    {
        return match ($this) {
            self::VisitCabang => 'Visit Cabang',
            self::Wfh => 'Work From Home',
        };
    }

    /**
     * Visit wajib menyertakan titik lokasi tujuan (pin di peta).
     */
    public function requiresLocation(): bool
    {
        return $this === self::VisitCabang;
    }

    public function toAttendanceType(): AttendanceType
    {
        return match ($this) {
            self::VisitCabang => AttendanceType::Visit,
            self::Wfh => AttendanceType::Wfh,
        };
    }
}
