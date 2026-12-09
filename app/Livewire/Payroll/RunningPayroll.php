<?php

namespace App\Livewire\Payroll;

use App\Services\PayrollService;
use Livewire\Attributes\Computed;
use Livewire\Component;

/**
 * Estimasi gaji bulan berjalan milik karyawan sendiri (read-only, dihitung saat
 * dibuka). Hanya tampil bila HR/Super Admin mengaktifkan estimasi_gaji_visible
 * untuk karyawan ini — jika tidak, aksesnya ditolak.
 */
class RunningPayroll extends Component
{
    public function mount(): void
    {
        $this->authorize('view-own-payroll');

        abort_unless((bool) auth()->user()->estimasi_gaji_visible, 403);
    }

    #[Computed]
    public function estimate(): array
    {
        return app(PayrollService::class)->estimate(auth()->user());
    }

    public function render()
    {
        return view('livewire.payroll.running-payroll')->layout('layouts.app');
    }
}
