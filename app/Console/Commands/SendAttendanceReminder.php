<?php

namespace App\Console\Commands;

use App\Enums\RequestStatus;
use App\Models\Holiday;
use App\Models\User;
use App\Models\WorkSchedule;
use App\Notifications\AttendanceReminder;
use Illuminate\Console\Command;

class SendAttendanceReminder extends Command
{
    protected $signature = 'absensi:reminder {kind : in atau out}';

    protected $description = 'Mengingatkan karyawan yang belum absen masuk atau pulang';

    public function handle(): int
    {
        $kind = $this->argument('kind');

        if (! in_array($kind, ['in', 'out'], true)) {
            $this->error('Argumen kind harus "in" atau "out".');

            return self::FAILURE;
        }

        $today = today();

        if (Holiday::isHoliday($today)) {
            $this->info('Hari ini libur, pengingat dilewati.');

            return self::SUCCESS;
        }

        $terkirim = 0;

        User::active()->with('branch')->chunkById(100, function ($users) use ($kind, $today, &$terkirim) {
            foreach ($users as $user) {
                $schedule = WorkSchedule::resolveFor($user->branch_id);

                if (! $schedule || ! $schedule->isWorkingDay($today)) {
                    continue;
                }

                // Yang sedang cuti/izin tidak perlu diingatkan absen.
                $sedangCuti = $user->leaveRequests()
                    ->where('status', RequestStatus::Approved)
                    ->where('tanggal_mulai', '<=', $today->toDateString())
                    ->where('tanggal_selesai', '>=', $today->toDateString())
                    ->exists();

                if ($sedangCuti) {
                    continue;
                }

                $attendance = $user->attendances()->whereDate('tanggal', $today)->first();

                $perlu = $kind === 'in'
                    ? ! $attendance?->hasCheckedIn()
                    : ($attendance?->hasCheckedIn() && ! $attendance->hasCheckedOut());

                if (! $perlu) {
                    continue;
                }

                $user->notify(new AttendanceReminder(
                    $kind,
                    substr($kind === 'in' ? $schedule->jam_masuk : $schedule->jam_pulang, 0, 5)
                ));

                $terkirim++;
            }
        });

        $this->info("Pengingat absen {$kind} dikirim ke {$terkirim} karyawan.");

        return self::SUCCESS;
    }
}
