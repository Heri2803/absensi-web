<?php

namespace App\Livewire\Admin;

use App\Models\User;
use App\Services\PayrollService;
use Livewire\Attributes\Computed;
use Livewire\Component;

/**
 * Rekap estimasi gaji berjalan seluruh karyawan untuk HR/Super Admin, sekaligus
 * saklar visibilitas per-karyawan (semua / sebagian / tidak) yang menentukan
 * apakah karyawan boleh melihat estimasinya sendiri.
 */
class RunningPayrollMonitor extends Component
{
    public function mount(): void
    {
        $this->authorize('manage-payroll');
    }

    public function toggleVisible(int $userId): void
    {
        $this->authorize('manage-payroll');

        $user = User::findOrFail($userId);
        $user->update(['estimasi_gaji_visible' => ! $user->estimasi_gaji_visible]);
    }

    public function showAll(): void
    {
        $this->authorize('manage-payroll');
        User::where('is_active', true)->update(['estimasi_gaji_visible' => true]);

        session()->flash('status', 'Estimasi gaji ditampilkan ke semua karyawan aktif.');
    }

    public function hideAll(): void
    {
        $this->authorize('manage-payroll');
        User::query()->update(['estimasi_gaji_visible' => false]);

        session()->flash('status', 'Estimasi gaji disembunyikan dari semua karyawan.');
    }

    #[Computed]
    public function rows(): array
    {
        $service = app(PayrollService::class);

        return User::active()->orderBy('name')->get()
            ->map(fn (User $u) => ['user' => $u, 'estimate' => $service->estimate($u)])
            ->all();
    }

    public function render()
    {
        return view('livewire.admin.running-payroll-monitor')->layout('layouts.app');
    }
}
