<?php

namespace App\Livewire\Admin;

use App\Exceptions\PayrollException;
use App\Models\User;
use App\Services\PayrollService;
use Livewire\Attributes\Computed;
use Livewire\Component;

/**
 * Monitoring gaji satu karyawan: rekap payroll per periode (berbasis hari masuk
 * & flow komponen), generate/regenerate periode, plus akses cetak slip.
 * Hanya manage-payroll.
 */
class EmployeePayroll extends Component
{
    public User $user;

    public int $tahun;

    public int $bulan;

    public string $errorMessage = '';

    public function mount(User $user): void
    {
        $this->authorize('manage-payroll');

        $this->user = $user;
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
    public function payrolls()
    {
        return $this->user->payrolls()
            ->orderByDesc('tahun')
            ->orderByDesc('bulan')
            ->get();
    }

    public function generate(): void
    {
        $this->authorize('manage-payroll');
        $this->reset('errorMessage');

        try {
            app(PayrollService::class)->generateFor($this->user, $this->tahun, $this->bulan, auth()->user());
        } catch (PayrollException $e) {
            $this->errorMessage = $e->getMessage();

            return;
        }

        unset($this->payrolls);
        session()->flash('status', 'Slip periode '.$this->periode.' berhasil dihitung.');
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
        return view('livewire.admin.employee-payroll')->layout('layouts.app');
    }
}
