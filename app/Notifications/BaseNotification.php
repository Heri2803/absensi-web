<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;
use NotificationChannels\WebPush\WebPushMessage;

/**
 * Kerangka bersama semua notifikasi aplikasi.
 *
 * Turunannya cukup mendefinisikan judul, isi, dan URL tujuan; pemilihan
 * channel, bentuk email, payload database, dan payload push sudah seragam
 * di sini supaya tidak ada notifikasi yang tampil beda sendiri.
 */
abstract class BaseNotification extends Notification implements ShouldQueue
{
    use Queueable;

    abstract public function title(): string;

    abstract public function body(): string;

    abstract public function url(): string;

    /**
     * Notifikasi mendesak ikut dikirim lewat Web Push.
     */
    protected function isUrgent(): bool
    {
        return false;
    }

    /**
     * Teks tombol pada email.
     */
    protected function actionText(): string
    {
        return 'Buka Aplikasi';
    }

    /**
     * Data tambahan untuk payload database — berguna saat UI perlu
     * mengelompokkan atau menyaring notifikasi.
     *
     * @return array<string, mixed>
     */
    protected function meta(): array
    {
        return [];
    }

    /**
     * @return array<int, string>
     */
    public function via(object $notifiable): array
    {
        $channels = config(
            $this->isUrgent()
                ? 'absensi.notifications.channels.urgent'
                : 'absensi.notifications.channels.default'
        );

        // Push hanya masuk akal kalau perangkatnya sudah terdaftar; tanpa cek
        // ini paket webpush akan melempar exception untuk user tanpa langganan.
        if (in_array('webpush', $channels, true) && ! $notifiable->pushSubscriptions()->exists()) {
            $channels = array_values(array_diff($channels, ['webpush']));
        }

        return $channels;
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(object $notifiable): array
    {
        return [
            'type' => class_basename($this),
            'title' => $this->title(),
            'body' => $this->body(),
            'url' => $this->url(),
        ] + $this->meta();
    }

    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject($this->title())
            ->greeting('Halo '.$notifiable->name.',')
            ->line($this->body())
            ->action($this->actionText(), $this->url())
            ->salutation('Terima kasih.');
    }

    public function toWebPush(object $notifiable, Notification $notification): WebPushMessage
    {
        return (new WebPushMessage)
            ->title($this->title())
            ->body($this->body())
            ->icon('/icons/icon-192.png')
            ->badge('/icons/badge-72.png')
            ->tag(class_basename($this))
            ->data(['url' => $this->url()])
            ->options(['TTL' => 86400]);
    }
}
