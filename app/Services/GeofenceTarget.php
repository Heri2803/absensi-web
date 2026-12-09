<?php

namespace App\Services;

use App\Models\Branch;

/**
 * Titik acuan geofence: bisa berasal dari cabang, atau dari koordinat pin bebas
 * (mis. lokasi visit yang ditentukan karyawan di peta). Menyatukan keduanya
 * supaya GeofenceService tidak perlu tahu sumbernya.
 */
final class GeofenceTarget
{
    public function __construct(
        public readonly float $latitude,
        public readonly float $longitude,
        public readonly int $radiusMeter,
        public readonly string $name,
        public readonly ?Branch $branch = null,
    ) {}

    public static function fromBranch(Branch $branch): self
    {
        return new self(
            (float) $branch->latitude,
            (float) $branch->longitude,
            (int) $branch->radius_meter,
            $branch->nama_cabang,
            $branch,
        );
    }

    public static function coordinates(float $lat, float $lng, int $radius, string $name): self
    {
        return new self($lat, $lng, $radius, $name);
    }
}
