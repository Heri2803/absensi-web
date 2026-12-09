<?php

namespace App\Providers;

use Illuminate\Support\Facades\Notification;
use Illuminate\Support\ServiceProvider;
use NotificationChannels\WebPush\WebPushChannel;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        /*
         * Paket laravel-notification-channels/webpush hanya mengikat dependensi
         * WebPushChannel, tapi tidak pernah mendaftarkan nama driver-nya. Tanpa
         * baris ini, notifikasi yang mengembalikan 'webpush' dari via() gagal
         * dengan "Driver [webpush] not supported" — dan itu baru terjadi setelah
         * ada perangkat yang benar-benar berlangganan.
         *
         * Didaftarkan sebagai string, bukan memakai WebPushChannel::class
         * langsung di via(), supaya daftar channel di config/absensi.php tetap
         * terbaca sebagai nama yang seragam dengan 'database' dan 'mail'.
         */
        Notification::extend('webpush', fn ($app) => $app->make(WebPushChannel::class));

        if ($this->app->environment('production') || request()->header('X-Forwarded-Proto') === 'https') {
            \Illuminate\Support\Facades\URL::forceScheme('https');
        }
    }
}
