<?php

namespace App\Console\Commands;

use App\Services\AttendanceService;
use Illuminate\Console\Command;

class AutoCheckoutAttendance extends Command
{
    protected $signature = 'absensi:auto-checkout';

    protected $description = 'Menutup otomatis absensi WFH/visit yang lewat batas waktunya';

    public function handle(AttendanceService $service): int
    {
        $closed = $service->autoCheckout(now());

        $this->info($closed === 0
            ? 'Tidak ada absensi yang perlu ditutup otomatis.'
            : "{$closed} absensi WFH/visit ditutup otomatis.");

        return self::SUCCESS;
    }
}
