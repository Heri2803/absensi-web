<?php

namespace App\Services;

use App\Enums\AttendanceStatus;
use App\Enums\AttendanceType;
use App\Enums\RequestStatus;
use App\Exceptions\AttendanceException;
use App\Jobs\SendTelegramMessage;
use App\Models\ActivityLog;
use App\Models\Attendance;
use App\Models\Branch;
use App\Models\Holiday;
use App\Models\HolidayWorkGrant;
use App\Models\SpecialRequest;
use App\Models\User;
use App\Models\WorkSchedule;
use App\Notifications\GeofenceFailedAlert;
use App\Support\ApprovalRecipients;
use App\Support\TelegramAttendanceMessage;
use Carbon\CarbonInterface;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;

class AttendanceService
{
    public function __construct(
        private readonly GeofenceService $geofence,
        private readonly PhotoStorageService $photos,
    ) {}

    /**
     * @param  array{type: string, start?: string, lat: float, lng: float, accuracy: ?float, photo: string}  $payload
     *   `start` = 'office' | 'visit_location' (hanya untuk visit; default visit_location)
     *
     * @throws AttendanceException
     */
    public function checkIn(User $user, array $payload): Attendance
    {
        $type = AttendanceType::from($payload['type']);
        $today = today();

        $this->guardAgainstDuplicateCheckIn($user, $today);
        $this->guardLeave($user, $today);

        $schedule = $this->resolveSchedule($user);
        $this->guardCalendar($schedule, $today, $user);

        [$target, $branch, $specialRequest] = $this->resolveCheckInContext(
            $user, $type, $today, $payload['start'] ?? 'visit_location'
        );

        [$distance, $flagReason] = $this->verifyLocation($type, $target, $payload, $user);

        $waktuIn = now();
        $deadline = $schedule->checkInDeadline($today);
        $lateMinutes = $waktuIn->greaterThan($deadline) ? $deadline->diffInMinutes($waktuIn) : 0;

        $path = $this->photos->storeSelfie($payload['photo'], $user, 'in');

        try {
            $attendance = Attendance::create([
                'user_id' => $user->id,
                'branch_id' => $branch?->id,
                'special_request_id' => $specialRequest?->id,
                'tanggal' => $today,
                'type' => $type,
                'waktu_in' => $waktuIn,
                'foto_in_path' => $path,
                'lat_in' => $payload['lat'],
                'lng_in' => $payload['lng'],
                'accuracy_in_meter' => $payload['accuracy'] ?? null,
                'distance_in_meter' => $distance,
                'ip_in' => $payload['ip'] ?? request()->ip(),
                'status' => $lateMinutes > 0 ? AttendanceStatus::Telat : AttendanceStatus::Hadir,
                'late_minutes' => $lateMinutes,
                'is_flagged' => $flagReason !== null,
                'flag_reason' => $flagReason,
            ]);

            $suffix = $lateMinutes > 0 ? " (telat {$lateMinutes} menit)" : '';
            ActivityLog::record('absen-masuk', "Absen masuk {$type->label()}{$suffix}", $attendance);

            $this->notifyTelegram($attendance, TelegramAttendanceMessage::MASUK);

            return $attendance;
        } catch (\Throwable $e) {
            // Jangan tinggalkan file yatim kalau insert gagal (mis. balapan
            // dengan unique constraint user_id+tanggal).
            $this->photos->delete($path);

            throw $e;
        }
    }

