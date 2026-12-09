<?php

namespace App\Services;

use App\Enums\AttendanceStatus;
use App\Enums\LeaveType;
use App\Enums\RequestStatus;
use App\Exceptions\LeaveException;
use App\Models\Attendance;
use App\Models\Holiday;
use App\Models\LeaveBalance;
use App\Models\LeaveRequest;
use App\Models\User;
use App\Models\WorkSchedule;
use App\Notifications\LeaveBalanceLowAlert;
use App\Notifications\LeaveRequestApproved;
use App\Notifications\LeaveRequestRejected;
use App\Notifications\LeaveRequestSubmitted;
use App\Support\ApprovalRecipients;
use Carbon\CarbonInterface;
use Carbon\CarbonPeriod;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;

class LeaveBalanceService
{
    public const DEFAULT_QUOTA = 12;

    /**
     * Ambang "saldo hampir habis" untuk pengingat di M6.
     */
    public const LOW_THRESHOLD = 3;

    /**
     * Hari kerja efektif dalam suatu rentang: mengikuti hari kerja pada jadwal
     * user, dikurangi tanggal yang terdaftar sebagai hari libur.
     *
     * @return array<int, string> daftar tanggal Y-m-d
     */
    public function workingDates(User $user, CarbonInterface $start, CarbonInterface $end): array
    {
        $schedule = WorkSchedule::resolveFor($user->branch_id)
            ?? throw LeaveException::noWorkSchedule();

        // Satu query untuk seluruh rentang, bukan per tanggal.
        $holidays = array_flip(Holiday::datesBetween($start, $end));

        $dates = [];

        foreach (CarbonPeriod::create($start->copy()->startOfDay(), $end->copy()->startOfDay()) as $date) {
            if (! $schedule->isWorkingDay($date)) {
                continue;
            }

            if (isset($holidays[$date->toDateString()])) {
                continue;
            }

            $dates[] = $date->toDateString();
        }

        return $dates;
    }

    public function countWorkingDays(User $user, CarbonInterface $start, CarbonInterface $end): int
    {
        return count($this->workingDates($user, $start, $end));
    }

    /**
     * Jatah cuti yang berhak diterima user pada suatu tahun, berdasar masa
     * kerja (joined_at):
     *   - Belum genap 1 tahun kerja → 0 (belum berhak cuti tahunan).
     *   - Tahun saat genap 1 tahun → prorata sisa bulan di tahun itu
     *     (12 - bulan ulang tahun kerja). Contoh masuk Okt → 12 - 10 = 2 hari.
     *   - Tahun-tahun berikutnya → penuh (DEFAULT_QUOTA).
     *
     * User tanpa joined_at dianggap sudah berhak penuh — menjaga kompatibilitas
     * data lama yang belum mengisi tanggal masuk.
     */
    public function entitlementFor(User $user, int $tahun): int
    {
        if (! $user->joined_at) {
            return self::DEFAULT_QUOTA;
        }

        $anniversary = $user->joined_at->copy()->addYear();

        if ($tahun < $anniversary->year) {
            return 0;
        }

        if ($tahun === $anniversary->year) {
            return max(0, self::DEFAULT_QUOTA - $anniversary->month);
        }

        return self::DEFAULT_QUOTA;
    }

    /**
     * Saldo tahun berjalan, dibuat otomatis kalau belum ada. Jatah baris baru
     * mengikuti masa kerja (lihat entitlementFor).
     */
    public function ensureBalance(User $user, ?int $tahun = null): LeaveBalance
    {
        $tahun = $tahun ?? now()->year;

        $balance = LeaveBalance::firstOrCreate(
            ['user_id' => $user->id, 'tahun' => $tahun],
            ['total_cuti' => $this->entitlementFor($user, $tahun), 'carried_over' => 0, 'terpakai' => 0]
        );

        // `sisa` dihitung MySQL sebagai generated column, jadi tidak ikut
        // terbawa dari INSERT dan bernilai null pada model yang baru dibuat.
        // Tanpa refresh, perbandingan seperti `$balance->sisa < $hari` akan
        // membandingkan null dan salah menolak pengajuan karyawan baru.
        if ($balance->wasRecentlyCreated) {
            $balance->refresh();
        }

        return $balance;
    }

