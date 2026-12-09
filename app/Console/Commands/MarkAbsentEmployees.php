<?php

namespace App\Console\Commands;

use App\Services\AttendanceService;
use Illuminate\Console\Command;

class MarkAbsentEmployees extends Command
{
    protected $signature = 'absensi:mark-absent
                            {--date= : Tanggal yang diproses (Y-m-d), default kemarin}';

    protected $description = 'Menandai karyawan yang tidak absen sama sekali sebagai alpha';

    public function handle(AttendanceService $service): int
    {
        // Default kemarin, bukan hari ini — dijalankan lewat cron dini hari,
        // saat hari kerja sebelumnya sudah benar-benar selesai.
        $date = $this->option('date')
            ? \Carbon\Carbon::parse($this->option('date'))->startOfDay()
            : now()->subDay()->startOfDay();

        $this->info("Memproses tanggal {$date->toDateString()}…");

        $count = $service->markAbsentees($date);

        $this->info($count === 0
            ? 'Tidak ada karyawan yang perlu ditandai alpha.'
            : "{$count} karyawan ditandai alpha.");

        return self::SUCCESS;
    }
}