    /**
     * Absen kembali ke kantor — event di tengah untuk visit sebagian hari.
     * Mencegah auto check-out di jam kembali dan menandai bahwa karyawan sudah
     * di kantor untuk melanjutkan hari kerjanya.
     *
     * @param  array{lat: float, lng: float, accuracy: ?float, photo: string}  $payload
     *
     * @throws AttendanceException
     */
    public function checkReturn(User $user, array $payload): Attendance
    {
        $today = today();
        $attendance = $user->attendances()->whereDate('tanggal', $today)->with('specialRequest')->first();

        if (! $attendance || ! $attendance->hasCheckedIn()) {
            throw AttendanceException::notCheckedIn();
        }

        if ($attendance->hasCheckedOut()) {
            throw AttendanceException::alreadyCheckedOut();
        }

        $sr = $attendance->specialRequest;

        // Hanya visit sebagian hari yang punya konsep "kembali ke kantor".
        if ($attendance->type !== AttendanceType::Visit || ! $sr || $sr->isFullDay()) {
            throw AttendanceException::returnNotApplicable();
        }

        if ($attendance->hasReturned()) {
            throw AttendanceException::alreadyReturned();
        }

        // Kembali = berada di kantor (cabang home), wajib foto + GPS.
        $branch = $user->branch ?? throw AttendanceException::noBranchAssigned();
        [$distance, $flagReason] = $this->verifyLocation(
            AttendanceType::Office, GeofenceTarget::fromBranch($branch), $payload, $user
        );

        $path = $this->photos->storeSelfie($payload['photo'], $user, 'kembali');

        $attendance->update([
            'waktu_kembali' => now(),
            'foto_kembali_path' => $path,
            'lat_kembali' => $payload['lat'],
            'lng_kembali' => $payload['lng'],
            'accuracy_kembali_meter' => $payload['accuracy'] ?? null,
            'distance_kembali_meter' => $distance,
            'ip_kembali' => $payload['ip'] ?? request()->ip(),
            'is_flagged' => $attendance->is_flagged || $flagReason !== null,
            'flag_reason' => $this->mergeFlagReason($attendance->flag_reason, $flagReason),
        ]);

        ActivityLog::record('absen-kembali', 'Absen kembali ke kantor', $attendance);

        $this->notifyTelegram($attendance, TelegramAttendanceMessage::KEMBALI);

        return $attendance->fresh();
    }

    /**
     * @param  array{lat: float, lng: float, accuracy: ?float, photo: string}  $payload
     *
     * @throws AttendanceException
     */
    public function checkOut(User $user, array $payload): Attendance
    {
        $today = today();
        $attendance = $user->attendances()->whereDate('tanggal', $today)->with('specialRequest')->first();

        if (! $attendance || ! $attendance->hasCheckedIn()) {
            throw AttendanceException::notCheckedIn();
        }

        if ($attendance->hasCheckedOut()) {
            throw AttendanceException::alreadyCheckedOut();
        }

        $schedule = $this->resolveSchedule($user);
        $target = $this->resolveCheckOutTarget($user, $attendance);
        [$distance, $flagReason] = $this->verifyLocation($attendance->type, $target, $payload, $user);

        $waktuOut = now();
        $batasPulang = $schedule->earlyLeaveThreshold($today);
        $earlyMinutes = $waktuOut->lessThan($batasPulang) ? $waktuOut->diffInMinutes($batasPulang) : 0;

        $path = $this->photos->storeSelfie($payload['photo'], $user, 'out');

        $attendance->update([
            'waktu_out' => $waktuOut,
            'foto_out_path' => $path,
            'lat_out' => $payload['lat'],
            'lng_out' => $payload['lng'],
            'accuracy_out_meter' => $payload['accuracy'] ?? null,
            'distance_out_meter' => $distance,
            'ip_out' => $payload['ip'] ?? request()->ip(),
            'early_leave_minutes' => $earlyMinutes,
            'work_minutes' => $attendance->waktu_in->diffInMinutes($waktuOut),
            // Telat lebih berat daripada pulang cepat, jadi tidak ditimpa.
            'status' => $attendance->status === AttendanceStatus::Telat
                ? AttendanceStatus::Telat
                : ($earlyMinutes > 0 ? AttendanceStatus::PulangCepat : AttendanceStatus::Hadir),
            'is_flagged' => $attendance->is_flagged || $flagReason !== null,
            'flag_reason' => $this->mergeFlagReason($attendance->flag_reason, $flagReason),
        ]);

        ActivityLog::record('absen-pulang', 'Absen pulang', $attendance);

        $this->notifyTelegram($attendance, TelegramAttendanceMessage::PULANG);

        return $attendance->fresh();
    }

