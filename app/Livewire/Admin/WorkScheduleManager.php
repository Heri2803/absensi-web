<?php

namespace App\Livewire\Admin;

use App\Models\Branch;
use App\Models\WorkSchedule;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Computed;
use Livewire\Component;

class WorkScheduleManager extends Component
{
    public bool $showForm = false;

    public ?int $editingId = null;

    // --- state form ---
    public string $nama = '';

    public ?int $branch_id = null;

    public string $jam_masuk = '08:00';

    public string $jam_pulang = '17:00';

    public int $toleransi_menit = 10;

    public int $toleransi_pulang_menit = 0;

    /** @var array<int, int> */
    public array $hari_kerja = [1, 2, 3, 4, 5];

    public bool $is_active = true;

    public const HARI = [
        1 => 'Senin',
        2 => 'Selasa',
        3 => 'Rabu',
        4 => 'Kamis',
        5 => 'Jumat',
        6 => 'Sabtu',
        7 => 'Minggu',
    ];

    protected function rules(): array
    {
        return [
            'nama' => ['required', 'string', 'max:255'],
            'branch_id' => ['nullable', 'integer', 'exists:branches,id'],
            'jam_masuk' => ['required', 'date_format:H:i'],
            'jam_pulang' => ['required', 'date_format:H:i', 'after:jam_masuk'],
            'toleransi_menit' => ['required', 'integer', 'between:0,120'],
            'toleransi_pulang_menit' => ['required', 'integer', 'between:0,120'],
            'hari_kerja' => ['required', 'array', 'min:1'],
            'hari_kerja.*' => ['integer', Rule::in(array_keys(self::HARI))],
            'is_active' => ['boolean'],
        ];
    }

    protected function messages(): array
    {
        return [
            'jam_pulang.after' => 'Jam pulang harus setelah jam masuk.',
            'hari_kerja.min' => 'Pilih minimal satu hari kerja.',
        ];
    }

    public function mount(): void
    {
        $this->authorize('manage-branches');
    }

    public function create(): void
    {
        $this->resetForm();
        $this->showForm = true;
    }

    public function edit(int $id): void
    {
        $schedule = WorkSchedule::findOrFail($id);

        $this->editingId = $schedule->id;
        $this->nama = $schedule->nama;
        $this->branch_id = $schedule->branch_id;
        // Kolom TIME MySQL berformat H:i:s, input type=time butuh H:i.
        $this->jam_masuk = substr($schedule->jam_masuk, 0, 5);
        $this->jam_pulang = substr($schedule->jam_pulang, 0, 5);
        $this->toleransi_menit = $schedule->toleransi_menit;
        $this->toleransi_pulang_menit = $schedule->toleransi_pulang_menit;
        $this->hari_kerja = $schedule->hari_kerja ?? [];
        $this->is_active = $schedule->is_active;

        $this->resetValidation();
        $this->showForm = true;
    }

    public function save(): void
    {
        $this->authorize('manage-branches');

        $data = $this->validate();

        sort($data['hari_kerja']);
        $data['hari_kerja'] = array_values(array_unique($data['hari_kerja']));

        WorkSchedule::updateOrCreate(['id' => $this->editingId], $data);

        $this->showForm = false;
        $this->resetForm();

        session()->flash('status', 'Jadwal kerja tersimpan.');
    }

    public function delete(int $id): void
    {
        $this->authorize('manage-branches');

        $schedule = WorkSchedule::findOrFail($id);

        // Jadwal global adalah fallback terakhir bagi cabang tanpa override.
        // Menghapus yang terakhir membuat perhitungan telat/alpha kehilangan acuan.
        if ($schedule->branch_id === null && WorkSchedule::whereNull('branch_id')->count() <= 1) {
            session()->flash('error', 'Jadwal global terakhir tidak boleh dihapus — sistem butuh acuan default untuk menghitung keterlambatan.');

            return;
        }

        $schedule->delete();

        session()->flash('status', 'Jadwal kerja dihapus.');
    }

    public function cancel(): void
    {
        $this->showForm = false;
        $this->resetForm();
    }

    #[Computed]
    public function schedules()
    {
        return WorkSchedule::with('branch')
            ->orderByRaw('branch_id is not null')
            ->orderBy('nama')
            ->get();
    }

    #[Computed]
    public function branches()
    {
        return Branch::orderBy('nama_cabang')->get();
    }

    private function resetForm(): void
    {
        $this->reset(['editingId', 'nama', 'branch_id', 'jam_masuk', 'jam_pulang', 'toleransi_menit', 'toleransi_pulang_menit', 'hari_kerja', 'is_active']);
        $this->resetValidation();
    }

    public function render()
    {
        return view('livewire.admin.work-schedule-manager')
            ->layout('layouts.app');
    }
}
