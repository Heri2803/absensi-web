<?php

namespace App\Console\Commands;

use App\Services\PayrollService;
use Illuminate\Console\Command;

/**
 * Generate draft payroll seluruh karyawan untuk periode berjalan, lalu otomatis
 * finalkan karyawan yang di-flag auto_finalize_payroll. Dijadwalkan tiap tanggal
 * 26 (saat periode sebelumnya, yang berakhir tanggal 25, sudah lengkap).
 */
class GeneratePayrollPeriod extends Command
{
    protected $signature = 'payroll:generate-period {--tahun=} {--bulan=}';

    protected $description = 'Generate draft payroll periode + auto-finalkan karyawan yang di-flag';

    public function handle(PayrollService $service): int
    {
        $tahun = (int) ($this->option('tahun') ?: now()->year);
        $bulan = (int) ($this->option('bulan') ?: now()->month);

        $hasil = $service->generateAndAutoFinalize($tahun, $bulan);

        $this->info("Payroll periode {$bulan}/{$tahun}: {$hasil['generated']} draft dibuat, {$hasil['finalized']} auto-difinalkan.");

        return self::SUCCESS;
    }
}