    /**
     * Menutup otomatis absensi WFH/visit yang lewat batas waktunya. Absensi
     * kantor TIDAK disentuh — cukup diingatkan lewat notifikasi (M6).
     *
     * @return int jumlah baris yang ditutup
     */
    public function autoCheckout(CarbonInterface $now): int
    {
        $closed = 0;

        Attendance::query()
            ->whereDate('tanggal', $now->toDateString())
            ->whereNotNull('waktu_in')
            ->whereNull('waktu_out')
            ->whereIn('type', [AttendanceType::Wfh->value, AttendanceType::Visit->value])
            ->with(['specialRequest', 'user'])
            ->chunkById(100, function ($rows) use ($now, &$closed) {
                foreach ($rows as $attendance) {
                    $deadline = $this->autoCheckoutDeadline($attendance, $now);

                    if ($deadline === null || $now->lessThan($deadline)) {
                        continue;
                    }

                    $this->closeAttendance($attendance, $deadline);
                    $this->notifyTelegram($attendance, TelegramAttendanceMessage::AUTO);
                    $closed++;
                }
            });

        return $closed;
    }

    /**
     * Tandai karyawan aktif yang tidak absen sama sekali pada tanggal tertentu.
     * Idempoten — aman dijalankan ulang.
     *
     * @return int jumlah baris alpha yang dibuat
     */
    public function markAbsentees(CarbonInterface $date): int
    {
        if (Holiday::isHoliday($date)) {
            return 0;
        }

        $created = 0;

        User::active()->with('branch')->chunkById(100, function ($users) use ($date, &$created) {
            foreach ($users as $user) {
                $schedule = WorkSchedule::resolveFor($user->branch_id);

                if (! $schedule || ! $schedule->isWorkingDay($date)) {
                    continue;
                }

                if ($this->hasApprovedLeave($user, $date->toDateString())) {
                    continue;
                }

                $exists = $user->attendances()->whereDate('tanggal', $date)->exists();

                if ($exists) {
                    continue;
                }

                DB::transaction(fn () => Attendance::create([
                    'user_id' => $user->id,
                    'branch_id' => $user->branch_id,
                    'tanggal' => $date->toDateString(),
                    'type' => AttendanceType::Office,
                    'status' => AttendanceStatus::Alpha,
                ]));

                $created++;
            }
        });

        return $created;
    }

    // ------------------------------------------------------ Auto check-out

    private function autoCheckoutDeadline(Attendance $attendance, CarbonInterface $now): ?CarbonInterface
    {
        $sr = $attendance->specialRequest;

        if (! $sr) {
            return null;
        }

        $date = $attendance->tanggal;

        // Sudah absen kembali ke kantor → diperlakukan seperti absensi kantor:
        // biar diingatkan notifikasi, bukan ditutup paksa di sini.
        if ($attendance->hasReturned()) {
            return null;
        }

        if ($sr->isFullDay()) {
            $schedule = WorkSchedule::resolveFor($attendance->user->branch_id);

            return $schedule ? $schedule->checkOutTime($date) : null;
        }

        // Mode sebagian: batas = jam kembali yang diajukan.
        return $sr->returnDeadlineOn($date);
    }

    private function closeAttendance(Attendance $attendance, CarbonInterface $deadline): void
    {
        $attendance->update([
            'waktu_out' => $deadline,
            'is_auto_checkout' => true,
            // Tidak dihitung pulang cepat: karyawan menutup sesuai jam yang
            // memang sudah disetujui, bukan pulang lebih awal dari kewajiban.
            'early_leave_minutes' => 0,
            'work_minutes' => $attendance->waktu_in->diffInMinutes($deadline),
            'is_flagged' => true,
            'flag_reason' => $this->mergeFlagReason(
                $attendance->flag_reason,
                'Check-out otomatis oleh sistem (tanpa foto).'
            ),
        ]);
    }

    // ------------------------------------------------------------- Internal

