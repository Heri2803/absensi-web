<?php

return [
    /*
    |--------------------------------------------------------------------------
    | Penyedia Geocoding
    |--------------------------------------------------------------------------
    |
    | Provider pencarian lokasi untuk peta. Pilihan:
    |   - "nominatim"  : OpenStreetMap, gratis tanpa key. Bagus untuk jalan/area/
    |                    landmark, lemah untuk nama bisnis. (default & fallback)
    |   - "mapbox"     : Punya POI/bisnis sendiri (mirip Google). Butuh MAPBOX_TOKEN.
    |                    Gratis ~100.000 permintaan/bulan.
    |   - "locationiq" : Berbasis OSM + tambahan. Butuh LOCATIONIQ_KEY. Gratis 5.000/hari.
    |
    | Set lewat .env: GEOCODER=mapbox (atau locationiq / nominatim).
    | Jika provider gagal/tanpa key, otomatis fallback ke Nominatim.
    |
    */

    'driver' => env('GEOCODER', 'nominatim'),

    // Batasi hasil ke negara ini (kode ISO, pisahkan koma bila lebih dari satu).
    'country' => env('GEOCODER_COUNTRY', 'id'),

    'limit' => 6,

    'mapbox' => [
        'token' => env('MAPBOX_TOKEN'),
    ],

    'locationiq' => [
        'key' => env('LOCATIONIQ_KEY'),
        // Endpoint regional: us1 atau eu1.
        'host' => env('LOCATIONIQ_HOST', 'us1.locationiq.com'),
    ],
];
