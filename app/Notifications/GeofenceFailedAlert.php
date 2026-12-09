<?php

namespace App\Notifications;

use App\Models\Branch;
use App\Models\User;

/**
 * Dikirim ke atasan dan HR, bukan ke karyawannya — karyawan sudah melihat
 * penolakannya langsung di layar. Nilainya ada pada pihak yang perlu tahu
 * bahwa seseorang berulang kali gagal absen dari luar radius.
 */
class GeofenceFailedAlert extends BaseNotification
{
    public function __construct(
        public readonly User $employee,
        public readonly Branch $branch,
        public readonly int $distanceMeter,
    ) {}

    public function title(): string
    {
        return 'Percobaan absen di luar radius';
    }

    public function body(): string
    {
        return sprintf(
            '%s mencoba absen dari jarak %d m dari %s (radius %d m). Absen ditolak sistem.',
            $this->employee->name,
            $this->distanceMeter,
            $this->branch->nama_cabang,
            $this->branch->radius_meter
        );
    }

    public function url(): string
    {
        return route('attendance.history');
    }

    protected function actionText(): string
    {
        return 'Lihat Riwayat Absensi';
    }

    protected function meta(): array
    {
        return [
            'employee_id' => $this->employee->id,
            'employee' => $this->employee->name,
            'distance_meter' => $this->distanceMeter,
        ];
    }
}
