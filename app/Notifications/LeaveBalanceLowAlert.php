<?php

namespace App\Notifications;

use App\Models\LeaveBalance;

class LeaveBalanceLowAlert extends BaseNotification
{
    public function __construct(public readonly LeaveBalance $balance) {}

    public function title(): string
    {
        return 'Saldo cuti Anda hampir habis';
    }

    public function body(): string
    {
        return sprintf(
            'Sisa cuti tahunan Anda tinggal %d hari dari %d hari untuk tahun %d.',
            $this->balance->sisa,
            $this->balance->hak(),
            $this->balance->tahun
        );
    }

    public function url(): string
    {
        return route('leave.index');
    }

    protected function actionText(): string
    {
        return 'Lihat Saldo Cuti';
    }

    protected function meta(): array
    {
        return [
            'tahun' => $this->balance->tahun,
            'sisa' => $this->balance->sisa,
        ];
    }
}
