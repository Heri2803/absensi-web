<?php

namespace App\Notifications;

class AttendanceReminder extends BaseNotification
{
    /**
     * @param  string  $kind  'in' (belum absen masuk) atau 'out' (belum absen pulang)
     */
    public function __construct(public readonly string $kind, public readonly string $deadline) {}

    public function title(): string
    {
        return $this->kind === 'in'
            ? 'Anda belum absen masuk'
            : 'Anda belum absen pulang';
    }

    public function body(): string
    {
        return $this->kind === 'in'
            ? "Batas absen masuk hari ini pukul {$this->deadline}. Jangan lupa absen sebelum terlambat."
            : "Jam pulang hari ini pukul {$this->deadline}. Anda tercatat sudah absen masuk tapi belum absen pulang.";
    }

    public function url(): string
    {
        return route('attendance.index');
    }

    protected function actionText(): string
    {
        return 'Absen Sekarang';
    }

    protected function isUrgent(): bool
    {
        return true;
    }

    protected function meta(): array
    {
        return ['kind' => $this->kind];
    }
}
