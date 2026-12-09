<?php

namespace App\Livewire\Admin;

use App\Models\Branch;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Computed;
use Livewire\Component;
use Livewire\WithPagination;

class BranchManager extends Component
{
    use WithPagination;

    public string $search = '';

    public bool $showForm = false;

    public ?int $editingId = null;

    // --- state form ---
    public string $nama_cabang = '';

    public string $kode = '';

    public string $alamat = '';

    public ?float $latitude = null;

    public ?float $longitude = null;

    public int $radius_meter = 100;

    public bool $is_active = true;

    protected function rules(): array
    {
        return [
            'nama_cabang' => ['required', 'string', 'max:255'],
            'kode' => [
                'nullable', 'string', 'max:20',
                Rule::unique('branches', 'kode')->ignore($this->editingId)->whereNull('deleted_at'),
            ],
            'alamat' => ['nullable', 'string', 'max:1000'],
            'latitude' => ['required', 'numeric', 'between:-90,90'],
            'longitude' => ['required', 'numeric', 'between:-180,180'],
            'radius_meter' => ['required', 'integer', 'between:'.Branch::RADIUS_MIN.','.Branch::RADIUS_MAX],
            'is_active' => ['boolean'],
        ];
    }

    protected function messages(): array
    {
        return [
            'latitude.required' => 'Titik lokasi belum dipilih di peta.',
            'longitude.required' => 'Titik lokasi belum dipilih di peta.',
            'radius_meter.between' => 'Radius harus antara '.Branch::RADIUS_MIN.'–'.Branch::RADIUS_MAX.' meter.',
        ];
    }

    public function mount(): void
    {
        $this->authorize('manage-branches');
    }

    public function updatingSearch(): void
    {
        $this->resetPage();
    }

    public function create(): void
    {
        $this->resetForm();
        $this->showForm = true;
    }

    public function edit(int $id): void
    {
        $branch = Branch::findOrFail($id);

        $this->editingId = $branch->id;
        $this->nama_cabang = $branch->nama_cabang;
        $this->kode = (string) $branch->kode;
        $this->alamat = (string) $branch->alamat;
        $this->latitude = $branch->latitude;
        $this->longitude = $branch->longitude;
        $this->radius_meter = $branch->radius_meter;
        $this->is_active = $branch->is_active;

        $this->resetValidation();
        $this->showForm = true;
    }

    public function save(): void
    {
        $this->authorize('manage-branches');

        $data = $this->validate();
        $data['kode'] = $data['kode'] === '' ? null : $data['kode'];

        Branch::updateOrCreate(['id' => $this->editingId], $data);

        $this->showForm = false;
        $this->resetForm();

        session()->flash('status', 'Data cabang tersimpan.');
    }

    public function toggleActive(int $id): void
    {
        $this->authorize('manage-branches');

        $branch = Branch::findOrFail($id);
        $branch->update(['is_active' => ! $branch->is_active]);
    }

    public function delete(int $id): void
    {
        $this->authorize('manage-branches');

        $branch = Branch::withCount('users')->findOrFail($id);

        // Soft delete tetap menyisakan FK menggantung di users.branch_id, jadi
        // lebih baik dicegah dan diarahkan ke nonaktifkan saja.
        if ($branch->users_count > 0) {
            session()->flash('error', "Cabang masih dipakai {$branch->users_count} karyawan. Nonaktifkan saja, jangan dihapus.");

            return;
        }

        $branch->delete();

        session()->flash('status', 'Cabang dihapus.');
    }

    public function cancel(): void
    {
        $this->showForm = false;
        $this->resetForm();
    }

    #[Computed]
    public function branches()
    {
        return Branch::query()
            ->withCount('users')
            ->when($this->search !== '', fn ($q) => $q->where(
                fn ($w) => $w->where('nama_cabang', 'like', "%{$this->search}%")
                    ->orWhere('kode', 'like', "%{$this->search}%")
                    ->orWhere('alamat', 'like', "%{$this->search}%")
            ))
            ->orderBy('nama_cabang')
            ->paginate(10);
    }

    private function resetForm(): void
    {
        $this->reset(['editingId', 'nama_cabang', 'kode', 'alamat', 'latitude', 'longitude', 'radius_meter', 'is_active']);
        $this->resetValidation();
    }

    public function render()
    {
        return view('livewire.admin.branch-manager')
            ->layout('layouts.app');
    }
}
