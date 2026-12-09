<?php

namespace App\Exports;

use App\Models\ToolActivityLog;
use Illuminate\Database\Eloquent\Builder;
use Maatwebsite\Excel\Concerns\FromQuery;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;

/**
 * Diagregasi per karyawan-tanggal-tool, bukan per segmen mentah — laporan yang
 * berguna adalah "berapa lama di tiap tool per hari", bukan ribuan baris sesi.
 */
class ToolActivityExport implements FromQuery, WithHeadings, WithMapping
{
    public function __construct(
        private readonly string $tanggalMulai,
        private readonly string $tanggalSelesai,
        private readonly ?array $userIds,
    ) {}

    public function query(): Builder
    {
        return ToolActivityLog::query()
            ->selectRaw('user_id, tanggal, job_tool_mapping_id, domain, sum(durasi_detik) as total_detik, count(*) as sesi')
            ->with(['user:id,name,nip', 'toolMapping:id,nama_tool'])
            ->whereBetween('tanggal', [$this->tanggalMulai, $this->tanggalSelesai])
            ->when($this->userIds !== null, fn ($q) => $q->whereIn('user_id', $this->userIds))
            ->groupBy('user_id', 'tanggal', 'job_tool_mapping_id', 'domain')
            ->orderBy('tanggal')
            ->orderBy('user_id');
    }

    public function headings(): array
    {
        return ['Tanggal', 'NIP', 'Nama', 'Tool', 'Domain', 'Durasi (menit)', 'Sesi'];
    }

    public function map($row): array
    {
        return [
            \Carbon\Carbon::parse($row->tanggal)->format('Y-m-d'),
            $row->user->nip,
            $row->user->name,
            $row->toolMapping?->nama_tool ?? '(belum dipetakan)',
            $row->domain,
            intdiv((int) $row->total_detik, 60),
            $row->sesi,
        ];
    }
}
