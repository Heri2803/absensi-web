<?php

namespace App\Services;

use App\Exceptions\HolidaySyncException;
use App\Models\Holiday;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;

/**
 * Sinkron hari libur nasional & cuti bersama dari api.co.id ke tabel `holidays`.
 *
 * Alur: fetchYear() menarik + menormalkan data setahun, syncYear() meng-upsert-nya.
 * Upsert per tanggal — data API menang di tanggal yang bentrok, tetapi entri lain
 * (libur lokal/manual yang ditambah HR) TIDAK dihapus. Observance (peringatan,
 * bukan hari libur) dibuang agar tidak keliru masuk perhitungan gaji/absen.
 *
 * Pemakai lain (PayrollService, AttendanceService, LeaveBalanceService) tetap
 * membaca tabel `holidays` seperti biasa — service ini hanya mengisi sumbernya.
 */
class HolidayApiService
{
    /** Jenis dari API yang dianggap cuti bersama. */
    private const TYPE_JOINT = 'Joint Holiday';

    /** Jenis dari API yang BUKAN hari libur (tidak disimpan). */
    private const TYPE_OBSERVANCE = 'Observance';

    /**
     * Ambil seluruh libur satu tahun dari API, sudah dinormalkan ke bentuk
     * tabel kita. Observance dibuang. Baris tanpa tanggal/nama valid dilewati.
     *
     * @return array<int, array{tanggal: string, nama: string, is_cuti_bersama: bool}>
     *
     * @throws HolidaySyncException
     */
    public function fetchYear(int $year): array
    {
        $key = config('holidays.api.key');

        if (empty($key)) {
            throw HolidaySyncException::missingKey();
        }

        $base = rtrim((string) config('holidays.api.base_url'), '/');

        try {
            $response = Http::withHeaders(['x-api-co-id' => $key])
                ->acceptJson()
                ->timeout((int) config('holidays.api.timeout', 10))
                // size=1000 => seluruh libur setahun dalam satu halaman (dokumentasi
                // resmi: "Get all holidays (no pagination)"). Tanpa filter type agar
                // semua jenis ikut; Observance disaring lokal di normalize().
                ->get($base.'/holidays/indonesia/', ['year' => $year, 'size' => 1000]);
        } catch (ConnectionException $e) {
            throw HolidaySyncException::unreachable($e->getMessage());
        }

        if (! $response->successful()) {
            throw HolidaySyncException::requestFailed($response->status());
        }

        $body = $response->json();

        if (! is_array($body) || ($body['is_success'] ?? false) !== true) {
            throw HolidaySyncException::badResponse((string) ($body['message'] ?? 'respons tidak dikenali'));
        }

        return $this->normalize($body['data'] ?? []);
    }

    /**
     * Tarik data tahun tsb dari API lalu upsert ke tabel `holidays`. Tidak
     * menghapus entri apa pun. Kembalikan ringkasan untuk ditampilkan ke HR.
     *
     * @return array{tahun: int, dibuat: int, diperbarui: int, dilewati: int, total: int}
     *
     * @throws HolidaySyncException
     */
    public function syncYear(int $year): array
    {
        $items = $this->fetchYear($year);

        $dibuat = 0;
        $diperbarui = 0;

        DB::transaction(function () use ($items, &$dibuat, &$diperbarui) {
            foreach ($items as $item) {
                $holiday = Holiday::firstOrNew(['tanggal' => $item['tanggal']]);

                $holiday->fill([
                    'nama' => $item['nama'],
                    'is_cuti_bersama' => $item['is_cuti_bersama'],
                ]);

                if (! $holiday->exists) {
                    $holiday->save();
                    $dibuat++;
                } elseif ($holiday->isDirty()) {
                    // API menang: nama/flag diperbarui bila berbeda dari yang tersimpan.
                    $holiday->save();
                    $diperbarui++;
                }
            }
        });

        return [
            'tahun' => $year,
            'dibuat' => $dibuat,
            'diperbarui' => $diperbarui,
            'dilewati' => count($items) - $dibuat - $diperbarui,
            'total' => count($items),
        ];
    }

