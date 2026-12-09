<?php

namespace App\Notifications;

class PendingApprovalReminder extends BaseNotification
{
    public function __construct(
        public readonly int $leaveCount,
        public readonly int $specialCount,
        public readonly int $oldestHours,
    ) {}

    public function title(): string
    {
        return 'Ada pengajuan yang menunggu persetujuan Anda';
    }

    public function body(): string
    {
        $bagian = [];

        if ($this->leaveCount > 0) {
            $bagian[] = "{$this->leaveCount} pengajuan cuti/izin";
        }

        if ($this->specialCount > 0) {
            $bagian[] = "{$this->specialCount} pengajuan khusus";
        }

        return sprintf(
            '%s belum diproses. Yang terlama sudah menunggu %d jam.',
            implode(' dan ', $bagian),
            $this->oldestHours
        );
    }

    public function url(): string
    {
        return $this->leaveCount > 0
            ? route('approval.index')
            : route('special-approval.index');
    }

    protected function actionText(): string
    {
        return 'Proses Sekarang';
    }

    protected function isUrgent(): bool
    {
        return true;
    }

    protected function meta(): array
    {
        return [
            'leave_count' => $this->leaveCount,
            'special_count' => $this->specialCount,
        ];
    }
}
