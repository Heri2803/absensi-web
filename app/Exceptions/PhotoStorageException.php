<?php

namespace App\Exceptions;

use Exception;

class PhotoStorageException extends Exception
{
    public static function missing(): self
    {
        return new self('Foto belum diambil.');
    }

    public static function malformed(): self
    {
        return new self('Format data foto tidak dikenali.');
    }

    public static function unsupportedType(string $mime): self
    {
        return new self("Tipe file {$mime} tidak didukung. Gunakan JPEG, PNG, atau WebP.");
    }

    public static function tooLarge(int $maxBytes): self
    {
        return new self('Ukuran foto melebihi batas '.round($maxBytes / 1024 / 1024, 1).' MB.');
    }
}
