<?php

namespace App\Enums;

enum AttendanceType: string
{
    case Office = 'office';
    case Wfh = 'wfh';
    case Visit = 'visit';

    public function label(): string
    {
        return match ($this) {
            self::Office => 'Di Kantor',
            self::Wfh => 'WFH',
            self::Visit => 'Visit Cabang',
        };
    }

    /**
     * Tipe yang wajib lolos validasi radius geofence.
     */
    public function requiresGeofence(): bool
    {
        return $this !== self::Wfh;
    }

    /**
     * Tipe yang butuh SpecialRequest berstatus approved di tanggal tsb.
     */
    public function requiresApproval(): bool
    {
        return $this !== self::Office;
    }
}
