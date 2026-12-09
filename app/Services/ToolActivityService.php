<?php

namespace App\Services;

use App\Models\JobToolMapping;
use App\Models\ToolActivityLog;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

class ToolActivityService
{
    /**
     * Segmen lebih pendek dari ini diabaikan — membuka tab sekilas bukan
     * "bekerja di tool itu", dan menyimpannya hanya mengotori data.
     */
    public const MIN_SEGMENT_SECONDS = 30;

    /**
     * Batas atas satu segmen. Extension seharusnya sudah memotong saat idle,
     * tapi ini jaring pengaman kalau laporannya rusak (mis. laptop di-sleep
     * dengan tab terbuka lalu dilaporkan sebagai satu sesi berjam-jam).
     */
    public const MAX_SEGMENT_SECONDS = 4 * 3600;

    /**
     * Menyerap satu batch segmen dari extension.
     *
     * @param  array<int, array{domain: string, started_at: string, ended_at: string}>  $segments
     * @return array{stored: int, skipped: int, matched: int}
     */
    public function ingest(User $user, array $segments): array
    {
        $stored = 0;
        $skipped = 0;
        $matched = 0;

        // Mapping domain milik user di-cache sekali per batch, bukan di-query
        // per segmen.
        $mappings = $this->domainMap($user);

        DB::transaction(function () use ($user, $segments, $mappings, &$stored, &$skipped, &$matched) {
            foreach ($segments as $segment) {
                $result = $this->storeSegment($user, $segment, $mappings);

                if ($result === 'skipped') {
                    $skipped++;

                    continue;
                }

                // 'stored' dan 'matched' sama-sama tersimpan; 'matched' berarti
                // domainnya juga ketemu di daftar tool.
                $stored++;

                if ($result === 'matched') {
                    $matched++;
                }
            }
        });

        return ['stored' => $stored, 'skipped' => $skipped, 'matched' => $matched];
    }

    /**
     * @param  array{domain: string, started_at: string, ended_at: string}  $segment
     * @param  array<string, int>  $mappings
     * @return string 'stored' | 'matched' | 'skipped'
     */
    private function storeSegment(User $user, array $segment, array $mappings): string
    {
        $domain = JobToolMapping::normalizeDomain($segment['domain']);

        if ($domain === '') {
            return 'skipped';
        }

        try {
            $start = Carbon::parse($segment['started_at']);
            $end = Carbon::parse($segment['ended_at']);
        } catch (\Throwable) {
            return 'skipped';
        }

        $durasi = $start->diffInSeconds($end, false);

        if ($durasi < self::MIN_SEGMENT_SECONDS) {
            return 'skipped';
        }

        // Segmen kelewat panjang dipangkas, bukan dibuang — sebagian datanya
        // masih berguna.
        $durasi = min($durasi, self::MAX_SEGMENT_SECONDS);

        $mappingId = $mappings[$domain] ?? $this->matchSubdomain($domain, $mappings);

        ToolActivityLog::create([
            'user_id' => $user->id,
            'job_tool_mapping_id' => $mappingId,
            'domain' => $domain,
            'tanggal' => $start->toDateString(),
            'waktu_mulai' => $start,
            'waktu_selesai' => $start->copy()->addSeconds($durasi),
            'durasi_detik' => $durasi,
        ]);

        return $mappingId ? 'matched' : 'stored';
    }

    /**
     * Domain yang dipetakan untuk user ini: milik salah satu role-nya atau
     * global.
     *
     * @return array<string, int> domain => mapping id
     */
    private function domainMap(User $user): array
    {
        return JobToolMapping::active()
            ->forUser($user)
            ->pluck('id', 'url_domain')
            ->all();
    }

    /**
     * Mencocokkan subdomain ke mapping induknya, mis. "app.canva.com" cocok
     * dengan mapping "canva.com". Yang paling spesifik menang.
     *
     * @param  array<string, int>  $mappings
     */
    private function matchSubdomain(string $domain, array $mappings): ?int
    {
        foreach ($mappings as $mapped => $id) {
            if (str_ends_with($domain, '.'.$mapped)) {
                return $id;
            }
        }

        return null;
    }

    /**
     * Rekap durasi per tool untuk satu user pada satu tanggal.
     *
     * @return \Illuminate\Support\Collection<int, object>
     */
    public function dailySummary(User $user, string $tanggal)
    {
        return ToolActivityLog::query()
            ->where('user_id', $user->id)
            ->whereDate('tanggal', $tanggal)
            ->selectRaw('job_tool_mapping_id, domain, sum(durasi_detik) as total_detik, count(*) as sesi')
            ->groupBy('job_tool_mapping_id', 'domain')
            ->orderByDesc('total_detik')
            ->with('toolMapping:id,nama_tool')
            ->get();
    }

    /**
     * Domain yang tercatat tapi belum dipetakan ke tool mana pun — bahan buat
     * HR menambah mapping baru.
     *
     * @return \Illuminate\Support\Collection<int, object>
     */
    public function unmappedDomains(string $tanggalMulai, string $tanggalSelesai)
    {
        return ToolActivityLog::query()
            ->unmapped()
            ->whereBetween('tanggal', [$tanggalMulai, $tanggalSelesai])
            ->selectRaw('domain, sum(durasi_detik) as total_detik, count(distinct user_id) as pengguna')
            ->groupBy('domain')
            ->orderByDesc('total_detik')
            ->get();
    }
}
