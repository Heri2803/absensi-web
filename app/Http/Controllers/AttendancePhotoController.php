<?php

namespace App\Http\Controllers;

use App\Models\Attendance;
use App\Services\PhotoStorageService;
use Illuminate\Http\Response;
use Symfony\Component\HttpFoundation\Response as HttpResponse;

class AttendancePhotoController extends Controller
{
    public function __construct(private readonly PhotoStorageService $photos) {}

    /**
     * Menyajikan foto absensi dari disk privat. Setiap permintaan melewati
     * AttendancePolicy, jadi tidak ada URL yang bisa dibagikan untuk menembus
     * otorisasi.
     *
     * @param  string  $kind  'in' atau 'out'
     */
    public function show(Attendance $attendance, string $kind): HttpResponse
    {
        $this->authorize('view', $attendance);

        abort_unless(in_array($kind, ['in', 'out'], true), 404);

        $path = $kind === 'in' ? $attendance->foto_in_path : $attendance->foto_out_path;

        abort_if(blank($path) || ! $this->photos->exists($path), 404);

        return new Response($this->photos->read($path), 200, [
            'Content-Type' => $this->photos->mimeOf($path),
            // private: boleh di-cache browser pemiliknya, tapi tidak oleh proxy
            // bersama — ini foto wajah, bukan aset publik.
            'Cache-Control' => 'private, max-age=3600',
            'Content-Disposition' => 'inline',
        ]);
    }
}
