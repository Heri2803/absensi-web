<?php

namespace App\Livewire\Attendance;

use App\Enums\AttendanceType;
use App\Enums\DurasiMode;
use App\Enums\RequestStatus;
use App\Exceptions\AttendanceException;
use App\Exceptions\PhotoStorageException;
use App\Models\Attendance;
use App\Models\LeaveRequest;
use App\Models\SpecialRequest;
use App\Services\AttendanceService;
use Livewire\Attributes\Computed;
use Livewire\Component;

/**
 * Halaman absen harian. Check-in, absen kembali, dan check-out digabung dalam
 * satu komponen karena ketiganya memakai permukaan yang identik (kamera + GPS)
 * dan hanya berbeda pada aksi submit.
 */
class Today extends Component
{
    /** Data dari kamera & GPS, diisi lewat entangle dari Alpine. */
    public ?string $photo = null;

    public ?float $lat = null;

    public ?float $lng = null;

    public ?int $accuracy = null;

    /**
     * Mode absen masuk: office | wfh | visit_office | visit_location.
     * visit_office = mulai hari di kantor; visit_location = langsung ke lokasi visit.
     */
    public string $mode = 'office';

    public string $errorMessage = '';

    public function mount(): void
    {
        $this->authorize('view-own-attendance');
        $this->mode = array_key_first($this->availableModes());
    }

    public function checkIn(AttendanceService $service): void
    {
        $this->authorize('view-own-attendance');
        $this->errorMessage = '';

        [$type, $start] = $this->modeToPayload($this->mode);

        try {
            $service->checkIn(auth()->user(), [
                'type' => $type,
                'start' => $start,
                'lat' => $this->lat,
                'lng' => $this->lng,
                'accuracy' => $this->accuracy,
                'photo' => $this->photo,
            ]);
        } catch (AttendanceException|PhotoStorageException $e) {
            $this->errorMessage = $e->getMessage();

            return;
        }

        $this->afterAction('Absen masuk berhasil dicatat.');
    }

    public function checkReturn(AttendanceService $service): void
    {
        $this->authorize('view-own-attendance');
        $this->errorMessage = '';

        try {
            $service->checkReturn(auth()->user(), [
                'lat' => $this->lat,
                'lng' => $this->lng,
                'accuracy' => $this->accuracy,
                'photo' => $this->photo,
            ]);
        } catch (AttendanceException|PhotoStorageException $e) {
            $this->errorMessage = $e->getMessage();

            return;
        }

        $this->afterAction('Absen kembali ke kantor tercatat. Jangan lupa absen pulang nanti.');
    }

    public function checkOut(AttendanceService $service): void
    {
        $this->authorize('view-own-attendance');
        $this->errorMessage = '';

        try {
            $service->checkOut(auth()->user(), [
                'lat' => $this->lat,
                'lng' => $this->lng,
                'accuracy' => $this->accuracy,
                'photo' => $this->photo,
            ]);
        } catch (AttendanceException|PhotoStorageException $e) {
            $this->errorMessage = $e->getMessage();

            return;
        }

        $this->afterAction('Absen pulang berhasil dicatat.');
    }

    #[Computed]
    public function attendance(): ?Attendance
    {
        return auth()->user()->attendances()
            ->whereDate('tanggal', today())
            ->with('specialRequest')
            ->first();
    }

    /**
     * Pengajuan WFH / visit yang disetujui dan berlaku hari ini.
     *
     * @return \Illuminate\Support\Collection<int, SpecialRequest>
     */
    #[Computed]
    public function activeRequests()
    {
        return SpecialRequest::where('user_id', auth()->id())
            ->activeOn(today()->toDateString())
            ->get();
    }

    /**
     * Mode absen masuk yang tersedia hari ini. Office selalu ada; WFH/visit
     * hanya muncul kalau pengajuannya sudah disetujui. Visit memunculkan dua
     * pilihan titik mulai.
     *
     * @return array<string, string>
     */
    #[Computed]
    public function availableModes(): array
    {
        $modes = [];

        foreach ($this->activeRequests as $request) {
            if ($request->jenis->toAttendanceType() === AttendanceType::Wfh) {
                $modes['wfh'] = 'Work From Home';
            } else {
                $label = $request->alamat ?: 'Lokasi Visit';
                $modes['visit_location'] = 'Mulai di lokasi visit ('.$label.')';
                $modes['visit_office'] = 'Mulai di kantor, lalu berangkat visit';
            }
        }

        // Office ditaruh terakhir supaya, kalau ada visit/WFH aktif, itu yang
        // jadi default (paling mungkin dimaksud hari itu).
        $modes['office'] = 'Di Kantor';

        return $modes;
    }

    /**
     * Apakah karyawan boleh menekan "Absen Kembali ke Kantor" sekarang.
     */
    #[Computed]
    public function canReturn(): bool
    {
        $att = $this->attendance;

        return $att
            && $att->hasCheckedIn()
            && ! $att->hasCheckedOut()
            && ! $att->hasReturned()
            && $att->type === AttendanceType::Visit
            && $att->specialRequest
            && $att->specialRequest->durasi_mode === DurasiMode::Sebagian;
    }

    /**
     * Pengajuan cuti/izin/sakit yang sudah disetujui dan menutup hari ini.
     * Kalau ada, absensi dinonaktifkan — karyawan tercatat tidak masuk, jadi
     * tidak boleh absen (mencegah akal-akalan). Cermin dari guard di
     * AttendanceService::guardLeave().
     */
    #[Computed]
    public function leaveToday(): ?LeaveRequest
    {
        return auth()->user()->leaveRequests()
            ->approved()
            ->where('tanggal_mulai', '<=', today()->toDateString())
            ->where('tanggal_selesai', '>=', today()->toDateString())
            ->first();
    }

    #[Computed]
    public function schedule()
    {
        return auth()->user()->workSchedule();
    }

    #[Computed]
    public function pendingRequestCount(): int
    {
        return SpecialRequest::where('user_id', auth()->id())
            ->where('status', RequestStatus::Pending)
            ->count();
    }

    /**
     * @return array{0: string, 1: string} [type, start]
     */
    private function modeToPayload(string $mode): array
    {
        return match ($mode) {
            'wfh' => ['wfh', 'visit_location'],
            'visit_office' => ['visit', 'office'],
            'visit_location' => ['visit', 'visit_location'],
            default => ['office', 'office'],
        };
    }

    private function afterAction(string $message): void
    {
        $this->reset(['photo', 'lat', 'lng', 'accuracy']);
        unset($this->attendance);

        session()->flash('status', $message);
    }

    public function render()
    {
        return view('livewire.attendance.today')->layout('layouts.app');
    }
}
