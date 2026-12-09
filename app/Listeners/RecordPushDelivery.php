<?php

namespace App\Listeners;

use NotificationChannels\WebPush\Events\NotificationSent;

/**
 * Mencatat kapan sebuah langganan terakhir berhasil menerima push.
 *
 * Langganan yang kedaluwarsa sudah dihapus otomatis oleh paket saat push
 * dibalas 404/410. Yang tidak terdeteksi olehnya adalah perangkat yang masih
 * "sah" tapi sebenarnya sudah lama tidak dipakai — kolom ini membuat HR bisa
 * melihatnya di dashboard.
 */
class RecordPushDelivery
{
    public function handle(NotificationSent $event): void
    {
        $event->subscription->forceFill(['last_used_at' => now()])->saveQuietly();
    }
}
