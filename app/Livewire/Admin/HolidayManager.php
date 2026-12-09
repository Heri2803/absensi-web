<?php

namespace App\Livewire\Admin;

use App\Exceptions\HolidaySyncException;
use App\Models\Holiday;
use App\Services\HolidayApiService;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Computed;
use Livewire\Component;

class HolidayManager extends Component
{
    public int $tahun;

    public bool $showForm = false;

    public ?int $editingId = null;

    // --- state form ---
    public string $tanggal = '';

    public string $nama = '';

    public bool $is_cuti_bersama = false;

    protected function rules(): array
    {
        return [
            'tanggal' => [
                'required', 'date',
                Rule::unique('holidays', 'tanggal')->ignore($this->editingId),
            ],
            'nama' => ['required', 'string', 'max:255'],
            'is_cuti_bersama' => ['boolean'],
        ];
    }

    protected function messages(): array
    {
        return [
            'tanggal.unique' => 'Tanggal ini sudah terdaftar sebagai hari libur.',
        ];
    }

    public function mount(): void
    {
        $this->authorize('manage-branches');
        $this->tahun = now()->year;
    }

    public function create(): void
    {
        $this->resetForm();
        $this->showForm = true;
    }

    public function edit(int $id): void
    {
        $holiday = Holiday::findOrFail($id);

        $this->editingId = $holiday->id;
        $this->tanggal = $holiday->tanggal->toDateString();
        $this->nama = $holiday->nama;
        $this->is_cuti_bersama = $holiday->is_cuti_bersama;

        $this->resetValidation();
        $this->showForm = true;
    }

    public function save(): void
    {
        $this->authorize('manage-branches');

        Holiday::updateOrCreate(['id' => $this->editingId], $this->validate());

        $this->showForm = false;
        $this->resetForm();

        session()->flash('status', 'Hari libur tersimpan.');
    }

    public function delete(int $id): void
    {
        $this->authorize('manage-branches');

        Holiday::findOrFail($id)->delete();

        session()->flash('status', 'Hari libur dihapus.');
    }

    /**
     * Tarik libur tahun yang sedang dilihat dari API. Meng-upsert (data API
     * menang di tanggal bentrok); libur manual tidak dihapus.
     */
    public function sync(HolidayApiService $service): void
    {
        $this->authorize('manage-branches');

        try {
            $hasil = $service->syncYear($this->tahun);
        } catch (HolidaySyncException $e) {
            session()->flash('error', $e->getMessage());

            return;
        }

        unset($this->holidays);

        session()->flash('status', sprintf(
            'Sinkron libur %d: %d dibuat, %d diperbarui, %d tetap.',
            $hasil['tahun'],
            $hasil['dibuat'],
            $hasil['diperbarui'],
            $hasil['dilewati'],
        ));
    }

    public function cancel(): void
    {
        $this->showForm = false;
        $this->resetForm();
    }

    #[Computed]
    public function holidays()
    {
        return Holiday::whereYear('tanggal', $this->tahun)
            ->orderBy('tanggal')
            ->get();
    }

    #[Computed]
    public function availableYears(): array
    {
        $current = now()->year;

        return range($current - 2, $current + 1);
    }

    private function resetForm(): void
    {
        $this->reset(['editingId', 'tanggal', 'nama', 'is_cuti_bersama']);
        $this->resetValidation();
    }

    public function render()
    {
        return view('livewire.admin.holiday-manager')
            ->layout('layouts.app');
    }
}
