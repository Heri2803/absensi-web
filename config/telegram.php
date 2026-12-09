<?php

return [
    /*
    |--------------------------------------------------------------------------
    | Notifikasi Absensi ke Telegram
    |--------------------------------------------------------------------------
    |
    | Mengirim ringkasan setiap absen masuk/pulang/kembali + auto-checkout ke
    | satu grup monitoring Telegram. Bot dibuat lewat @BotFather (token), lalu
    | dimasukkan ke grup; chat_id grup diambil dari getUpdates / @getidsbot
    | (angka negatif untuk grup).
    |
    | Fitur DORMAN bila bot_token atau chat_id kosong: tidak ada yang dikirim
    | dan alur absensi berjalan normal. Kegagalan Telegram tidak pernah
    | menggagalkan absen (lihat TelegramService: error ditelan + dicatat log).
    |
    */

    'bot_token' => env('TELEGRAM_BOT_TOKEN'),

    'chat_id' => env('TELEGRAM_CHAT_ID'),

    'api_url' => env('TELEGRAM_API_URL', 'https://api.telegram.org'),

    'timeout' => (int) env('TELEGRAM_TIMEOUT', 10),
];