    /**
     * Saring + petakan payload API ke bentuk tabel. Observance dibuang; baris
     * dengan tanggal/nama kosong diabaikan. Bila API mengembalikan tanggal
     * ganda, entri terakhir yang menang (di-index per tanggal).
     *
     * @param  array<int, mixed>  $data
     * @return array<int, array{tanggal: string, nama: string, is_cuti_bersama: bool}>
     */
    private function normalize(array $data): array
    {
        $byDate = [];

        foreach ($data as $row) {
            if (! is_array($row)) {
                continue;
            }

            $type = (string) ($row['type'] ?? '');
            $tanggal = trim((string) ($row['date'] ?? ''));
            $nama = trim((string) ($row['name'] ?? ''));

            if ($type === self::TYPE_OBSERVANCE || $tanggal === '' || $nama === '') {
                continue;
            }

            $isCutiBersama = $type === self::TYPE_JOINT;

            $byDate[$tanggal] = [
                'tanggal' => $tanggal,
                'nama' => $this->translateName($nama, $isCutiBersama),
                'is_cuti_bersama' => $isCutiBersama,
            ];
        }

        return array_values($byDate);
    }

    /**
     * Terjemahkan nama libur berbahasa Inggris dari API ke Indonesia dan buang
     * label "(Tentative Date)". Pencocokan berbasis kata kunci agar tahan
     * terhadap variasi penulisan antar-tahun. Nama tak dikenal dirapikan apa
     * adanya (label tentatif & "Joint Holiday" dibuang), bukan digagalkan.
     * Untuk cuti bersama, diberi awalan "Cuti Bersama ".
     */
    private function translateName(string $raw, bool $isCutiBersama): string
    {
        $lower = mb_strtolower($raw);

        // Kata kunci -> nama Indonesia. Urutan penting: yang lebih spesifik dulu
        // ("chinese/islamic new year" sebelum "new year"; "ascension of the
        // prophet" [Isra Mikraj] sebelum "ascension day" [Kenaikan Isa Almasih]).
        $map = [
            'chinese new year' => 'Tahun Baru Imlek',
            'islamic new year' => 'Tahun Baru Islam (1 Muharram)',
            'muharram' => 'Tahun Baru Islam (1 Muharram)',
            'ascension of the prophet' => 'Isra Mikraj Nabi Muhammad',
            'isra' => 'Isra Mikraj Nabi Muhammad',
            'ascension day' => 'Kenaikan Isa Almasih',
            'nyepi' => 'Hari Raya Nyepi',
            'day of silence' => 'Hari Raya Nyepi',
            'idul fitri' => 'Idulfitri',
            'eid al-fitr' => 'Idulfitri',
            'idul adha' => 'Iduladha',
            'eid al-adha' => 'Iduladha',
            'good friday' => 'Wafat Isa Almasih',
            'easter' => 'Paskah',
            'labor day' => 'Hari Buruh Internasional',
            'labour day' => 'Hari Buruh Internasional',
            'waisak' => 'Hari Raya Waisak',
            'vesak' => 'Hari Raya Waisak',
            'pancasila' => 'Hari Lahir Pancasila',
            'independence' => 'Hari Kemerdekaan RI',
            'maulid' => 'Maulid Nabi Muhammad',
            'mawlid' => 'Maulid Nabi Muhammad',
            'christmas' => 'Hari Raya Natal',
            'new year' => 'Tahun Baru Masehi',
        ];

        $base = null;
        foreach ($map as $needle => $indo) {
            if (str_contains($lower, $needle)) {
                $base = $indo;
                break;
            }
        }

        if ($base === null) {
            // Tak dikenali: rapikan nama asli — buang label tentatif & "Joint Holiday".
            $base = preg_replace(
                ['/\(tentative date\)/i', '/\(tentative\)/i', '/joint holiday(?: for| after)?/i', '/\s{2,}/'],
                ['', '', '', ' '],
                $raw
            );
            $base = trim($base, " -\t");

            if ($base === '') {
                $base = 'Hari Libur';
            }
        }

        return $isCutiBersama ? 'Cuti Bersama '.$base : $base;
    }
}
