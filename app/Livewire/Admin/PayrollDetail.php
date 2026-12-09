<?php

namespace App\Livewire\Admin;

use App\Enums\PayrollComponentMethod;
use App\Enums\PayrollComponentType;
use App\Enums\PayrollStatus;
use App\Exceptions\PayrollException;
use App\Models\Payroll;
use App\Models\PayrollComponent;
use App\Services\PayrollService;
use Livewire\Attributes\Computed;
use Livewire\Component;

/**
 * Detail satu slip: rincian penerimaan/potongan, tambah/hapus baris manual
 * (THR, cicilan, PPh21, overtime), lalu finalize & tandai dibayar.
 */
class PayrollDetail extends Component
{
    public Payroll $payroll;

    public string $manualCode = '';

    public string $manualJumlah = '';

    public string $errorMessage = '';

    public function mount(Payroll $payroll): void
    {
        $this->authorize('manage-payroll');

        $this->payroll = $payroll;
    }

    #[Computed]
    public function items()
    {
        return $this->payroll->items()->with('component:id,metode')->orderBy('urutan')->get();
    }

    #[Computed]
    public function earnings()
    {
        return $this->items->where('tipe', PayrollComponentType::Earning);
    }

    #[Computed]
    public function deductions()
    {
        return $this->items->where('tipe', PayrollComponentType::Deduction);
    }

    /**
     * Komponen bermetode manual yang belum ada di slip ini.
     */
    #[Computed]
    public function manualComponents()
    {
        $dipakai = $this->items->pluck('code')->all();

        return PayrollComponent::active()
            ->where('metode', PayrollComponentMethod::Manual->value)
            ->ordered()
            ->get()
            ->reject(fn (PayrollComponent $c) => in_array($c->code, $dipakai, true));
    }

    public function regenerate(): void
    {
        $this->authorize('manage-payroll');
        $this->reset('errorMessage');

        try {
            app(PayrollService::class)->generateFor(
                $this->payroll->user,
                $this->payroll->tahun,
                $this->payroll->bulan,
                auth()->user(),
            );
        } catch (PayrollException $e) {
            $this->errorMessage = $e->getMessage();

            return;
        }

        $this->refreshPayroll();
        session()->flash('status', 'Draft dihitung ulang.');
    }

    public function addManual(): void
    {
        $this->authorize('manage-payroll');
        $this->reset('errorMessage');

        $this->validate([
            'manualCode' => ['required', 'string'],
            'manualJumlah' => ['required', 'numeric', 'min:1'],
        ], [], [
            'manualCode' => 'komponen',
            'manualJumlah' => 'jumlah',
        ]);

        $component = PayrollComponent::where('code', $this->manualCode)
            ->where('metode', PayrollComponentMethod::Manual->value)
            ->firstOrFail();

        try {
            app(PayrollService::class)->addManualItem($this->payroll, $component, (int) $this->manualJumlah);
        } catch (PayrollException $e) {
            $this->errorMessage = $e->getMessage();

            return;
        }

        $this->reset(['manualCode', 'manualJumlah']);
        $this->refreshPayroll();
    }

    public function removeItem(int $itemId): void
    {
        $this->authorize('manage-payroll');
        $this->reset('errorMessage');

        try {
            app(PayrollService::class)->removeItem($this->payroll, $itemId);
        } catch (PayrollException $e) {
            $this->errorMessage = $e->getMessage();

            return;
        }

        $this->refreshPayroll();
    }

    public function finalize(): void
    {
        $this->authorize('manage-payroll');
        $this->reset('errorMessage');

        try {
            app(PayrollService::class)->finalize($this->payroll, auth()->user());
        } catch (PayrollException $e) {
            $this->errorMessage = $e->getMessage();

            return;
        }

        $this->refreshPayroll();
        session()->flash('status', 'Payroll difinalkan & dikunci.');
    }

    public function markPaid(): void
    {
        $this->authorize('manage-payroll');
        $this->reset('errorMessage');

        try {
            app(PayrollService::class)->markPaid($this->payroll);
        } catch (PayrollException $e) {
            $this->errorMessage = $e->getMessage();

            return;
        }

        $this->refreshPayroll();
        session()->flash('status', 'Payroll ditandai sudah dibayar.');
    }

    public function revertToDraft(): void
    {
        $this->authorize('manage-payroll');
        $this->reset('errorMessage');

        try {
            app(PayrollService::class)->revertToDraft($this->payroll);
        } catch (PayrollException $e) {
            $this->errorMessage = $e->getMessage();

            return;
        }

        $this->refreshPayroll();
        session()->flash('status', 'Payroll dibuka kembali ke draft. Klik "Hitung Ulang" untuk memakai data terbaru.');
    }

    private function refreshPayroll(): void
    {
        $this->payroll = $this->payroll->fresh();
        unset($this->items);
    }

    public function isDraft(): bool
    {
        return $this->payroll->status === PayrollStatus::Draft;
    }

    public function render()
    {
        return view('livewire.admin.payroll-detail')->layout('layouts.app');
    }
}
