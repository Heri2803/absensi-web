<?php

return [
    /*
    |--------------------------------------------------------------------------
    | Sinkron Hari Libur dari API (api.co.id)
    |--------------------------------------------------------------------------
    |
    | Sumber libur nasional & cuti bersama Indonesia. Dipakai command
    | `absensi:sync-holidays` dan tombol "Sinkron dari API" di HolidayManager
    | untuk mengisi tabel `holidays` otomatis, menggantikan input manual per SKB.
    |
    | Auth lewat header `x-api-co-id`. Dapatkan key di dashboard akun api.co.id.
    | Tanpa key, sinkron dilewati/gagal jelas — input manual tetap berjalan.
    |
    | Pemetaan `type` dari API ke kolom kita:
    |   - "Joint Holiday"                          -> is_cuti_bersama = true
    |   - "Public Holiday" / "National Holiday"    -> is_cuti_bersama = false
    |   - "Observance" (peringatan, bukan libur)   -> DILEWATI
    |
    */

    'api' => [
        'base_url' => env('HOLIDAY_API_URL', 'https://use.api.co.id'),
        'key' => env('HOLIDAY_API_KEY'),
        'timeout' => (int) env('HOLIDAY_API_TIMEOUT', 10),
    ],
];
