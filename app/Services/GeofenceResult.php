<?php

namespace App\Services;

/**
 * Hasil pemeriksaan geofence. `allowed` adalah keputusan gerbangnya;
 * `flagged` tidak memblokir apa pun, hanya menandai baris absensi supaya
 * ditinjau HR.
 */
final class GeofenceResult
{
    public function __construct(
        public readonly bool $allowed,
        public readonly float $distanceMeter,
        public readonly ?GeofenceTarget $target = null,
        public readonly bool $flagged = false,
        public readonly ?string $flagReason = null,
    ) {}

    public function distanceRounded(): int
    {
        return (int) round($this->distanceMeter);
    }

    /**
     * Pesan siap tampil ke karyawan saat absen ditolak.
     */
    public function message(): string
    {
        if ($this->allowed) {
            return 'Lokasi terverifikasi.';
        }

        if ($this->flagReason && str_contains($this->flagReason, 'mock location')) {
            return 'Absensi ditolak: '.$this->flagReason;
        }

        if (! $this->target) {
            return 'Lokasi tujuan tidak ditemukan.';
        }

        return sprintf(
            'Anda berada %d m dari %s, di luar radius %d m.',
            $this->distanceRounded(),
            $this->target->name,
            $this->target->radiusMeter
        );
    }
}