    /**
     * Cek benturan dengan pengajuan lain milik user yang sama.
     * Yang dibatalkan dan ditolak tidak dihitung sebagai benturan.
     */
    public function hasOverlap(User $user, string $mulai, string $selesai, ?int $exceptId = null): bool
    {
        return LeaveRequest::where('user_id', $user->id)
            ->whereIn('status', [RequestStatus::Pending, RequestStatus::Approved])
            ->when($exceptId, fn ($q) => $q->whereKeyNot($exceptId))
            ->overlapping($mulai, $selesai)
            ->exists();
    }

    /**
     * Membuat pengajuan sekaligus memberi tahu para approver.
     *
     * Validasinya ditaruh di sini, bukan di komponen Livewire, supaya jalur
     * masuk mana pun tunduk pada aturan yang sama.
     */
    public function submit(
        User $user,
        LeaveType $jenis,
        CarbonInterface $mulai,
        CarbonInterface $selesai,
        string $alasan,
        ?string $lampiranPath = null,
    ): LeaveRequest {
        if ($this->hasOverlap($user, $mulai->toDateString(), $selesai->toDateString())) {
            throw LeaveException::overlapping();
        }

        $totalHari = $this->countWorkingDays($user, $mulai, $selesai);

        if ($totalHari === 0) {
            throw LeaveException::noWorkingDays();
        }

        if ($jenis->deductsBalance()) {
            $balance = $this->ensureBalance($user, $mulai->year);

            if ($balance->sisa < $totalHari) {
                throw LeaveException::insufficientBalance($totalHari, $balance->sisa);
            }
        }

        $request = LeaveRequest::create([
            'user_id' => $user->id,
            'jenis' => $jenis,
            'tanggal_mulai' => $mulai->toDateString(),
            'tanggal_selesai' => $selesai->toDateString(),
            'total_hari' => $totalHari,
            'alasan' => $alasan,
            'lampiran_path' => $lampiranPath,
            'status' => RequestStatus::Pending,
        ]);

        Notification::send(
            ApprovalRecipients::forRequester($user, 'approve-leave'),
            new LeaveRequestSubmitted($request)
        );

        return $request;
    }

    /**
     * Menyetujui pengajuan: potong saldo dan catat hari-harinya sebagai
     * Izin/Cuti di tabel absensi, dalam satu transaksi.
     */
    public function approve(LeaveRequest $request, User $approver): LeaveRequest
    {
        if ($request->status->isFinal()) {
            throw LeaveException::alreadyFinalised();
        }

        $approved = DB::transaction(function () use ($request, $approver) {
            if ($request->jenis->deductsBalance()) {
                $balance = $this->lockBalance($request);

                // Saldo bisa berubah antara saat pengajuan dibuat dan disetujui,
                // jadi diperiksa ulang di sini, bukan hanya di form.
                if ($balance->sisa < $request->total_hari) {
                    throw LeaveException::insufficientBalance($request->total_hari, $balance->sisa);
                }

                $balance->increment('terpakai', $request->total_hari);
            }

            $request->update([
                'status' => RequestStatus::Approved,
                'approved_by' => $approver->id,
                'approved_at' => now(),
                'rejection_reason' => null,
            ]);

            $this->writeAttendanceRows($request);

            return $request->fresh();
        });

        // Notifikasi dikirim setelah transaksi commit — kalau dikirim di
        // dalamnya, karyawan bisa menerima kabar persetujuan yang kemudian
        // di-rollback.
        $approved->user->notify(new LeaveRequestApproved($approved));

        $this->alertIfBalanceLow($approved);

        return $approved;
    }

    public function reject(LeaveRequest $request, User $approver, string $reason): LeaveRequest
    {
        if ($request->status->isFinal()) {
            throw LeaveException::alreadyFinalised();
        }

        $request->update([
            'status' => RequestStatus::Rejected,
            'approved_by' => $approver->id,
            'approved_at' => now(),
            'rejection_reason' => $reason,
        ]);

        $rejected = $request->fresh();

        $rejected->user->notify(new LeaveRequestRejected($rejected));

        return $rejected;
    }

