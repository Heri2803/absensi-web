<?php

namespace App\Support;

/**
 * Jarak great-circle antara dua koordinat.
 *
 * Sengaja dibuat fungsi murni tanpa dependensi apa pun supaya gampang diuji
 * dan bisa dipakai di mana saja tanpa container.
 */
final class Haversine
{
    /**
     * Radius rata-rata bumi (IUGG mean radius) dalam meter.
     */
    public const EARTH_RADIUS_METERS = 6_371_008.8;

    /**
     * Jarak dalam meter.
     */
    public static function distance(float $lat1, float $lng1, float $lat2, float $lng2): float
    {
        $latDelta = deg2rad($lat2 - $lat1);
        $lngDelta = deg2rad($lng2 - $lng1);

        $a = sin($latDelta / 2) ** 2
            + cos(deg2rad($lat1)) * cos(deg2rad($lat2)) * sin($lngDelta / 2) ** 2;

        // min(1.0, ...) mencegah NaN dari galat pembulatan saat dua titik nyaris identik.
        return self::EARTH_RADIUS_METERS * 2 * asin(min(1.0, sqrt($a)));
    }
}
