<?php

namespace App\Exports;

use App\Models\LeaveRequest;
use Illuminate\Database\Eloquent\Builder;
use Maatwebsite\Excel\Concerns\FromQuery;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;

class LeaveExport implements FromQuery, WithHeadings, WithMapping
{
    public function __construct(
        private readonly int $tahun,
        private readonly ?array $userIds,
    ) {}

    public function query(): Builder
    {
        return LeaveRequest::query()
            ->with(['user:id,name,nip', 'approver:id,name'])
            ->whereYear('tanggal_mulai', $this->tahun)
            ->when($this->userIds !== null, fn ($q) => $q->whereIn('user_id', $this->userIds))
            ->orderBy('tanggal_mulai');
    }

    public function headings(): array
    {
        return [
            'NIP', 'Nama', 'Jenis', 'Tanggal Mulai', 'Tanggal Selesai',
            'Total Hari Kerja', 'Status', 'Diproses Oleh', 'Alasan', 'Alasan Penolakan',
        ];
    }

    public function map($row): array
    {
        return [
            $row->user->nip,
            $row->user->name,
            $row->jenis->label(),
            $row->tanggal_mulai->format('Y-m-d'),
            $row->tanggal_selesai->format('Y-m-d'),
            $row->total_hari,
            $row->status->label(),
            $row->approver?->name ?? '-',
            $row->alasan,
            $row->rejection_reason ?? '-',
        ];
    }
}
