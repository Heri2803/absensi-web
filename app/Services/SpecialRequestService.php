<?php

namespace App\Services;

use App\Enums\DurasiMode;
use App\Enums\RequestStatus;
use App\Enums\SpecialRequestType;
use App\Exceptions\SpecialRequestException;
use App\Models\LeaveRequest;
use App\Models\SpecialRequest;
use App\Models\User;
use App\Notifications\SpecialRequestProcessed;
use App\Notifications\SpecialRequestSubmitted;
use App\Support\ApprovalRecipients;
use Carbon\CarbonInterface;
use Illuminate\Support\Facades\Notification;

class SpecialRequestService
{
    public function __construct(private readonly LeaveBalanceService $leaves) {}

    /**
     * Memvalidasi dan membuat pengajuan. Semua aturan dikumpulkan di sini
     * supaya Livewire, API, maupun seeder tunduk pada aturan yang sama.
     *
     * @param  array{lat: float, lng: float, radius: int, alamat: ?string}|null  $lokasi  titik pin visit
     * @param  array{keluar: string, kembali: string}|null  $jam  wajib untuk mode sebagian
     */
    public function create(
        User $user,
        SpecialRequestType $jenis,
        DurasiMode $durasiMode,
        CarbonInterface $mulai,
        CarbonInterface $selesai,
        ?array $lokasi,
        ?array $jam,
        ?string $alasan,
    ): SpecialRequest {
        // Visit wajib punya titik lokasi tujuan (pin peta).
        if ($jenis->requiresLocation() && $lokasi === null) {
            throw SpecialRequestException::locationRequired();
        }

        // Mode sebagian wajib punya jam keluar & kembali yang urut.
        if ($durasiMode->needsHours()) {
            if ($jam === null) {
                throw SpecialRequestException::hoursRequired();
            }

            if ($jam['kembali'] <= $jam['keluar']) {
                throw SpecialRequestException::invalidHours();
            }
        }

        $this->guardOverlap($user, $mulai->toDateString(), $selesai->toDateString());

        // Pengajuan yang seluruh rentangnya jatuh di akhir pekan / hari libur
        // tidak ada gunanya — tidak akan pernah bisa dipakai untuk absen.
        if ($this->leaves->countWorkingDays($user, $mulai, $selesai) === 0) {
            throw SpecialRequestException::noWorkingDays();
        }

        $request = SpecialRequest::create([
            'user_id' => $user->id,
            'jenis' => $jenis,
            'durasi_mode' => $durasiMode,
            'jam_keluar' => $durasiMode->needsHours() ? $jam['keluar'] : null,
            'jam_kembali' => $durasiMode->needsHours() ? $jam['kembali'] : null,
            'lat' => $lokasi['lat'] ?? null,
            'lng' => $lokasi['lng'] ?? null,
            'radius_meter' => $lokasi['radius'] ?? null,
            'alamat' => $lokasi['alamat'] ?? null,
            'tanggal_mulai' => $mulai->toDateString(),
            'tanggal_selesai' => $selesai->toDateString(),
            'alasan' => $alasan,
            'status' => RequestStatus::Pending,
        ]);

        Notification::send(
            ApprovalRecipients::forRequester($user, 'approve-special'),
            new SpecialRequestSubmitted($request)
        );

        return $request;
    }

    public function approve(SpecialRequest $request, User $approver): SpecialRequest
    {
        if ($request->status->isFinal()) {
            throw SpecialRequestException::alreadyFinalised();
        }

        $request->update([
            'status' => RequestStatus::Approved,
            'approved_by' => $approver->id,
            'approved_at' => now(),
            'rejection_reason' => null,
        ]);

        $approved = $request->fresh();

        $approved->user->notify(new SpecialRequestProcessed($approved));

        return $approved;
    }

    public function reject(SpecialRequest $request, User $approver, string $reason): SpecialRequest
    {
        if ($request->status->isFinal()) {
            throw SpecialRequestException::alreadyFinalised();
        }

        $request->update([
            'status' => RequestStatus::Rejected,
            'approved_by' => $approver->id,
            'approved_at' => now(),
            'rejection_reason' => $reason,
        ]);

        $rejected = $request->fresh();

        $rejected->user->notify(new SpecialRequestProcessed($rejected));

        return $rejected;
    }

    public function cancel(SpecialRequest $request): SpecialRequest
    {
        if ($request->status->isFinal()) {
            throw SpecialRequestException::alreadyFinalised();
        }

        $request->update(['status' => RequestStatus::Cancelled]);

        return $request->fresh();
    }

    /**
     * Menarik persetujuan. Tidak ada saldo yang perlu dikembalikan seperti pada
     * cuti — efeknya hanya mencabut hak absen WFH/visit ke depan.
     */
    public function revoke(SpecialRequest $request): SpecialRequest
    {
        if ($request->status !== RequestStatus::Approved) {
            throw SpecialRequestException::notApproved();
        }

        $request->update(['status' => RequestStatus::Cancelled]);

        return $request->fresh();
    }

    // ------------------------------------------------------------- Internal

    /**
     * Satu orang tidak boleh punya dua rencana berbeda untuk hari yang sama —
     * baik sesama pengajuan khusus, maupun bertabrakan dengan cuti.
     */
    private function guardOverlap(User $user, string $mulai, string $selesai): void
    {
        $bentrokKhusus = SpecialRequest::where('user_id', $user->id)
            ->whereIn('status', [RequestStatus::Pending, RequestStatus::Approved])
            ->overlapping($mulai, $selesai)
            ->exists();

        if ($bentrokKhusus) {
            throw SpecialRequestException::overlappingSpecial();
        }

        $bentrokCuti = LeaveRequest::where('user_id', $user->id)
            ->whereIn('status', [RequestStatus::Pending, RequestStatus::Approved])
            ->overlapping($mulai, $selesai)
            ->exists();

        if ($bentrokCuti) {
            throw SpecialRequestException::overlappingLeave();
        }
    }
}