    private function guardAgainstDuplicateCheckIn(User $user, CarbonInterface $date): void
    {
        $existing = $user->attendances()->whereDate('tanggal', $date)->first();

        if ($existing && $existing->hasCheckedIn()) {
            throw AttendanceException::alreadyCheckedIn();
        }

        // Baris alpha yang terlanjur dibuat command malam sebelumnya tidak boleh
        // memblokir absen susulan; dibersihkan agar unique constraint lolos.
        if ($existing && $existing->status === AttendanceStatus::Alpha) {
            $existing->delete();
        }
    }

    private function guardLeave(User $user, CarbonInterface $date): void
    {
        if ($this->hasApprovedLeave($user, $date->toDateString())) {
            throw AttendanceException::onApprovedLeave();
        }
    }

    private function hasApprovedLeave(User $user, string $tanggal): bool
    {
        return $user->leaveRequests()
            ->where('status', RequestStatus::Approved)
            ->where('tanggal_mulai', '<=', $tanggal)
            ->where('tanggal_selesai', '>=', $tanggal)
            ->exists();
    }

    private function resolveSchedule(User $user): WorkSchedule
    {
        return WorkSchedule::resolveFor($user->branch_id)
            ?? throw AttendanceException::noWorkSchedule();
    }

    private function guardCalendar(WorkSchedule $schedule, CarbonInterface $date, User $user): void
    {
        // Izin khusus dari HR: user ini boleh masuk di hari libur / hari
        // non-kerja, dan hanya dia yang tercatat sah pada tanggal itu.
        if (HolidayWorkGrant::existsFor($user, $date->toDateString())) {
            return;
        }

        $holiday = Holiday::whereDate('tanggal', $date)->first();

        if ($holiday) {
            throw AttendanceException::onHoliday($holiday->nama);
        }

        if (! $schedule->isWorkingDay($date)) {
            throw AttendanceException::notAWorkingDay();
        }
    }

    /**
     * Menentukan titik geofence + cabang + pengajuan untuk absen masuk.
     *
     * @param  string  $start  'office' | 'visit_location' (untuk visit)
     * @return array{0: ?GeofenceTarget, 1: ?Branch, 2: ?SpecialRequest}
     */
    private function resolveCheckInContext(User $user, AttendanceType $type, CarbonInterface $date, string $start): array
    {
        if ($type === AttendanceType::Wfh) {
            $sr = $this->requireApproval($user, $date, 'WFH');

            return [null, null, $sr];
        }

        if ($type === AttendanceType::Visit) {
            $sr = $this->requireApproval($user, $date, 'visit cabang');

            // Karyawan boleh mulai hari di kantor lalu berangkat visit, atau
            // langsung mulai dari lokasi visit — keduanya divalidasi geofence
            // ke titik yang sesuai.
            if ($start === 'office') {
                $branch = $user->branch ?? throw AttendanceException::noBranchAssigned();

                if (! $branch->is_active) {
                    throw AttendanceException::branchInactive($branch);
                }

                return [GeofenceTarget::fromBranch($branch), $branch, $sr];
            }

            $target = $sr->locationTarget() ?? throw AttendanceException::visitLocationMissing();

            return [$target, null, $sr];
        }

        // Office
        $branch = $user->branch ?? throw AttendanceException::noBranchAssigned();

        if (! $branch->is_active) {
            throw AttendanceException::branchInactive($branch);
        }

        return [GeofenceTarget::fromBranch($branch), $branch, null];
    }

    /**
     * Titik geofence untuk absen pulang: mengikuti keadaan absensi hari itu.
     */
    private function resolveCheckOutTarget(User $user, Attendance $attendance): ?GeofenceTarget
    {
        if ($attendance->type === AttendanceType::Wfh) {
            return null;
        }

        if ($attendance->type === AttendanceType::Visit) {
            // Sudah kembali ke kantor → pulang dari kantor. Belum kembali →
            // pulang dari lokasi visit.
            if ($attendance->hasReturned()) {
                $branch = $user->branch ?? throw AttendanceException::noBranchAssigned();

                return GeofenceTarget::fromBranch($branch);
            }

            return $attendance->specialRequest?->locationTarget()
                ?? throw AttendanceException::visitLocationMissing();
        }

        $branch = $attendance->branch ?? $user->branch ?? throw AttendanceException::noBranchAssigned();

        return GeofenceTarget::fromBranch($branch);
    }

