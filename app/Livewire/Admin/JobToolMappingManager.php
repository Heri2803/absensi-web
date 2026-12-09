<?php

namespace App\Livewire\Admin;

use App\Models\JobToolMapping;
use App\Models\User;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Computed;
use Livewire\Component;

class JobToolMappingManager extends Component
{
    public bool $showForm = false;

    public ?int $editingId = null;

    // --- state form ---
    public ?int $user_id = null;

    public string $nama_tool = '';

    public string $url_domain = '';

    public bool $is_active = true;

    protected function rules(): array
    {
        return [
            'user_id' => ['required', 'integer', 'exists:users,id'],
            'nama_tool' => ['required', 'string', 'max:255'],
            'url_domain' => [
                'required', 'string', 'max:191',
                Rule::unique('job_tool_mappings', 'url_domain')
                    ->where(fn ($q) => $q->where('user_id', $this->user_id))
                    ->ignore($this->editingId),
            ],
            'is_active' => ['boolean'],
        ];
    }

    protected function messages(): array
    {
        return [
            'user_id.required' => 'Pilih karyawan yang tools-nya dipantau.',
            'url_domain.unique' => 'Domain ini sudah dipetakan untuk karyawan tersebut.',
        ];
    }

    public function mount(): void
    {
        $this->authorize('manage-job-tools');
    }

    public function create(): void
    {
        $this->resetForm();
        $this->showForm = true;
    }

    public function edit(int $id): void
    {
        $mapping = JobToolMapping::findOrFail($id);

        $this->editingId = $mapping->id;
        $this->user_id = $mapping->user_id;
        $this->nama_tool = $mapping->nama_tool;
        $this->url_domain = $mapping->url_domain;
        $this->is_active = $mapping->is_active;

        $this->resetValidation();
        $this->showForm = true;
    }

    public function save(): void
    {
        $this->authorize('manage-job-tools');

        $data = $this->validate();

        // Domain dinormalisasi supaya "https://www.Ads.TikTok.com/" dan
        // "ads.tiktok.com" tidak menghasilkan dua mapping berbeda.
        $data['url_domain'] = JobToolMapping::normalizeDomain($data['url_domain']);

        JobToolMapping::updateOrCreate(['id' => $this->editingId], $data);

        $this->showForm = false;
        $this->resetForm();

        session()->flash('status', 'Mapping tool tersimpan.');
    }

    public function toggleActive(int $id): void
    {
        $this->authorize('manage-job-tools');

        $mapping = JobToolMapping::findOrFail($id);
        $mapping->update(['is_active' => ! $mapping->is_active]);
    }

    public function delete(int $id): void
    {
        $this->authorize('manage-job-tools');

        JobToolMapping::findOrFail($id)->delete();

        session()->flash('status', 'Mapping tool dihapus.');
    }

    public function cancel(): void
    {
        $this->showForm = false;
        $this->resetForm();
    }

    #[Computed]
    public function mappings()
    {
        return JobToolMapping::with('user:id,name')
            ->withCount('activityLogs')
            ->orderBy('user_id')
            ->orderBy('nama_tool')
            ->get();
    }

    #[Computed]
    public function users()
    {
        return User::active()->orderBy('name')->get(['id', 'name', 'jabatan']);
    }

    private function resetForm(): void
    {
        $this->reset(['editingId', 'user_id', 'nama_tool', 'url_domain', 'is_active']);
        $this->resetValidation();
    }

    public function render()
    {
        return view('livewire.admin.job-tool-mapping-manager')->layout('layouts.app');
    }
}
