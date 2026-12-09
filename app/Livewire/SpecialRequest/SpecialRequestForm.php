<?php

namespace App\Livewire\SpecialRequest;

use App\Enums\DurasiMode;
use App\Enums\SpecialRequestType;
use App\Exceptions\LeaveException;
use App\Exceptions\SpecialRequestException;
use App\Models\Branch;
use App\Models\SpecialRequest;
use App\Services\SpecialRequestService;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Computed;
use Livewire\Component;
use Livewire\WithPagination;

/**
 * Visit dan WFH ditangani satu form. Visit menambah pin lokasi tujuan;
 * mode "sebagian" menambah jam keluar & kembali.
 */
class SpecialRequestForm extends Component
{
    use WithPagination;

    public bool $showForm = false;

    public string $jenis = 'wfh';

    public string $durasi_mode = 'sehari';

    public string $jam_keluar = '';

    public string $jam_kembali = '';

    public string $tanggal_mulai = '';

    public string $tanggal_selesai = '';

    public string $alasan = '';

    // Pin lokasi visit (diisi lewat map picker).
    public ?float $lat = null;

    public ?float $lng = null;

    public int $radius_meter = 100;

    public string $alamat = '';

    public string $errorMessage = '';

    protected function rules(): array
    {
        $isVisit = $this->jenis === SpecialRequestType::VisitCabang->value;
        $isSebagian = $this->durasi_mode === DurasiMode::Sebagian->value;

        return [
            'jenis' => ['required', Rule::in(array_column(SpecialRequestType::cases(), 'value'))],
            'durasi_mode' => ['required', Rule::in(array_column(DurasiMode::cases(), 'value'))],
            'jam_keluar' => [Rule::requiredIf($isSebagian), 'nullable', 'date_format:H:i'],
            'jam_kembali' => [Rule::requiredIf($isSebagian), 'nullable', 'date_format:H:i', 'after:jam_keluar'],
            'tanggal_mulai' => ['required', 'date'],
            'tanggal_selesai' => ['required', 'date', 'after_or_equal:tanggal_mulai'],
            'alasan' => ['nullable', 'string', 'max:1000'],
            'lat' => [Rule::requiredIf($isVisit), 'nullable', 'numeric', 'between:-90,90'],
            'lng' => [Rule::requiredIf($isVisit), 'nullable', 'numeric', 'between:-180,180'],
            'radius_meter' => ['required', 'integer', 'between:'.Branch::RADIUS_MIN.','.Branch::RADIUS_MAX],
            'alamat' => ['nullable', 'string', 'max:500'],
        ];
    }

    protected function messages(): array
    {
        return [
            'lat.required' => 'Titik lokasi visit belum ditentukan di peta.',
            'lng.required' => 'Titik lokasi visit belum ditentukan di peta.',
            'jam_keluar.required' => 'Jam keluar wajib diisi untuk mode sebagian hari.',
            'jam_kembali.required' => 'Jam kembali wajib diisi untuk mode sebagian hari.',
            'jam_kembali.after' => 'Jam kembali harus setelah jam keluar.',
            'tanggal_selesai.after_or_equal' => 'Tanggal selesai tidak boleh sebelum tanggal mulai.',
        ];
    }

    public function mount(): void
    {
        $this->authorize('request-special');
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

    public function updatedJenis(): void
    {
        // Lokasi pin tidak relevan untuk WFH.
        if ($this->jenis === SpecialRequestType::Wfh->value) {
            $this->reset(['lat', 'lng', 'alamat']);
            $this->radius_meter = 100;
        }
    }

    public function save(SpecialRequestService $service): void
    {
        $this->authorize('request-special');
        $this->errorMessage = '';

        $data = $this->validate();

        $lokasi = $this->jenis === SpecialRequestType::VisitCabang->value
            ? [
                'lat' => (float) $data['lat'],
                'lng' => (float) $data['lng'],
                'radius' => (int) $data['radius_meter'],
                'alamat' => $data['alamat'] ?: null,
            ]
            : null;

        $jam = $this->durasi_mode === DurasiMode::Sebagian->value
            ? ['keluar' => $data['jam_keluar'], 'kembali' => $data['jam_kembali']]
            : null;

        try {
            $service->create(
                auth()->user(),
                SpecialRequestType::from($data['jenis']),
                DurasiMode::from($data['durasi_mode']),
                \Carbon\Carbon::parse($data['tanggal_mulai']),
                \Carbon\Carbon::parse($data['tanggal_selesai']),
                $lokasi,
                $jam,
                $data['alasan'] ?? null,
            );
        } catch (SpecialRequestException|LeaveException $e) {
            $this->errorMessage = $e->getMessage();

            return;
        }

        $this->showForm = false;
        $this->resetForm();
        unset($this->requests);

        session()->flash('status', 'Pengajuan terkirim dan menunggu persetujuan.');
    }

    public function cancelRequest(int $id, SpecialRequestService $service): void
    {
        $request = SpecialRequest::findOrFail($id);

        $this->authorize('cancel', $request);

        $service->cancel($request);

        unset($this->requests);

        session()->flash('status', 'Pengajuan dibatalkan.');
    }

    #[Computed]
    public function requests()
    {
        return SpecialRequest::where('user_id', auth()->id())
            ->with('approver:id,name')
            ->orderByDesc('created_at')
            ->paginate(10);
    }

    private function resetForm(): void
    {
        $this->reset([
            'jenis', 'durasi_mode', 'jam_keluar', 'jam_kembali',
            'tanggal_mulai', 'tanggal_selesai', 'alasan',
            'lat', 'lng', 'alamat', 'errorMessage',
        ]);
        $this->radius_meter = 100;
        $this->resetValidation();
    }

    public function render()
    {
        return view('livewire.special-request.special-request-form')->layout('layouts.app');
    }
}
