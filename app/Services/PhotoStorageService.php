<?php

namespace App\Services;

use App\Exceptions\PhotoStorageException;
use App\Models\User;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class PhotoStorageService
{
    /**
     * Disk privat — foto wajah karyawan adalah data pribadi dan tidak boleh
     * bisa diakses lewat URL publik. Penyajiannya lewat AttendancePhotoController
     * yang memeriksa Policy.
     */
    public const DISK = 'local';

    public const MAX_BYTES = 3 * 1024 * 1024;

    /**
     * @var array<string, string> mime => ekstensi
     */
    public const ALLOWED = [
        'image/jpeg' => 'jpg',
        'image/png' => 'png',
        'image/webp' => 'webp',
    ];

    /**
     * Simpan selfie yang dikirim sebagai data URI dari kamera browser.
     *
     * @param  string  $kind  'in' atau 'out', dipakai sebagai bagian nama file
     * @return string path relatif terhadap disk
     */
    public function storeSelfie(?string $dataUri, User $user, string $kind): string
    {
        $binary = $this->decode($dataUri);
        $mime = $this->detectMime($binary);

        if (strlen($binary) > self::MAX_BYTES) {
            throw PhotoStorageException::tooLarge(self::MAX_BYTES);
        }

        $path = sprintf(
            'attendances/%s/%d/%s-%s.%s',
            now()->format('Y/m'),
            $user->id,
            $kind,
            Str::random(16),
            self::ALLOWED[$mime]
        );

        Storage::disk(self::DISK)->put($path, $binary);

        return $path;
    }

    public function delete(?string $path): void
    {
        if ($path && Storage::disk(self::DISK)->exists($path)) {
            Storage::disk(self::DISK)->delete($path);
        }
    }

    public function exists(string $path): bool
    {
        return Storage::disk(self::DISK)->exists($path);
    }

    public function read(string $path): string
    {
        return Storage::disk(self::DISK)->get($path);
    }

    public function mimeOf(string $path): string
    {
        return $this->detectMime($this->read($path));
    }

    /**
     * Membongkar data URI "data:image/jpeg;base64,...." menjadi biner.
     */
    private function decode(?string $dataUri): string
    {
        if (blank($dataUri)) {
            throw PhotoStorageException::missing();
        }

        if (! preg_match('#^data:image/[\w.+-]+;base64,#i', $dataUri)) {
            throw PhotoStorageException::malformed();
        }

        $encoded = substr($dataUri, strpos($dataUri, ',') + 1);
        $binary = base64_decode($encoded, true);

        if ($binary === false || $binary === '') {
            throw PhotoStorageException::malformed();
        }

        return $binary;
    }

    /**
     * Mime dibaca dari isi file, bukan dari header data URI — header itu
     * dikirim klien dan bisa berbohong.
     */
    private function detectMime(string $binary): string
    {
        $mime = (new \finfo(FILEINFO_MIME_TYPE))->buffer($binary);

        if (! is_string($mime) || ! isset(self::ALLOWED[$mime])) {
            throw PhotoStorageException::unsupportedType((string) $mime);
        }

        return $mime;
    }
}