    private function requireApproval(User $user, CarbonInterface $date, string $label): SpecialRequest
    {
        $jenis = $label === 'WFH' ? 'wfh' : 'visit_cabang';

        return SpecialRequest::where('user_id', $user->id)
            ->where('jenis', $jenis)
            ->activeOn($date->toDateString())
            ->first()
            ?? throw AttendanceException::noApprovedRequest($label);
    }

    /**
     * Validasi lokasi di sisi server. Nilai apa pun yang dikirim klien soal
     * "sudah di dalam radius" diabaikan — hanya koordinat yang dipakai.
     *
     * @param  array{lat: float, lng: float, accuracy: ?float}  $payload
     * @return array{0: ?int, 1: ?string} [jarak meter, alasan flag]
     */
    private function verifyLocation(AttendanceType $type, ?GeofenceTarget $target, array $payload, ?User $user = null): array
    {
        $accuracy = isset($payload['accuracy']) ? (float) $payload['accuracy'] : null;

        if ($accuracy !== null && $accuracy < GeofenceService::IMPLAUSIBLE_ACCURACY_METER) {
            throw AttendanceException::outsideGeofence(
                sprintf('Absensi ditolak: Terdeteksi penggunaan lokasi palsu / Mock Location (akurasi %.1f m tidak wajar).', $accuracy)
            );
        }

        if (! $type->requiresGeofence() || ! $target) {
            return [null, $this->geofence->accuracyAnomaly($accuracy)];
        }

        $result = $this->geofence->checkTarget($target, (float) $payload['lat'], (float) $payload['lng'], $accuracy);

        if (! $result->allowed) {
            // Alert ke atasan hanya untuk titik cabang (kantor/home); untuk pin
            // lokasi visit tidak, karena tidak ada objek cabang untuk dilampirkan.
            if ($user && $target->branch) {
                $this->alertGeofenceFailure($user, $target->branch, $result->distanceRounded());
            }

            throw AttendanceException::outsideGeofence($result->message());
        }

        return [$result->distanceRounded(), $result->flagReason];
    }

    /**
     * Memberi tahu atasan dan HR — bukan karyawannya, yang sudah melihat
     * penolakannya di layar.
     *
     * Dibatasi satu kali per karyawan per hari: seseorang yang mencoba absen
     * sepuluh kali dari luar radius tidak boleh membanjiri kotak masuk
     * atasannya dengan sepuluh email yang sama.
     */
    private function alertGeofenceFailure(User $user, Branch $branch, int $distance): void
    {
        $key = "geofence-alert:{$user->id}:".today()->toDateString();
        $ttl = now()->addMinutes(config('absensi.notifications.geofence_alert_throttle_minutes'));

        if (! Cache::add($key, true, $ttl)) {
            return;
        }

        Notification::send(
            ApprovalRecipients::forRequester($user, 'approve-leave'),
            new GeofenceFailedAlert($user, $branch, $distance)
        );
    }

    /**
     * Kirim ringkasan event absen ke grup monitoring Telegram (async, via queue).
     * Dorman bila fitur belum dikonfigurasi — tidak ada job yang di-dispatch.
     * Tidak pernah melempar: pembangunan pesan dibungkus, kegagalan Telegram
     * ditelan di dalam job/service, jadi alur absen tak terpengaruh.
     */
    private function notifyTelegram(Attendance $attendance, string $event): void
    {
        if (blank(config('telegram.bot_token')) || blank(config('telegram.chat_id'))) {
            return;
        }

        try {
            SendTelegramMessage::dispatch(TelegramAttendanceMessage::build($attendance, $event));
        } catch (\Throwable $e) {
            \Illuminate\Support\Facades\Log::warning('Gagal menjadwalkan notifikasi Telegram: '.$e->getMessage());
        }
    }

    private function mergeFlagReason(?string $existing, ?string $new): ?string
    {
        $parts = array_filter([$existing, $new]);

        return $parts === [] ? null : implode(' | ', $parts);
    }
}
