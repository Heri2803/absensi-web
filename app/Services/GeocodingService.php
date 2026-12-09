<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/**
 * Pencarian lokasi lintas provider (Nominatim / Mapbox / LocationIQ), dipilih
 * lewat config('geocoding.driver'). Semua provider dinormalisasi ke bentuk
 * [{lat, lng, label}]. Provider berbayar/ber-key otomatis fallback ke Nominatim
 * bila key kosong atau panggilannya gagal.
 */
class GeocodingService
{
    /**
     * @param  string|null  $proximity  "lng,lat" untuk mengutamakan hasil dekat titik ini.
     * @return array<int, array{lat: float, lng: float, label: string}>
     */
    public function search(string $query, ?string $proximity = null): array
    {
        $driver = config('geocoding.driver', 'nominatim');

        try {
            $results = match ($driver) {
                'mapbox' => $this->mapbox($query, $proximity),
                'locationiq' => $this->locationiq($query),
                default => $this->nominatim($query),
            };
        } catch (\Throwable $e) {
            Log::warning('Geocoding gagal via '.$driver.': '.$e->getMessage());
            $results = null;
        }

        // Fallback ke Nominatim bila provider utama gagal (null), bukan sekadar
        // kosong. Kosong = memang tidak ada hasil.
        if ($results === null) {
            $results = $driver === 'nominatim' ? [] : $this->safeNominatim($query);
        }

        return $results;
    }

    private function country(): string
    {
        return (string) config('geocoding.country', 'id');
    }

    private function limit(): int
    {
        return (int) config('geocoding.limit', 6);
    }

    /**
     * Mapbox Search Box API (forward) — lebih baik untuk POI/nama bisnis daripada
     * Geocoding v5. Proximity mengutamakan hasil dekat titik peta yang dilihat.
     *
     * @return array<int, array{lat: float, lng: float, label: string}>|null
     */
    private function mapbox(string $query, ?string $proximity = null): ?array
    {
        $token = config('geocoding.mapbox.token');

        if (empty($token)) {
            return null; // tak ada key -> fallback
        }

        $params = [
            'q' => $query,
            'access_token' => $token,
            'country' => $this->country(),
            'limit' => $this->limit(),
            'language' => 'id',
        ];

        if ($proximity) {
            $params['proximity'] = $proximity;
        }

        $response = Http::timeout(8)->get('https://api.mapbox.com/search/searchbox/v1/forward', $params);

        if (! $response->successful()) {
            return null;
        }

        return collect($response->json('features', []))
            ->map(function ($f) {
                $name = $f['properties']['name'] ?? '';
                $context = $f['properties']['place_formatted'] ?? ($f['properties']['full_address'] ?? '');

                return [
                    'lat' => (float) ($f['geometry']['coordinates'][1] ?? 0),
                    'lng' => (float) ($f['geometry']['coordinates'][0] ?? 0),
                    'label' => trim($name.($context ? ', '.$context : ''), ', '),
                ];
            })
            ->all();
    }

    /**
     * @return array<int, array{lat: float, lng: float, label: string}>|null
     */
    private function locationiq(string $query): ?array
    {
        $key = config('geocoding.locationiq.key');

        if (empty($key)) {
            return null;
        }

        $host = config('geocoding.locationiq.host', 'us1.locationiq.com');

        $response = Http::timeout(8)->get('https://'.$host.'/v1/search', [
            'key' => $key,
            'q' => $query,
            'format' => 'json',
            'countrycodes' => $this->country(),
            'limit' => $this->limit(),
            'accept-language' => 'id',
        ]);

        if (! $response->successful()) {
            return null;
        }

        return $this->fromNominatimShape($response->json());
    }

    /**
     * @return array<int, array{lat: float, lng: float, label: string}>
     */
    private function nominatim(string $query): array
    {
        $response = Http::withHeaders([
            'User-Agent' => config('app.name', 'UrbanOffice').' Absensi (geocoding)',
            'Accept' => 'application/json',
        ])->timeout(8)->get('https://nominatim.openstreetmap.org/search', [
            'format' => 'json',
            'q' => $query,
            'limit' => $this->limit(),
            'countrycodes' => $this->country(),
            'addressdetails' => 0,
        ]);

        if (! $response->successful()) {
            return [];
        }

        return $this->fromNominatimShape($response->json());
    }

    /**
     * @return array<int, array{lat: float, lng: float, label: string}>
     */
    private function safeNominatim(string $query): array
    {
        try {
            return $this->nominatim($query);
        } catch (\Throwable) {
            return [];
        }
    }

    /**
     * Normalisasi respons berbentuk Nominatim/LocationIQ ([{lat, lon, display_name}]).
     *
     * @param  mixed  $json
     * @return array<int, array{lat: float, lng: float, label: string}>
     */
    private function fromNominatimShape($json): array
    {
        return collect(is_array($json) ? $json : [])
            ->map(fn ($item) => [
                'lat' => (float) ($item['lat'] ?? 0),
                'lng' => (float) ($item['lon'] ?? 0),
                'label' => (string) ($item['display_name'] ?? ''),
            ])
            ->all();
    }
}
