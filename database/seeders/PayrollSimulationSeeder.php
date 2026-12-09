<?php

namespace Database\Seeders;

use App\Enums\AttendanceStatus;
use App\Enums\AttendanceType;
use App\Models\Attendance;
use App\Models\Holiday;
use App\Models\Payroll;
use App\Models\User;
use App\Models\WorkSchedule;
use App\Services\PayrollService;
use Carbon\CarbonPeriod;
use Illuminate\Database\Seeder;

/**
 * DEMO M19 — skenario tunggal untuk pengujian pra-deploy.
 *
 * MENGHAPUS SELURUH riwayat absensi, lalu menyisakan HANYA Agus dengan absensi
 * periode Agustus 2026 (26 Jul–25 Agu) yang mencampur hadir tepat waktu, telat
 * berjam-jam, dan pulang cepat — konsisten dengan potongan per-jam & estimasi.
 * Draft payroll Agus ikut digenerate agar tampil di halaman Penggajian.
 *
 * Idempoten. Jalankan: php artisan db:seed --class=PayrollSimulationSeeder
 */
class PayrollSimulationSeeder extends Seeder
{
    public function run(): void
    {
        $svc = app(PayrollService::class);

        // 1) Bersihkan SEMUA riwayat absensi.
        Attendance::query()->delete();

        // 2) Hanya Agus yang jadi subjek demo; estimasi karyawan lain dimatikan.
        User::query()->update(['estimasi_gaji_visible' => false]);

        $agus = User::where('email', 'agus@absensi.test')->first();

        if (! $agus) {
            $this->command?->warn('Karyawan demo agus@absensi.test tidak ditemukan — lewati.');

            return;
        }

        $agus->update(['gaji_pokok' => 3_000_000, 'estimasi_gaji_visible' => true]);
        WorkSchedule::whereNull('branch_id')->update(['toleransi_pulang_menit' => 15]);

        $schedule = WorkSchedule::resolveFor($agus->branch_id);

        [$mulai, $selesai] = $svc->period(2026, 8);
        $liburDates = Holiday::datesBetween($mulai, $selesai);

        // Skenario per TANGGAL (di Agustus agar terlihat di Riwayat bulan
        // berjalan sekaligus terhitung di periode payroll). Nilai = MENIT
        // pergeseran jam masuk/pulang dari 08:00/17:00 (jam nyata di kartu).
        $skenario = [
            '2026-08-03' => ['in' => 40],   // masuk 08:40
            '2026-08-05' => ['out' => 50],  // pulang 16:10
            '2026-08-10' => ['in' => 95],   // masuk 09:35
        ];

        $i = 0;
        foreach (CarbonPeriod::create($mulai, $selesai) as $day) {
            if ($day->isSunday() || in_array($day->toDateString(), $liburDates, true)) {
                continue;
            }

            $s = $skenario[$day->toDateString()] ?? [];
            $waktuIn = $day->copy()->setTime(8, 0)->addMinutes($s['in'] ?? 0);
            $waktuOut = $day->copy()->setTime(17, 0)->subMinutes($s['out'] ?? 0);

            // Hitung telat & pulang cepat PERSIS seperti AttendanceService:
            // dari batas toleransi, bukan dari jam masuk/pulang mentah.
            $deadlineIn = $schedule->checkInDeadline($day);
            $lateMin = $waktuIn->greaterThan($deadlineIn) ? $deadlineIn->diffInMinutes($waktuIn) : 0;

            $batasPulang = $schedule->earlyLeaveThreshold($day);
            $earlyMin = $waktuOut->lessThan($batasPulang) ? $waktuOut->diffInMinutes($batasPulang) : 0;

            Attendance::create([
                'user_id' => $agus->id,
                'branch_id' => $agus->branch_id,
                'tanggal' => $day->toDateString(),
                'type' => AttendanceType::Office,
                'status' => $lateMin > 0 ? AttendanceStatus::Telat : ($earlyMin > 0 ? AttendanceStatus::PulangCepat : AttendanceStatus::Hadir),
                'waktu_in' => $waktuIn,
                'waktu_out' => $waktuOut,
                'late_minutes' => $lateMin,
                'early_leave_minutes' => $earlyMin,
                'work_minutes' => $waktuIn->diffInMinutes($waktuOut),
            ]);

            $i++;
        }

        // 3) Regenerate draft payroll Agus (halaman Penggajian) bila belum terkunci.
        $existing = Payroll::where('user_id', $agus->id)->forPeriod(2026, 8)->first();
        if ($existing && $existing->isLocked()) {
            $svc->revertToDraft($existing);
        }
        $svc->generateFor($agus, 2026, 8);

        $this->command?->info("Riwayat absensi direset. Demo tunggal: {$agus->name} ({$i} hari kerja) + draft payroll Agustus 2026.");
    }
}
