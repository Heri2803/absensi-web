<?php

namespace App\Jobs;

use App\Services\TelegramService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;

/**
 * Mengirim satu pesan ke grup Telegram di luar siklus request. Membawa teks
 * yang sudah jadi (bukan model), sehingga aman diserialkan dan tidak bergantung
 * pada state DB saat dijalankan. TelegramService menelan errornya sendiri, jadi
 * job ini tidak pernah melempar — feed monitoring yang gagal tak mengganggu apa pun.
 */
class SendTelegramMessage implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public function __construct(
        public readonly string $text,
        public readonly ?string $chatId = null,
    ) {}

    public function handle(TelegramService $telegram): void
    {
        $telegram->sendMessage($this->text, $this->chatId);
    }
}
