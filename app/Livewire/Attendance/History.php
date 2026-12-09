<?php

namespace App\Livewire\Attendance;

use App\Enums\AttendanceStatus;
use App\Models\Attendance;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

class History extends Component
{
    use WithPagination;

    #[Url]
    public int $tahun;

    #[Url]
    public int $bulan;

    #[Url]
    public string $userFilter = '';

    #[Url]
    public string $statusFilter = '';

    #[Url]
    public bool $onlyFlagged = false;

    public function mount(): void
    {
        // Halaman dwifungsi: riwayat pribadi (view-own) sekaligus layar tinjauan
        // absensi manajerial (view-team / view-all, mis. kartu "Ditandai Hari
        // Ini"). Cukup salah satu ability lihat-absensi — cakupan datanya sendiri
        // diatur scopeQuery(). Super Admin lolos lewat view-all-attendance.
        abort_unless(
            auth()->user()->canAny(['view-own-attendance', 'view-team-attendance', 'view-all-attendance']),
            403
        );

        $this->tahun = now()->year;
        $this->bulan = now()->month;
    }

    public function updated(): void
    {
        $this->resetPage();
    }

    /**
     * Cakupan data mengikuti permission, bukan role:
     *   view-all-attendance  -> semua karyawan
     *   view-team-attendance -> diri sendiri + bawahan langsung
     *   selain itu           -> diri sendiri saja
     */
    private function scopeQuery(Builder $query): Builder
    {
        $user = auth()->user();

        if ($user->can('view-all-attendance')) {
            return $query;
        }

        if ($user->can('view-team-attendance')) {
            return $query->whereIn('user_id', [
                $user->id,
                ...$user->subordinates()->pluck('id')->all(),
            ]);
        }

        return $query->where('user_id', $user->id);
    }

    #[Computed]
    public function records()
    {
        return $this->scopeQuery(Attendance::query())
            ->with(['user:id,name', 'branch:id,nama_cabang'])
            ->forMonth($this->tahun, $this->bulan)
            ->when($this->userFilter !== '', fn ($q) => $q->where('user_id', $this->userFilter))
            ->when($this->statusFilter !== '', fn ($q) => $q->where('status', $this->statusFilter))
            ->when($this->onlyFlagged, fn ($q) => $q->where('is_flagged', true))
            ->orderByDesc('tanggal')
            ->orderBy('user_id')
            ->paginate(20);
    }

    /**
     * Rekap bulan berjalan untuk baris ringkasan di atas tabel.
     *
     * @return array<string, int>
     */
    #[Computed]
    public function summary(): array
    {
        $counts = $this->scopeQuery(Attendance::query())
            ->forMonth($this->tahun, $this->bulan)
            ->when($this->userFilter !== '', fn ($q) => $q->where('user_id', $this->userFilter))
            ->selectRaw('status, count(*) as total')
            ->groupBy('status')
            ->pluck('total', 'status')
            ->all();

        $summary = [];

        foreach (AttendanceStatus::cases() as $status) {
            $summary[$status->value] = (int) ($counts[$status->value] ?? 0);
        }

        return $summary;
    }

    /**
     * Daftar karyawan untuk dropdown filter — hanya muncul bagi yang punya
     * permission melihat data orang lain.
     */
    #[Computed]
    public function selectableUsers()
    {
        $user = auth()->user();

        if ($user->can('view-all-attendance')) {
            return User::active()->orderBy('name')->get(['id', 'name']);
        }

        if ($user->can('view-team-attendance')) {
            return $user->subordinates()->where('is_active', true)->orderBy('name')->get(['id', 'name']);
        }

        return collect();
    }

    #[Computed]
    public function availableYears(): array
    {
        return range(now()->year - 2, now()->year);
    }

    public function render()
    {
        return view('livewire.attendance.history')->layout('layouts.app');
    }
}
