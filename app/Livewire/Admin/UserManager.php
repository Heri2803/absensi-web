<?php

namespace App\Livewire\Admin;

use App\Models\Branch;
use App\Models\User;
use App\Services\LeaveBalanceService;
use App\Support\NipGenerator;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Computed;
use Livewire\Component;
use Livewire\WithPagination;
use Spatie\Permission\Models\Role;

class UserManager extends Component
{
    use WithPagination;

    public string $search = '';

    public bool $showForm = false;

    public ?int $editingId = null;

    // --- state form ---
    public string $name = '';

    public string $email = '';

    public string $nip = '';

    public string $jabatan = '';

    public string $phone = '';

    public ?int $branch_id = null;

    public ?int $supervisor_id = null;

    public string $role = '';

    public int $total_cuti = 12;

    /** Tanggal mulai kerja — dasar perhitungan jatah cuti (M12). */
    public ?string $joined_at = null;

    /** Gaji pokok bulanan per user (M16). String agar cocok dengan input rupiah. */
    public string $gaji_pokok = '0';

    /** Bila true, payroll karyawan ini otomatis difinalkan penjadwal akhir periode. */
    public bool $auto_finalize_payroll = false;

    /** Data bank untuk export gaji KOPRA. */
    public string $bank_code = '';

    public string $bank_account_no = '';

    public bool $is_active = true;

    /** Password hanya diisi saat membuat, atau untuk mereset. */
    public string $password = '';

    public ?string $generatedPassword = null;

