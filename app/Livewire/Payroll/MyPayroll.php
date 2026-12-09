<?php

namespace App\Livewire\Payroll;

use App\Enums\PayrollStatus;
use Livewire\Attributes\Computed;
use Livewire\Component;

/**
 * Slip gaji milik karyawan sendiri. Hanya menampilkan payroll yang sudah
 * difinalkan (final/paid) — draft milik HR tidak diperlihatkan. Karyawan tidak
 * bisa melihat gaji orang lain.
 */
class MyPayroll extends Component
{
    public function mount(): void
    {
        $this->authorize('view-own-payroll');
    }

    #[Computed]
    public function payrolls()
    {
        return auth()->user()->payrolls()
            ->whereIn('status', [PayrollStatus::Final->value, PayrollStatus::Paid->value])
            ->orderByDesc('tahun')
            ->orderByDesc('bulan')
            ->get();
    }

    public function render()
    {
        return view('livewire.payroll.my-payroll')->layout('layouts.app');
    }
}
