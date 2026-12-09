<?php

namespace App\Console\Commands;

use App\Models\LeaveBalance;
use App\Models\User;
use App\Services\LeaveBalanceService;
use Illuminate\Console\Command;

class ResetYearlyLeaveBalance extends Command
{
    protected $signature = 'absensi:reset-leave-balance
                            {--year= : Tahun yang dibuat, default tahun berjalan}
                            {--carry-over=0 : Maksimal sisa cuti yang boleh dibawa ke tahun baru}';

    protected $description = 'Membuat saldo cuti tahun baru untuk semua karyawan aktif';

    public function handle(LeaveBalanceService $service): int
    {
        $tahun = (int) ($this->option('year') ?: now()->year);
        $maxCarry = (int) $this->option('carry-over');

        $this->info("Menyiapkan saldo cuti tahun {$tahun} (maksimal carry over: {$maxCarry} hari)…");

        $dibuat = 0;
        $dilewati = 0;

        User::active()->chunkById(100, function ($users) use ($tahun, $maxCarry, $service, &$dibuat, &$dilewati) {
            foreach ($users as $user) {
                // Jangan menimpa saldo yang sudah ada — command ini bisa saja
                // dijalankan ulang setelah sebagian karyawan memakai cutinya.
                if (LeaveBalance::where('user_id', $user->id)->where('tahun', $tahun)->exists()) {
                    $dilewati++;

                    continue;
                }

                $sisaLalu = LeaveBalance::where('user_id', $user->id)
                    ->where('tahun', $tahun - 1)
                    ->value('sisa') ?? 0;

                LeaveBalance::create([
                    'user_id' => $user->id,
                    'tahun' => $tahun,
                    'total_cuti' => LeaveBalanceService::DEFAULT_QUOTA,
                    'carried_over' => min(max(0, $sisaLalu), $maxCarry),
                    'terpakai' => 0,
                ]);

                $dibuat++;
            }
        });

        $this->info("Selesai. Dibuat: {$dibuat}, dilewati (sudah ada): {$dilewati}.");

        return self::SUCCESS;
    }
}
