<?php

namespace App\Livewire\Leave;

use App\Enums\LeaveType;
use App\Exceptions\LeaveException;
use App\Models\LeaveRequest;
use App\Services\LeaveBalanceService;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Computed;
use Livewire\Component;
use Livewire\WithFileUploads;
use Livewire\WithPagination;

class LeaveRequestForm extends Component
{
    use WithFileUploads, WithPagination;

    public bool $showForm = false;

    public string $jenis = 'cuti_tahunan';

    public string $tanggal_mulai = '';

    public string $tanggal_selesai = '';

    public string $alasan = '';

    public $lampiran = null;

    public string $errorMessage = '';

    protected function rules(): array
    {
        // Sakit wajib melampirkan surat dokter (dasar gaji pokok tetap dibayar);
        // jenis lain tetap opsional.
        $lampiranWajib = LeaveType::tryFrom($this->jenis)?->requiresAttachment() ?? false;

        return [
            'jenis' => ['required', Rule::in(array_column(LeaveType::cases(), 'value'))],
            'tanggal_mulai' => ['required', 'date'],
            'tanggal_selesai' => ['required', 'date', 'after_or_equal:tanggal_mulai'],
            'alasan' => ['required', 'string', 'min:5', 'max:1000'],
            'lampiran' => [$lampiranWajib ? 'required' : 'nullable', 'file', 'mimes:jpg,jpeg,png,pdf', 'max:4096'],
        ];
    }

    protected function messages(): array
    {
        return [
            'tanggal_selesai.after_or_equal' => 'Tanggal selesai tidak boleh sebelum tanggal mulai.',
            'lampiran.required' => 'Pengajuan sakit wajib melampirkan surat dokter (JPG, PNG, atau PDF).',
            'lampiran.mimes' => 'Lampiran harus berupa JPG, PNG, atau PDF.',
            'lampiran.max' => 'Ukuran lampiran maksimal 4 MB.',
        ];
    }

    public function mount(LeaveBalanceService $service): void
    {
        $this->authorize('request-leave');

        // Saldo tahun berjalan dibuat begitu karyawan membuka halaman ini,
        // supaya HR tidak perlu menyiapkannya satu per satu.
        $service->ensureBalance(auth()->user());
    }

    public function create(): void
    {
        $this->resetForm();
        $this->showForm = true;
    }

    public function cancelForm(): void
    {
        $this->showForm = false;
        $this->resetForm();
    }

    /**
     * Pratinjau jumlah hari kerja, dihitung ulang tiap tanggal berubah supaya
     * karyawan tahu berapa saldo yang akan terpotong sebelum mengirim.
     */
    #[Computed]
    public function previewDays(): ?int
    {
        if (blank($this->tanggal_mulai) || blank($this->tanggal_selesai)) {
            return null;
        }

        try {
            return app(LeaveBalanceService::class)->countWorkingDays(
                auth()->user(),
                \Carbon\Carbon::parse($this->tanggal_mulai),
                \Carbon\Carbon::parse($this->tanggal_selesai),
            );
        } catch (\Throwable) {
            return null;
        }
    }

    public function save(LeaveBalanceService $service): void
    {
        $this->authorize('request-leave');
        $this->errorMessage = '';

        $data = $this->validate();
        $user = auth()->user();

        // Lampiran disimpan lebih dulu supaya path-nya bisa ikut ke service,
        // lalu dibersihkan kembali kalau validasinya ternyata gagal.
        $path = $this->lampiran
            ? $this->lampiran->store('leaves/'.now()->format('Y/m').'/'.$user->id, 'local')
            : null;

        try {
            $service->submit(
                $user,
                LeaveType::from($data['jenis']),
                \Carbon\Carbon::parse($data['tanggal_mulai']),
                \Carbon\Carbon::parse($data['tanggal_selesai']),
                $data['alasan'],
                $path,
            );
        } catch (LeaveException $e) {
            if ($path) {
                Storage::disk('local')->delete($path);
            }

            $this->errorMessage = $e->getMessage();

            return;
        }

        $this->showForm = false;
        $this->resetForm();
        unset($this->requests, $this->balance);

        session()->flash('status', 'Pengajuan terkirim dan menunggu persetujuan.');
    }

    public function cancelRequest(int $id, LeaveBalanceService $service): void
    {
        $request = LeaveRequest::findOrFail($id);

        $this->authorize('cancel', $request);

        $service->cancel($request);

        unset($this->requests);

        session()->flash('status', 'Pengajuan dibatalkan.');
    }

    #[Computed]
    public function balance()
    {
        return auth()->user()->leaveBalanceFor();
    }

    /**
     * Saran (bukan larangan) agar karyawan tidak menghabiskan jatah cuti di
     * paruh pertama tahun, supaya masih ada sisa untuk akhir tahun. (#7)
     */
    #[Computed]
    public function suggestReserve(): bool
    {
        return LeaveType::from($this->jenis)->deductsBalance()
            && now()->month <= 6
            && (int) ($this->balance?->sisa ?? 0) > 0;
    }

    #[Computed]
    public function requests()
    {
        return LeaveRequest::where('user_id', auth()->id())
            ->with('approver:id,name')
            ->orderByDesc('created_at')
            ->paginate(10);
    }

    private function resetForm(): void
    {
        $this->reset(['jenis', 'tanggal_mulai', 'tanggal_selesai', 'alasan', 'lampiran', 'errorMessage']);
        $this->resetValidation();
    }

    public function render()
    {
        return view('livewire.leave.leave-request-form')->layout('layouts.app');
    }
}
