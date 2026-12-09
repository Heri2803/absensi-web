<?php

namespace App\Support;

use App\Models\Attendance;

/**
 * Merangkai teks notifikasi absensi untuk grup Telegram (parse_mode HTML).
 * Semua nilai dinamis di-escape. Empat event: masuk, pulang, kembali, auto.
 */
class TelegramAttendanceMessage
{
    public const MASUK = 'masuk';

    public const PULANG = 'pulang';

    public const KEMBALI = 'kembali';

    public const AUTO = 'auto';

    public static function build(Attendance $att, string $event): string
    {
        $att->loadMissing('user', 'branch');

        $nama = e($att->user?->name ?? '—');
        $tipe = e($att->type->label());
        $cabang = $att->branch?->nama_cabang;
        $lokasi = '🏢 '.$tipe.($cabang ? ' — '.e($cabang) : '');
        $tanggal = '🗓 '.e($att->tanggal->translatedFormat('d M Y'));

        [$judul, $waktu, $catatan] = match ($event) {
            self::MASUK => [
                '🟢 <b>Absen Masuk</b>',
                '🕐 Masuk '.self::jam($att->waktu_in),
                $att->late_minutes > 0 ? "⚠️ Telat {$att->late_minutes} menit" : null,
            ],
            self::PULANG => [
                '🔴 <b>Absen Pulang</b>',
                '🕐 Pulang '.self::jam($att->waktu_out).self::durasi($att),
                $att->early_leave_minutes > 0 ? "⚠️ Pulang cepat {$att->early_leave_minutes} menit" : null,
            ],
            self::KEMBALI => [
                '🔵 <b>Absen Kembali ke Kantor</b>',
                '🕐 Kembali '.self::jam($att->waktu_kembali),
                null,
            ],
            self::AUTO => [
                '⏹️ <b>Absensi Ditutup Otomatis</b>',
                '🕐 Ditutup '.self::jam($att->waktu_out).' (oleh sistem)',
                null,
            ],
            default => ['📌 <b>Absensi</b>', '', null],
        };

        $baris = array_filter([
            $judul,
            '👤 '.$nama,
            $lokasi,
            $waktu,
            $catatan,
            $tanggal,
        ]);

        return implode("\n", $baris);
    }

    private static function jam($waktu): string
    {
        return $waktu ? e($waktu->format('H:i')) : '—';
    }

    /**
     * " (kerja 8j 30m)" bila durasi kerja tersedia.
     */
    private static function durasi(Attendance $att): string
    {
        $menit = (int) ($att->work_minutes ?? 0);

        if ($menit <= 0) {
            return '';
        }

        return ' (kerja '.intdiv($menit, 60).'j '.($menit % 60).'m)';
    }
}
