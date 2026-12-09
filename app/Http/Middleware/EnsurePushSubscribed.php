<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Mengarahkan user ke halaman aktivasi notifikasi sampai ada minimal satu
 * langganan push tersimpan.
 *
 * Persetujuan cuti dan pengajuan visit sering mendesak; sistem ini bertumpu
 * pada notifikasi yang benar-benar sampai, jadi aktivasinya dijadikan bagian
 * dari onboarding, bukan pilihan yang mudah dilewati.
 */
class EnsurePushSubscribed
{
    public function handle(Request $request, Closure $next): Response
    {
        if (! config('absensi.push.required')) {
            return $next($request);
        }

        $user = $request->user();

        if (! $user) {
            return $next($request);
        }

        // Permintaan non-HTML (fetch dari push.js, unduhan foto) tidak boleh
        // dialihkan — pengalihannya akan tampil sebagai respons yang rusak.
        if ($request->expectsJson() || ! $request->isMethod('GET')) {
            return $next($request);
        }

        if ($user->pushSubscriptions()->exists()) {
            return $next($request);
        }

        return redirect()->route('push.activate');
    }
}
