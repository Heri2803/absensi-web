<?php

namespace App\Http\Controllers;

use App\Services\GeocodingService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;

/**
 * Endpoint pencarian lokasi (geocoding) untuk peta. Provider dipilih di
 * config/geocoding.php (Nominatim/Mapbox/LocationIQ). Hasil di-cache 1 hari.
 */
class GeocodeController extends Controller
{
    public function search(Request $request, GeocodingService $geocoder): JsonResponse
    {
        $q = trim((string) $request->query('q', ''));

        if (mb_strlen($q) < 3) {
            return response()->json([]);
        }

        // Titik tengah peta (lng,lat) untuk mengutamakan hasil terdekat.
        $proximity = (string) $request->query('proximity', '');
        $proximity = preg_match('/^-?\d+(\.\d+)?,-?\d+(\.\d+)?$/', $proximity) ? $proximity : null;

        $driver = config('geocoding.driver', 'nominatim');

        $results = Cache::remember(
            'geocode:'.$driver.':'.md5(mb_strtolower($q).'|'.$proximity),
            now()->addDay(),
            fn () => $geocoder->search($q, $proximity),
        );

        return response()->json($results);
    }
}