    /**
     * Pembatalan oleh pemohon selagi masih pending — belum ada saldo yang
     * terpotong, jadi tidak ada yang perlu dikembalikan.
     */
    public function cancel(LeaveRequest $request): LeaveRequest
    {
        if ($request->status->isFinal()) {
            throw LeaveException::alreadyFinalised();
        }

        $request->update(['status' => RequestStatus::Cancelled]);

        return $request->fresh();
    }

    /**
     * Membatalkan pengajuan yang terlanjur disetujui (mis. karyawan batal cuti).
     * Saldo dikembalikan dan baris absensi Izin/Cuti dihapus.
     */
    public function revoke(LeaveRequest $request): LeaveRequest
    {
        if ($request->status !== RequestStatus::Approved) {
            throw LeaveException::notApproved();
        }

        return DB::transaction(function () use ($request) {
            if ($request->jenis->deductsBalance()) {
                $balance = $this->lockBalance($request);

                // max(0) menjaga kolom unsigned tidak underflow kalau data
                // sempat dikoreksi manual oleh HR.
                $balance->update([
                    'terpakai' => max(0, $balance->terpakai - $request->total_hari),
                ]);
            }

            $this->removeAttendanceRows($request);

            $request->update(['status' => RequestStatus::Cancelled]);

            return $request->fresh();
        });
    }

    // ------------------------------------------------------------- Internal

    /**
     * Peringatan saldo menipis dikirim tepat setelah pemotongan, saat angkanya
     * baru saja berubah — bukan lewat pemindaian harian yang mengulang pesan
     * yang sama setiap hari.
     */
    private function alertIfBalanceLow(LeaveRequest $request): void
    {
        if (! $request->jenis->deductsBalance()) {
            return;
        }

        $balance = $request->user->leaveBalanceFor($request->tanggal_mulai->year)?->fresh();

        if ($balance && $balance->isLow(config('absensi.notifications.low_balance_threshold'))) {
            $request->user->notify(new LeaveBalanceLowAlert($balance));
        }
    }

    private function lockBalance(LeaveRequest $request): LeaveBalance
    {
        $tahun = $request->tanggal_mulai->year;

        $balance = LeaveBalance::where('user_id', $request->user_id)
            ->where('tahun', $tahun)
            ->lockForUpdate()
            ->first();

        return $balance ?? throw LeaveException::noBalanceRecord($tahun);
    }

    /**
     * Menandai hari cuti/izin di tabel absensi supaya laporan bulanan utuh dan
     * command penanda alpha tidak perlu menebak.
     *
     * Tanggal yang sudah punya absensi nyata dibiarkan — data kehadiran asli
     * tidak boleh ditimpa oleh pengajuan.
     */
    private function writeAttendanceRows(LeaveRequest $request): void
    {
        $status = $request->jenis->toAttendanceStatus();
        $user = $request->user;

        foreach ($this->workingDates($user, $request->tanggal_mulai, $request->tanggal_selesai) as $tanggal) {
            $existing = Attendance::where('user_id', $user->id)->whereDate('tanggal', $tanggal)->first();

            if ($existing && $existing->status !== AttendanceStatus::Alpha) {
                continue;
            }

            $existing?->delete();

            Attendance::create([
                'user_id' => $user->id,
                'branch_id' => $user->branch_id,
                'tanggal' => $tanggal,
                'type' => \App\Enums\AttendanceType::Office,
                'status' => $status,
                'catatan' => 'Otomatis dari pengajuan #'.$request->id,
            ]);
        }
    }

    private function removeAttendanceRows(LeaveRequest $request): void
    {
        Attendance::where('user_id', $request->user_id)
            ->whereIn('status', [AttendanceStatus::Izin, AttendanceStatus::Cuti])
            ->where('catatan', 'Otomatis dari pengajuan #'.$request->id)
            ->delete();
    }
}
