<?php

namespace App\Livewire\Admin;

use App\Models\HolidayWorkGrant;
use App\Models\User;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Computed;
use Livewire\Component;

/**
 * HR memberi izin masuk pada hari libur / hari non-kerja untuk user tertentu.
 * Gerbang: manage-branches (sama seperti pengelolaan hari libur & jadwal).
 */
class HolidayWorkGrantManager extends Component
{
    public ?int $user_id = null;

    public string $tanggal = '';

    public string $alasan = '';

    protected function rules(): array
    {
        return [
            'user_id' => ['required', 'integer', 'exists:users,id'],
            'tanggal' => ['required', 'date'],
            'alasan' => ['nullable', 'string', 'max:255'],
        ];
    }

    protected function messages(): array
    {
        return [
            'user_id.required' => 'Pilih karyawan yang diberi izin.',
        ];
    }

    public function mount(): void
    {
        $this->authorize('manage-branches');
    }

    public function save(): void
    {
        $this->authorize('manage-branches');

        $data = $this->validate();

        if (HolidayWorkGrant::existsFor(User::find($data['user_id']), $data['tanggal'])) {
            $this->addError('tanggal', 'Karyawan ini sudah punya izin di tanggal tersebut.');

            return;
        }

        HolidayWorkGrant::create([
            'user_id' => $data['user_id'],
            'tanggal' => $data['tanggal'],
            'granted_by' => auth()->id(),
            'alasan' => $data['alasan'] ?: null,
        ]);

        $this->reset(['user_id', 'tanggal', 'alasan']);
        $this->resetValidation();

        session()->flash('status', 'Izin masuk hari libur diberikan.');
    }

    public function delete(int $id): void
    {
        $this->authorize('manage-branches');

        HolidayWorkGrant::findOrFail($id)->delete();

        session()->flash('status', 'Izin masuk dicabut.');
    }

    #[Computed]
    public function grants()
    {
        return HolidayWorkGrant::with(['user:id,name', 'grantedBy:id,name'])
            ->orderByDesc('tanggal')
            ->get();
    }

    #[Computed]
    public function users()
    {
        return User::active()->orderBy('name')->get(['id', 'name', 'jabatan']);
    }

    public function render()
    {
        return view('livewire.admin.holiday-work-grant-manager')->layout('layouts.app');
    }
}
