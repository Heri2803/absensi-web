<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/**
 * Pengirim pesan ke Bot API Telegram. Dipakai untuk feed monitoring absensi.
 *
 * Sengaja "gagal diam": bila token/chat_id kosong atau panggilan gagal, method
 * mengembalikan false dan mencatat log — TIDAK melempar exception. Ini menjaga
 * agar gangguan Telegram tidak pernah menggagalkan alur absensi, termasuk saat
 * job dijalankan dengan koneksi queue `sync`.
 */
class TelegramService
{
    public function isConfigured(): bool
    {
        return filled(config('telegram.bot_token')) && filled(config('telegram.chat_id'));
    }

    /**
     * Kirim satu pesan (parse_mode HTML). $chatId opsional — default chat_id config.
     */
    public function sendMessage(string $text, ?string $chatId = null): bool
    {
        $token = (string) config('telegram.bot_token');
        $chat = $chatId ?? config('telegram.chat_id');

        if (blank($token) || blank($chat)) {
            return false;
        }

        $base = rtrim((string) config('telegram.api_url', 'https://api.telegram.org'), '/');

        try {
            $response = Http::timeout((int) config('telegram.timeout', 10))
                ->asForm()
                ->post("{$base}/bot{$token}/sendMessage", [
                    'chat_id' => $chat,
                    'text' => $text,
                    'parse_mode' => 'HTML',
                    'disable_web_page_preview' => true,
                ]);
        } catch (\Throwable $e) {
            Log::warning('Telegram sendMessage error: '.$e->getMessage());

            return false;
        }

        if (! $response->successful() || $response->json('ok') !== true) {
            Log::warning('Telegram sendMessage ditolak', [
                'status' => $response->status(),
                'description' => $response->json('description'),
            ]);

            return false;
        }

        return true;
    }
}
