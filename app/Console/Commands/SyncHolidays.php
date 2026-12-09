<?php

namespace App\Console\Commands;

use App\Exceptions\HolidaySyncException;
use App\Services\HolidayApiService;
use Illuminate\Console\Command;

/**
 * Tarik libur nasional & cuti bersama dari api.co.id ke tabel `holidays`.
 * Default tahun berjalan. Dijadwalkan awal Januari; bisa juga dipanggil manual
 * (mis. setelah SKB revisi) lewat terminal atau tombol di HolidayManager.
 */
class SyncHolidays extends Command
{
    protected $signature = 'absensi:sync-holidays {year? : Tahun yang disinkron (default: tahun berjalan)}';

    protected $description = 'Sinkron hari libur nasional & cuti bersama dari API ke tabel holidays';

    public function handle(HolidayApiService $service): int
    {
        $year = (int) ($this->argument('year') ?: now()->year);

        try {
            $hasil = $service->syncYear($year);
        } catch (HolidaySyncException $e) {
            $this->error($e->getMessage());

            return self::FAILURE;
        }

        $this->info(sprintf(
            'Sinkron libur %d selesai: %d dibuat, %d diperbarui, %d tetap (dari %d entri API).',
            $hasil['tahun'],
            $hasil['dibuat'],
            $hasil['diperbarui'],
            $hasil['dilewati'],
            $hasil['total'],
        ));

        return self::SUCCESS;
    }
}
