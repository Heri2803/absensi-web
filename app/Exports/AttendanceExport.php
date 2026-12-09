<?php

namespace App\Exports;

use App\Models\Attendance;
use Illuminate\Database\Eloquent\Builder;
use Maatwebsite\Excel\Concerns\FromQuery;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;

/**
 * @param  array<int, int>|null  $userIds  null = semua karyawan dalam jangkauan
 */
class AttendanceExport implements FromQuery, WithHeadings, WithMapping
{
    public function __construct(
        private readonly int $tahun,
        private readonly int $bulan,
        private readonly ?array $userIds,
    ) {}

    public function query(): Builder
    {
        return Attendance::query()
            ->with(['user:id,name,nip', 'branch:id,nama_cabang'])
            ->whereYear('tanggal', $this->tahun)
            ->whereMonth('tanggal', $this->bulan)
            ->when($this->userIds !== null, fn ($q) => $q->whereIn('user_id', $this->userIds))
            ->orderBy('tanggal')
            ->orderBy('user_id');
    }

    public function headings(): array
    {
        return [
            'Tanggal', 'NIP', 'Nama', 'Cabang', 'Tipe', 'Status',
            'Jam Masuk', 'Jam Pulang', 'Telat (menit)', 'Pulang Cepat (menit)',
            'Durasi Kerja (menit)', 'IP Masuk', 'IP Pulang', 'Ditandai', 'Alasan Tanda',
        ];
    }

    public function map($row): array
    {
        return [
            $row->tanggal->format('Y-m-d'),
            $row->user->nip,
            $row->user->name,
            $row->branch?->nama_cabang ?? '-',
            $row->type->label(),
            $row->status->label(),
            $row->waktu_in?->format('H:i') ?? '-',
            $row->waktu_out?->format('H:i') ?? '-',
            $row->late_minutes,
            $row->early_leave_minutes,
            $row->work_minutes ?? '-',
            $row->ip_in ?? '-',
            $row->ip_out ?? '-',
            $row->is_flagged ? 'Ya' : '-',
            $row->flag_reason ?? '-',
        ];
    }
}
