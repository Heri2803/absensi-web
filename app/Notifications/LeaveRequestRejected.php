<?php

namespace App\Notifications;

use App\Models\LeaveRequest;

class LeaveRequestRejected extends BaseNotification
{
    public function __construct(public readonly LeaveRequest $request) {}

    public function title(): string
    {
        return 'Pengajuan cuti Anda ditolak';
    }

    public function body(): string
    {
        return sprintf(
            '%s pada %s ditolak oleh %s. Alasan: %s',
            $this->request->jenis->label(),
            $this->request->tanggal_mulai->translatedFormat('d M Y'),
            $this->request->approver?->name ?? 'atasan Anda',
            $this->request->rejection_reason ?: 'tidak dicantumkan'
        );
    }

    public function url(): string
    {
        return route('leave.index');
    }

    protected function isUrgent(): bool
    {
        return true;
    }

    protected function meta(): array
    {
        return ['leave_request_id' => $this->request->id];
    }
}