    protected function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', Rule::unique('users', 'email')->ignore($this->editingId)],
            'jabatan' => ['nullable', 'string', 'max:255'],
            'phone' => ['nullable', 'string', 'max:30'],
            'branch_id' => ['nullable', 'integer', 'exists:branches,id'],
            'supervisor_id' => ['nullable', 'integer', 'exists:users,id', Rule::notIn([$this->editingId])],
            'role' => ['required', Rule::in($this->assignableRoleNames())],
            'total_cuti' => ['required', 'integer', 'between:0,60'],
            'joined_at' => ['nullable', 'date'],
            'gaji_pokok' => ['required', 'integer', 'min:0', 'max:1000000000'],
            'auto_finalize_payroll' => ['boolean'],
            'bank_code' => ['nullable', Rule::in(array_keys(config('kopra_banks', [])))],
            'bank_account_no' => ['nullable', 'string', 'max:40'],
            'is_active' => ['boolean'],
            'password' => [$this->editingId ? 'nullable' : 'nullable', 'string', 'min:8'],
        ];
    }

    protected function messages(): array
    {
        return [
            'supervisor_id.not_in' => 'Karyawan tidak bisa menjadi atasan dirinya sendiri.',
            'role.in' => 'Anda tidak berwenang memberikan role tersebut.',
        ];
    }

    /**
     * Role yang boleh diberikan aktor. Hanya Super Admin yang boleh membuat /
     * menaikkan akun ke Super Admin — mencegah eskalasi hak oleh HR.
     *
     * @return array<int, string>
     */
    private function assignableRoleNames(): array
    {
        return Role::query()
            ->when(
                ! auth()->user()->hasRole(RolePermissionSeeder::SUPER_ADMIN),
                fn ($q) => $q->where('name', '!=', RolePermissionSeeder::SUPER_ADMIN)
            )
            ->pluck('name')
            ->all();
    }

    public function mount(): void
    {
        $this->authorize('manage', User::class);
    }

    public function updatingSearch(): void
    {
        $this->resetPage();
    }

    /**
     * Saat tanggal masuk diubah, jatah cuti tahun ini diisi otomatis sesuai
     * masa kerja. HR masih boleh menyesuaikan angka setelahnya.
     */
    public function updatedJoinedAt(): void
    {
        if ($this->joined_at) {
            $this->total_cuti = app(LeaveBalanceService::class)->entitlementFor(
                new User(['joined_at' => $this->joined_at]),
                now()->year
            );
        }
    }

    public function create(): void
    {
        $this->resetForm();
        $this->showForm = true;
    }

    public function edit(int $id): void
    {
        $user = User::findOrFail($id);
        $this->authorize('update', $user);

        $this->editingId = $user->id;
        $this->name = $user->name;
        $this->email = $user->email;
        $this->nip = (string) $user->nip;
        $this->jabatan = (string) $user->jabatan;
        $this->phone = (string) $user->phone;
        $this->branch_id = $user->branch_id;
        $this->supervisor_id = $user->supervisor_id;
        $this->role = $user->getRoleNames()->first() ?? '';
        $this->total_cuti = $user->leaveBalanceFor()?->total_cuti ?? 12;
        $this->joined_at = $user->joined_at?->toDateString();
        $this->gaji_pokok = (string) (int) $user->gaji_pokok;
        $this->auto_finalize_payroll = (bool) $user->auto_finalize_payroll;
        $this->bank_code = (string) $user->bank_code;
        $this->bank_account_no = (string) $user->bank_account_no;
        $this->is_active = $user->is_active;
        $this->password = '';

        $this->resetValidation();
        $this->generatedPassword = null;
        $this->showForm = true;
    }

    public function save(LeaveBalanceService $leaves): void
    {
        // Membuat akun cukup butuh manage-users; mengedit akun yang sudah ada
        // tunduk pada perlindungan Super Admin di UserPolicy::update().
        if ($this->editingId) {
            $this->authorize('update', User::findOrFail($this->editingId));
        } else {
            $this->authorize('manage', User::class);
        }

        $data = $this->validate();

        // Saat membuat akun baru: kalau HR tidak mengisi password, sistem
        // membuatkan yang acak dan menampilkannya sekali untuk diserahkan.
        $plain = null;

        if (! $this->editingId) {
            $plain = $data['password'] !== '' ? $data['password'] : Str::password(12);
        } elseif ($data['password'] !== '') {
            $plain = $data['password'];
        }

        // NIP dibuat otomatis saat akun baru (URB-<ROLE>-NNN) dan tidak diubah
        // saat edit — jadi urutannya stabil.
        $nip = $this->editingId
            ? User::find($this->editingId)->nip
            : app(NipGenerator::class)->next($data['role']);

        $user = User::updateOrCreate(
            ['id' => $this->editingId],
            [
                'name' => $data['name'],
                'email' => $data['email'],
                'nip' => $nip,
                'jabatan' => $data['jabatan'] ?: null,
                'phone' => $data['phone'] ?: null,
                'branch_id' => $data['branch_id'],
                'supervisor_id' => $data['supervisor_id'],
                'joined_at' => $data['joined_at'] ?: null,
                'gaji_pokok' => $data['gaji_pokok'],
                'auto_finalize_payroll' => $data['auto_finalize_payroll'],
                'bank_code' => $data['bank_code'] ?: null,
                'bank_account_no' => $data['bank_account_no'] ?: null,
                'is_active' => $data['is_active'],
                'email_verified_at' => now(),
            ] + ($plain ? ['password' => Hash::make($plain)] : [])
        );

        $user->syncRoles([$data['role']]);

        // Jatah cuti tahun berjalan dihitung otomatis dari masa kerja (M12);
        // field di form bersifat read-only, jadi angkanya tidak dipercaya.
        $balance = $leaves->ensureBalance($user);
        $balance->update(['total_cuti' => $leaves->entitlementFor($user, now()->year)]);

        $this->showForm = false;

        if ($plain && ! $this->editingId) {
            // Tampilkan password baru sekali; form ditutup tapi info ini tetap.
            $this->generatedPassword = $plain;
        }

        $this->reset(['editingId', 'name', 'email', 'nip', 'jabatan', 'phone', 'branch_id', 'supervisor_id', 'role', 'total_cuti', 'joined_at', 'gaji_pokok', 'auto_finalize_payroll', 'bank_code', 'bank_account_no', 'is_active', 'password']);
        $this->total_cuti = 12;

        session()->flash('status', 'Data karyawan tersimpan.');
    }

    public function toggleActive(int $id): void
    {
        $user = User::findOrFail($id);
        $this->authorize('deactivate', $user);

        $user->update(['is_active' => ! $user->is_active]);
    }

    public function cancel(): void
    {
        $this->showForm = false;
        $this->resetForm();
    }

    #[Computed]
    public function users()
    {
        return User::query()
            ->with(['branch:id,nama_cabang', 'supervisor:id,name', 'roles:id,name'])
            ->when($this->search !== '', fn ($q) => $q->where(
                fn ($w) => $w->where('name', 'like', "%{$this->search}%")
                    ->orWhere('email', 'like', "%{$this->search}%")
                    ->orWhere('nip', 'like', "%{$this->search}%")
            ))
            ->orderBy('name')
            ->paginate(15);
    }

    #[Computed]
    public function branches()
    {
        return Branch::orderBy('nama_cabang')->get(['id', 'nama_cabang']);
    }

    #[Computed]
    public function roles()
    {
        return collect($this->assignableRoleNames())->sort()->values();
    }

    #[Computed]
    public function supervisors()
    {
        return User::active()
            ->when($this->editingId, fn ($q) => $q->whereKeyNot($this->editingId))
            ->orderBy('name')
            ->get(['id', 'name', 'jabatan']);
    }

    private function resetForm(): void
    {
        $this->reset(['editingId', 'name', 'email', 'nip', 'jabatan', 'phone', 'branch_id', 'supervisor_id', 'role', 'joined_at', 'gaji_pokok', 'auto_finalize_payroll', 'bank_code', 'bank_account_no', 'is_active', 'password', 'generatedPassword']);
        $this->total_cuti = 12;
        $this->resetValidation();
    }

    public function render()
    {
        return view('livewire.admin.user-manager')->layout('layouts.app');
    }
}
