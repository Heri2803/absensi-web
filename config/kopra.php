<?php

return [
    /*
    |--------------------------------------------------------------------------
    | Export Gaji ke Template Bank Mandiri KOPRA
    |--------------------------------------------------------------------------
    */

    // Rekening sumber (Debit Account) perusahaan di Bank Mandiri. Wajib diisi
    // agar file KOPRA valid.
    'debit_account' => env('KOPRA_DEBIT_ACCOUNT', ''),

    // Kode SWIFT Bank Mandiri — dipakai mendeteksi tujuan In-House (sesama
    // Mandiri). Bank lain otomatis memakai metode BI FAST + kode banknya.
    'mandiri_swift' => 'BMRIIDJA',

    // Kata kunci Transaction Reference: dd/mm/<PREFIX>/yyyy, mis. 31/07/GAJI/2026.
    'ref_prefix' => env('KOPRA_REF_PREFIX', 'GAJI'),
];
