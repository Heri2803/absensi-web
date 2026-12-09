<?php

namespace App\Livewire\Admin;

use App\Enums\PayrollComponentMethod;
use App\Models\PayrollComponent;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Livewire\Attributes\Computed;
use Livewire\Component;

/**
 * Rekap komponen gaji semua karyawan sekaligus (matriks, edit inline). Untuk
 * komponen bertarif harian (Uang Makan/Kehadiran/Transport/Denda Telat) sel
 * berisi override per karyawan — kosong = pakai tarif default perusahaan. Untuk
 * komponen tetap (BPJS/Telepon) sel berisi nominal — kosong = tidak didaftarkan.
 * Hanya manage-payroll.
 */
class EmployeeComponentManager extends Component
{
    /** @var array<int, array<int, string>> data[user_id][component_id] = nilai */
    public array $data = [];

    public function mount(): void
    {
        $this->authorize('manage-payroll');
        $this->loadData();
    }

    #[Computed]
    public function employees()
    {
        return User::active()->orderBy('name')->get(['id', 'name', 'jabatan']);
    }

    /** Komponen bertarif harian (override per karyawan; default di Tarif Komponen). */
    #[Computed]
    public function rateComponents()
    {
        return PayrollComponent::active()
            ->whereIn('metode', [
                PayrollComponentMethod::PerHariMasuk->value,
                PayrollComponentMethod::PerKejadian->value,
                PayrollComponentMethod::PerJam->value,
            ])
            // Pot Pulang Cepat ikut nominal Pot Terlambat — tak diatur terpisah.
            ->where('code', '!=', 'pot_pulang_cepat')
            ->ordered()
            ->get();
    }

    /** Komponen tetap (nominal per karyawan). */
    #[Computed]
    public function tetapComponents()
    {
        return PayrollComponent::active()
            ->where('metode', PayrollComponentMethod::Tetap->value)
            ->ordered()
            ->get();
    }

    #[Computed]
    public function columns()
    {
        return $this->rateComponents->concat($this->tetapComponents);
    }

    private function isRate(int $componentId): bool
    {
        return $this->rateComponents->contains('id', $componentId);
    }

    private function loadData(): void
    {
        $this->data = [];

        $pivots = DB::table('payroll_component_user')->get()->groupBy('user_id');

        foreach ($this->employees as $u) {
            foreach ($this->columns as $c) {
                $row = optional($pivots->get($u->id))->firstWhere('payroll_component_id', $c->id);
                $val = $this->isRate($c->id) ? ($row->rate_override ?? null) : ($row->nominal ?? null);
                $this->data[$u->id][$c->id] = $val === null ? '' : (string) $val;
            }
        }
    }

    public function save(): void
    {
        $this->authorize('manage-payroll');

        foreach ($this->employees as $u) {
            $attach = [];
            $detach = [];

            foreach ($this->columns as $c) {
                $raw = $this->data[$u->id][$c->id] ?? '';
                $val = $raw === '' ? null : max(0, (int) $raw);

                if ($this->isRate($c->id)) {
                    // Tarif harian: kosong = pakai default perusahaan (cabut override).
                    $val !== null
                        ? $attach[$c->id] = ['rate_override' => $val, 'nominal' => null, 'aktif' => true]
                        : $detach[] = $c->id;
                } else {
                    // Tetap: kosong/0 = tidak didaftarkan.
                    $val !== null && $val > 0
                        ? $attach[$c->id] = ['nominal' => $val, 'rate_override' => null, 'aktif' => true]
                        : $detach[] = $c->id;
                }
            }

            $user = User::find($u->id);
            $user->payrollComponents()->detach($detach);
            $user->payrollComponents()->syncWithoutDetaching($attach);
        }

        $this->loadData();

        session()->flash('status', 'Komponen gaji semua karyawan disimpan. Regenerate payroll agar berlaku.');
    }

    public function render()
    {
        return view('livewire.admin.employee-component-manager')->layout('layouts.app');
    }
}
