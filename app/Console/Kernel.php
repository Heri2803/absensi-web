<?php

namespace App\Console;

use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Foundation\Console\Kernel as ConsoleKernel;

class Kernel extends ConsoleKernel
{
    /**
     * Define the application's command schedule.
     */
    protected function schedule(Schedule $schedule): void
    {
        // Dijalankan dini hari untuk menandai alpha pada hari kerja sebelumnya.
        // withoutOverlapping mencegah tumpang tindih kalau eksekusi melambat.
        $schedule->command('absensi:mark-absent')
            ->dailyAt('01:00')
            ->withoutOverlapping()
            ->onOneServer();

        // Saldo cuti tahun baru. Carry over default 0 — ubah argumennya kalau
        // kebijakan perusahaan mengizinkan sisa cuti dibawa ke tahun berikutnya.
        $schedule->command('absensi:reset-leave-balance --carry-over=0')
            ->yearlyOn(1, 1, '02:00')
            ->onOneServer();

        /*
         * Pengingat absen. Jamnya sengaja dipatok, bukan diturunkan dari
         * jadwal tiap cabang — command-nya sendiri sudah menyaring siapa yang
         * benar-benar perlu diingatkan, dan cron tidak bisa bercabang per user.
         */
        $schedule->command('absensi:reminder in')
            ->weekdays()
            ->at('07:30')
            ->onOneServer();

        $schedule->command('absensi:reminder out')
            ->weekdays()
            ->at('17:30')
            ->onOneServer();

        // Pengajuan yang menggantung lebih dari 24 jam.
        $schedule->command('absensi:reminder-approval')
            ->weekdays()
            ->at('09:00')
            ->onOneServer();

        /*
         * Auto check-out WFH/visit. Dijalankan tiap 15 menit sepanjang jam kerja
         * supaya batas "jam kembali" tiap karyawan tertangkap mendekati waktunya,
         * bukan menunggu satu titik jam tertentu. Absensi kantor tidak disentuh.
         */
        $schedule->command('absensi:auto-checkout')
            ->weekdays()
            ->everyFifteenMinutes()
            ->between('7:00', '23:00')
            ->withoutOverlapping()
            ->onOneServer();

        // Awal periode gaji (tgl 26): buat draft semua karyawan + auto-finalkan
        // yang di-flag. HR tinggal meninjau/mengunci sisanya secara manual.
        $schedule->command('payroll:generate-period')
            ->monthlyOn(26, '02:00')
            ->onOneServer();

        // Isi libur nasional & cuti bersama tahun berjalan dari API di awal
        // Januari. Revisi SKB di tengah tahun ditarik manual lewat tombol
        // "Sinkron dari API" di halaman Hari Libur.
        $schedule->command('absensi:sync-holidays')
            ->yearlyOn(1, 2, '03:00')
            ->onOneServer();
    }

    /**
     * Register the commands for the application.
     */
    protected function commands(): void
    {
        $this->load(__DIR__.'/Commands');

        require base_path('routes/console.php');
    }
}
