<?php

namespace App\Notifications;

use App\Models\SpecialRequest;

class SpecialRequestSubmitted extends BaseNotification
{
    public function __construct(public readonly SpecialRequest $request) {}

    public function title(): string
    {
        return 'Pengajuan khusus baru menunggu persetujuan';
    }

    public function body(): string
    {
        return sprintf(
            '%s mengajukan %s%s pada %s%s.',
            $this->request->user->name,
            strtolower($this->request->jenis->label()),
            $this->request->alamat ? ' ke '.$this->request->alamat : '',
            $this->request->tanggal_mulai->translatedFormat('d M Y'),
            $this->request->tanggal_mulai->isSameDay($this->request->tanggal_selesai)
                ? ''
                : ' s/d '.$this->request->tanggal_selesai->translatedFormat('d M Y')
        );
    }

    public function url(): string
    {
        return route('special-approval.index');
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
            'special_request_id' => $this->request->id,
            'requester' => $this->request->user->name,
        ];
    }
}
