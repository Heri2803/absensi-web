<?php

namespace App\Notifications;

use App\Models\LeaveRequest;

class LeaveRequestApproved extends BaseNotification
{
    public function __construct(public readonly LeaveRequest $request) {}

    public function title(): string
    {
        return 'Pengajuan cuti Anda disetujui';
    }

    public function body(): string
    {
        $sisa = $this->request->user->leaveBalanceFor($this->request->tanggal_mulai->year)?->sisa;

        return sprintf(
            '%s pada %s (%d hari kerja) disetujui oleh %s.%s',
            $this->request->jenis->label(),
            $this->request->tanggal_mulai->translatedFormat('d M Y'),
            $this->request->total_hari,
            $this->request->approver?->name ?? 'atasan Anda',
            $this->request->jenis->deductsBalance() && $sisa !== null
                ? " Sisa saldo cuti Anda sekarang {$sisa} hari."
                : ''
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
