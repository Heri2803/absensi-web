<?php

namespace App\Notifications;

use App\Models\LeaveRequest;

class LeaveRequestSubmitted extends BaseNotification
{
    public function __construct(public readonly LeaveRequest $request) {}

    public function title(): string
    {
        return 'Pengajuan cuti baru menunggu persetujuan';
    }

    public function body(): string
    {
        return sprintf(
            '%s mengajukan %s selama %d hari kerja (%s%s).',
            $this->request->user->name,
            strtolower($this->request->jenis->label()),
            $this->request->total_hari,
            $this->request->tanggal_mulai->translatedFormat('d M Y'),
            $this->request->tanggal_mulai->isSameDay($this->request->tanggal_selesai)
                ? ''
                : ' s/d '.$this->request->tanggal_selesai->translatedFormat('d M Y')
        );
    }

    public function url(): string
    {
        return route('approval.index');
    }

    protected function actionText(): string
    {
        return 'Tinjau Pengajuan';
    }

    protected function isUrgent(): bool
    {
        return true;
    }

    protected function meta(): array
    {
        return [
            'leave_request_id' => $this->request->id,
            'requester' => $this->request->user->name,
        ];
    }
}
