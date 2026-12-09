<?php

namespace App\Livewire\Admin;

use App\Services\PayrollService;
use Livewire\Attributes\Computed;
use Livewire\Component;

/**
 * Indeks penggajian: pilih periode, generate/regenerate draft seluruh karyawan,
 * lihat rekap. Detail & aksi kunci ada di PayrollDetail. Hanya manage-payroll.
 */
class PayrollManager extends Component
{
    public int $tahun;

    public int $bulan;

    public function mount(): void
    {
        $this->authorize('manage-payroll');

        $this->tahun = (int) now()->year;
        $this->bulan = (int) now()->month;
    }

    #[Computed]
    public function periode(): string
    {
        [$mulai, $selesai] = app(PayrollService::class)->period($this->tahun, $this->bulan);

        return $mulai->translatedFormat('d M Y').' – '.$selesai->translatedFormat('d M Y');
    }

    #[Computed]
    public function rows()
    {
        return app(PayrollService::class)->summary($this->tahun, $this->bulan);
    }

    public function generate(): void
    {
        $this->authorize('manage-payroll');

        $count = app(PayrollService::class)->generatePeriod($this->tahun, $this->bulan, auth()->user());

        unset($this->rows);

        session()->flash('status', "Draft payroll digenerate untuk {$count} karyawan. Payroll yang sudah final dilewati.");
    }

    /**
     * @return array<int, int>
     */
    public function tahunOptions(): array
    {
        $kini = (int) now()->year;

        return range($kini - 2, $kini + 1);
    }

    public function render()
    {
        return view('livewire.admin.payroll-manager')->layout('layouts.app');
    }
}
