<?php

namespace App\Services;

use App\Models\Branch;
use App\Support\Haversine;

class GeofenceService
{
    /**
     * Di atas nilai ini pembacaan GPS dianggap terlalu kabur untuk dipercaya
     * (biasanya hasil trilaterasi wifi/seluler, bukan satelit). Absen tetap
     * diproses, tapi ditandai untuk ditinjau HR.
     */
    public const SUSPICIOUS_ACCURACY_METER = 100.0;

    /**
     * Akurasi yang terlalu sempurna justru mencurigakan — aplikasi mock
     * location sering melaporkan akurasi konstan sangat kecil.
     */
    public const IMPLAUSIBLE_ACCURACY_METER = 1.0;

    // ---------------------------------------------------- API berbasis target

    public function distanceToTarget(GeofenceTarget $target, float $lat, float $lng): float
    {
        return Haversine::distance($target->latitude, $target->longitude, $lat, $lng);
    }

    public function isWithinTarget(GeofenceTarget $target, float $lat, float $lng): bool
    {
        return $this->distanceToTarget($target, $lat, $lng) <= $target->radiusMeter;
    }

    /**
     * Pemeriksaan lengkap: keputusan izin + penandaan anomali.
     *
     * Gerbangnya sengaja strict — radius tidak dilonggarkan oleh nilai akurasi,
     * karena akurasi dilaporkan oleh perangkat dan bisa dipalsukan. Akurasi
     * hanya dipakai sebagai sinyal audit.
     */
    public function checkTarget(GeofenceTarget $target, float $lat, float $lng, ?float $accuracy = null): GeofenceResult
    {
        $distance = $this->distanceToTarget($target, $lat, $lng);
        $isMock = $accuracy !== null && $accuracy < self::IMPLAUSIBLE_ACCURACY_METER;
        $allowed = ($distance <= $target->radiusMeter) && ! $isMock;

        [$flagged, $reason] = $this->detectAnomaly($target->radiusMeter, $distance, $accuracy);

        return new GeofenceResult(
            allowed: $allowed,
            distanceMeter: $distance,
            target: $target,
            flagged: $flagged,
            flagReason: $reason,
        );
    }

    // -------------------------------------------- API berbasis cabang (lama)

    public function distanceTo(Branch $branch, float $lat, float $lng): float
    {
        return $this->distanceToTarget(GeofenceTarget::fromBranch($branch), $lat, $lng);
    }

    public function isWithinRadius(Branch $branch, float $lat, float $lng): bool
    {
        return $this->isWithinTarget(GeofenceTarget::fromBranch($branch), $lat, $lng);
    }

    public function check(Branch $branch, float $lat, float $lng, ?float $accuracy = null): GeofenceResult
    {
        return $this->checkTarget(GeofenceTarget::fromBranch($branch), $lat, $lng, $accuracy);
    }

    /**
     * Cabang aktif terdekat dari suatu titik.
     */
    public function nearestBranch(float $lat, float $lng): ?Branch
    {
        return Branch::active()
            ->get()
            ->sortBy(fn (Branch $b) => $this->distanceTo($b, $lat, $lng))
            ->first();
    }

    /**
     * Penilaian akurasi tanpa memandang radius. Dipakai juga oleh absen WFH
     * yang tidak punya titik acuan untuk dibandingkan.
     *
     * @return ?string alasan anomali, atau null kalau wajar
     */
    public function accuracyAnomaly(?float $accuracy): ?string
    {
        if ($accuracy === null) {
            return 'Perangkat tidak melaporkan akurasi GPS.';
        }

        if ($accuracy > self::SUSPICIOUS_ACCURACY_METER) {
            return sprintf('Akurasi GPS rendah (%.0f m).', $accuracy);
        }

        if ($accuracy < self::IMPLAUSIBLE_ACCURACY_METER) {
            return sprintf('Akurasi GPS tidak wajar (%.1f m), indikasi mock location.', $accuracy);
        }

        return null;
    }

    /**
     * @return array{0: bool, 1: ?string}
     */
    private function detectAnomaly(int $radiusMeter, float $distance, ?float $accuracy): array
    {
        $reasons = array_filter([$this->accuracyAnomaly($accuracy)]);

        // Kasus batas: lolos radius, tapi hanya karena margin lebih kecil dari
        // ketidakpastian GPS-nya sendiri. Secara statistik belum tentu di dalam.
        if ($accuracy !== null && $distance <= $radiusMeter) {
            $margin = $radiusMeter - $distance;

            if ($margin < $accuracy) {
                $reasons[] = sprintf(
                    'Posisi di batas radius (margin %.0f m < akurasi %.0f m).',
                    $margin,
                    $accuracy
                );
            }
        }

        return [$reasons !== [], $reasons === [] ? null : implode(' ', $reasons)];
    }
}
