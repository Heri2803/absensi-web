<?php

namespace App\Livewire\Admin;

use App\Enums\PayrollComponentMethod;
use App\Models\PayrollComponent;
use Livewire\Attributes\Computed;
use Livewire\Component;

/**
 * Tarif komponen yang seragam se-perusahaan: Uang Makan, Kehadiran, Transport
 * (× hari masuk) dan Pot Terlambat (× jam, nominalnya juga dipakai Pot Pulang
 * Cepat). Nilainya disimpan di payroll_components.default_rate dan berlaku untuk
 * semua karyawan. Hanya manage-payroll.
 */
class PayrollRateManager extends Component
{
    /** @var array<int, string> [component_id => rate] */
    public array $rates = [];

    public function mount(): void
    {
        $this->authorize('manage-payroll');
        $this->loadRates();
    }

    /**
     * Komponen bertarif seragam (per hari masuk / per kejadian).
     */
    #[Computed]
    public function components()
    {
        return PayrollComponent::active()
            ->whereIn('metode', [
                PayrollComponentMethod::PerHariMasuk->value,
                PayrollComponentMethod::PerKejadian->value,
                PayrollComponentMethod::PerJam->value,
            ])
            // Pot Pulang Cepat ikut nominal Pot Terlambat — tak perlu diatur sendiri.
            ->where('code', '!=', 'pot_pulang_cepat')
            ->ordered()
            ->get();
    }

    private function loadRates(): void
    {
        foreach ($this->components as $c) {
            $this->rates[$c->id] = (string) ($c->default_rate ?? '');
        }
    }

    public function save(): void
    {
        $this->authorize('manage-payroll');

        $allowed = $this->components->pluck('id')->all();

        foreach ($this->rates as $id => $rate) {
            if (! in_array((int) $id, $allowed, true)) {
                continue;
            }

            PayrollComponent::whereKey($id)->update([
                'default_rate' => $rate === '' ? null : max(0, (int) $rate),
            ]);
        }

        unset($this->components);
        $this->loadRates();

        session()->flash('status', 'Tarif komponen disimpan. Regenerate payroll agar berlaku pada draft.');
    }

    public function render()
    {
        return view('livewire.admin.payroll-rate-manager')->layout('layouts.app');
    }
}
