<?php

namespace App\Livewire\ToolTracking;

use App\Models\ToolActivityLog;
use App\Models\User;
use App\Services\ToolActivityService;
use Illuminate\Database\Eloquent\Builder;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Url;
use Livewire\Component;

class ActivityDashboard extends Component
{
    /** Jendela jam kerja untuk metrik "stand by di tools" (M16). */
    public const JAM_MULAI = '08:00:00';

    public const JAM_SELESAI = '17:00:00';

    #[Url]
    public string $tanggal = '';

    #[Url]
    public string $userFilter = '';

    public function mount(): void
    {
        $this->authorize('view-reports');
        $this->tanggal = $this->tanggal ?: today()->toDateString();
    }

    /**
     * Cakupan mengikuti permission, sama seperti riwayat absensi:
     * view-all-attendance → semua; view-team-attendance → tim sendiri;
     * selain itu → diri sendiri.
     */
    private function scopeUserIds(): ?array
    {
        $user = auth()->user();

        if ($user->can('view-all-attendance')) {
            return null; // null = tanpa batas
        }

        if ($user->can('view-team-attendance')) {
            return [$user->id, ...$user->subordinates()->pluck('id')->all()];
        }

        return [$user->id];
    }

    private function baseQuery(): Builder
    {
        $ids = $this->scopeUserIds();

        return ToolActivityLog::query()
            ->whereDate('tanggal', $this->tanggal)
            ->when($ids !== null, fn ($q) => $q->whereIn('user_id', $ids))
            ->when($this->userFilter !== '', fn ($q) => $q->where('user_id', $this->userFilter));
    }

    /**
     * Rekap per karyawan → per tool, untuk tanggal terpilih.
     */
    #[Computed]
    public function perEmployee()
    {
        $rows = $this->baseQuery()
            ->selectRaw('user_id, job_tool_mapping_id, domain, sum(durasi_detik) as total_detik, count(*) as sesi')
            ->groupBy('user_id', 'job_tool_mapping_id', 'domain')
            ->with(['user:id,name,jabatan', 'toolMapping:id,nama_tool'])
            ->orderByDesc('total_detik')
            ->get();

        return $rows->groupBy('user_id');
    }

    #[Computed]
    public function totalPerUser()
    {
        return $this->baseQuery()
            ->selectRaw('user_id, sum(durasi_detik) as total_detik')
            ->groupBy('user_id')
            ->pluck('total_detik', 'user_id');
    }

    /**
     * Total durasi aktif tiap karyawan yang jatuh di dalam jam kerja
     * 08:00–17:00 pada tanggal terpilih — "berapa lama stand by di tools"
     * selama jam kerja (M16). Segmen di luar jendela dipotong.
     *
     * @return array<int, int> user_id => detik
     */
    #[Computed]
    public function workHoursPerUser(): array
    {
        $mulai = \Carbon\Carbon::parse($this->tanggal.' '.self::JAM_MULAI);
        $selesai = \Carbon\Carbon::parse($this->tanggal.' '.self::JAM_SELESAI);

        $totals = [];

        foreach ($this->baseQuery()->get(['user_id', 'waktu_mulai', 'waktu_selesai']) as $log) {
            $awal = $log->waktu_mulai->max($mulai);
            $akhir = ($log->waktu_selesai ?? $log->waktu_mulai)->min($selesai);

            $detik = $akhir->greaterThan($awal) ? $awal->diffInSeconds($akhir) : 0;
            $totals[$log->user_id] = ($totals[$log->user_id] ?? 0) + $detik;
        }

        return $totals;
    }

    #[Computed]
    public function selectableUsers()
    {
        $ids = $this->scopeUserIds();

        return User::active()
            ->when($ids !== null, fn ($q) => $q->whereIn('id', $ids))
            ->orderBy('name')
            ->get(['id', 'name']);
    }

    /**
     * Domain yang tercatat hari itu tapi belum dipetakan — bahan HR menambah
     * mapping. Hanya ditampilkan ke yang bisa mengelola tool.
     */
    #[Computed]
    public function unmapped()
    {
        if (! auth()->user()->can('manage-job-tools')) {
            return collect();
        }

        return app(ToolActivityService::class)->unmappedDomains($this->tanggal, $this->tanggal);
    }

    public function userName(int $id): string
    {
        return User::find($id)?->name ?? '—';
    }

    public function formatDuration(int $seconds): string
    {
        $jam = intdiv($seconds, 3600);
        $menit = intdiv($seconds % 3600, 60);

        if ($jam > 0) {
            return "{$jam}j {$menit}m";
        }

        return "{$menit}m";
    }

    public function render()
    {
        return view('livewire.tool-tracking.activity-dashboard')->layout('layouts.app');
    }
}
