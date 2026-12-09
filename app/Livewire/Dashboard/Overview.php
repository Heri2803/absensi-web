<?php

namespace App\Livewire\Dashboard;

use App\Enums\AttendanceStatus;
use App\Enums\RequestStatus;
use App\Models\Attendance;
use App\Models\LeaveRequest;
use App\Models\SpecialRequest;
use App\Models\User;
use Livewire\Attributes\Computed;
use Livewire\Component;

/**
 * Satu dashboard yang menyesuaikan diri: yang bisa melihat tim mendapat
 * ringkasan organisasi, karyawan biasa mendapat ringkasan pribadi. Isinya
 * dipilih di view berdasarkan permission, bukan lewat dua komponen terpisah.
 */
class Overview extends Component
{
    #[Computed]
    public function isManagerial(): bool
    {
        return auth()->user()->canAny(['view-team-attendance', 'view-all-attendance']);
    }

    // ------------------------------------------------- Pandangan karyawan

    #[Computed]
    public function myAttendanceToday(): ?Attendance
    {
        return auth()->user()->todayAttendance();
    }

    #[Computed]
    public function myBalance()
    {
        return auth()->user()->leaveBalanceFor();
    }

    #[Computed]
    public function myPendingRequests(): int
    {
        $uid = auth()->id();

        return LeaveRequest::where('user_id', $uid)->where('status', RequestStatus::Pending)->count()
            + SpecialRequest::where('user_id', $uid)->where('status', RequestStatus::Pending)->count();
    }

    #[Computed]
    public function mySchedule()
    {
        return auth()->user()->workSchedule();
    }

    // ---------------------------------------------- Pandangan managerial

    /**
     * ID karyawan dalam jangkauan: semua (HR) atau tim sendiri (manager).
     *
     * @return array<int, int>|null null = semua
     */
    private function scopeIds(): ?array
    {
        $user = auth()->user();

        if ($user->can('view-all-attendance')) {
            return null;
        }

        return [$user->id, ...$user->subordinates()->pluck('id')->all()];
    }

    /**
     * Rekap status absensi hari ini untuk seluruh karyawan dalam jangkauan.
     *
     * @return array<string, int>
     */
    #[Computed]
    public function todayBreakdown(): array
    {
        $ids = $this->scopeIds();

        $counts = Attendance::query()
            ->whereDate('tanggal', today())
            ->when($ids !== null, fn ($q) => $q->whereIn('user_id', $ids))
            ->selectRaw('status, count(*) as total')
            ->groupBy('status')
            ->pluck('total', 'status')
            ->all();

        $result = [];
        foreach (AttendanceStatus::cases() as $status) {
            $result[$status->value] = (int) ($counts[$status->value] ?? 0);
        }

        // Karyawan yang sama sekali belum tercatat hari ini (belum absen, belum
        // ditandai command malam) dihitung sebagai "belum absen".
        $totalKaryawan = User::active()->when($ids !== null, fn ($q) => $q->whereIn('id', $ids))->count();
        $sudahTercatat = array_sum($result);
        $result['belum_absen'] = max(0, $totalKaryawan - $sudahTercatat);

        return $result;
    }

    #[Computed]
    public function pendingApprovals(): int
    {
        $user = auth()->user();
        $ids = $this->scopeIds();

        $scope = function ($query) use ($user, $ids) {
            $query->where('user_id', '!=', $user->id);
            if ($ids !== null) {
                $query->whereIn('user_id', $ids);
            }
        };

        $cuti = $user->can('approve-leave')
            ? LeaveRequest::where('status', RequestStatus::Pending)->where($scope)->count()
            : 0;

        $khusus = $user->can('approve-special')
            ? SpecialRequest::where('status', RequestStatus::Pending)->where($scope)->count()
            : 0;

        return $cuti + $khusus;
    }

    /**
     * Absensi yang ditandai untuk ditinjau (anomali GPS) hari ini.
     */
    #[Computed]
    public function flaggedToday(): int
    {
        $ids = $this->scopeIds();

        return Attendance::query()
            ->whereDate('tanggal', today())
            ->where('is_flagged', true)
            ->when($ids !== null, fn ($q) => $q->whereIn('user_id', $ids))
            ->count();
    }

    /**
     * Status push per karyawan — HR perlu tahu siapa yang belum mengaktifkan
     * notifikasi (spec: "status push notification per karyawan").
     *
     * @return array{aktif: int, belum: int}
     */
    #[Computed]
    public function pushStatus(): array
    {
        if (! auth()->user()->can('view-all-attendance')) {
            return ['aktif' => 0, 'belum' => 0];
        }

        $total = User::active()->count();
        $aktif = User::active()->whereHas('pushSubscriptions')->count();

        return ['aktif' => $aktif, 'belum' => $total - $aktif];
    }

    /**
     * Daftar karyawan yang belum mengaktifkan push, untuk ditindaklanjuti HR.
     */
    #[Computed]
    public function usersWithoutPush()
    {
        if (! auth()->user()->can('view-all-attendance')) {
            return collect();
        }

        return User::active()
            ->whereDoesntHave('pushSubscriptions')
            ->orderBy('name')
            ->limit(10)
            ->get(['id', 'name', 'jabatan']);
    }

    public function render()
    {
        return view('livewire.dashboard.overview')->layout('layouts.app');
    }
}
