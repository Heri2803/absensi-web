<?php

namespace App\Notifications;

use App\Enums\RequestStatus;
use App\Models\SpecialRequest;

/**
 * Disetujui dan ditolak digabung dalam satu kelas karena isinya hanya berbeda
 * pada satu kalimat — memisahkannya berarti menduplikasi seluruh format.
 * Cuti tetap dipisah karena pesan persetujuannya menyertakan sisa saldo.
 */
class SpecialRequestProcessed extends BaseNotification
{
    public function __construct(public readonly SpecialRequest $request) {}

    private function isApproved(): bool
    {
        return $this->request->status === RequestStatus::Approved;
    }

    public function title(): string
    {
        return $this->isApproved()
            ? 'Pengajuan khusus Anda disetujui'
            : 'Pengajuan khusus Anda ditolak';
    }

    public function body(): string
    {
        $inti = sprintf(
            '%s%s pada %s',
            $this->request->jenis->label(),
            $this->request->alamat ? ' ke '.$this->request->alamat : '',
            $this->request->tanggal_mulai->translatedFormat('d M Y')
        );

        $oleh = $this->request->approver?->name ?? 'atasan Anda';

        return $this->isApproved()
            ? "{$inti} disetujui oleh {$oleh}. Anda sudah bisa memilih jenis absen ini di halaman Absensi."
            : "{$inti} ditolak oleh {$oleh}. Alasan: ".($this->request->rejection_reason ?: 'tidak dicantumkan');
    }

    public function url(): string
    {
        return route('special-request.index');
    }

    protected function isUrgent(): bool
    {
        return true;
    }

    protected function meta(): array
    {
        return [
            'special_request_id' => $this->request->id,
            'status' => $this->request->status->value,
        ];
    }
}
