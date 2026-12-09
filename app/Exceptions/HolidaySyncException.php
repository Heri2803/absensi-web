<?php

namespace App\Exceptions;

use Exception;

/**
 * Kegagalan sinkron hari libur dari API. Pesannya ditulis untuk ditampilkan
 * ke HR (di UI / output command), bukan sekadar log teknis.
 */
class HolidaySyncException extends Exception
{
    public static function missingKey(): self
    {
        return new self('API key hari libur belum diset. Isi HOLIDAY_API_KEY di .env terlebih dahulu.');
    }

    public static function requestFailed(int $status): self
    {
        return new self("Gagal menghubungi API hari libur (HTTP {$status}). Coba lagi nanti.");
    }

    public static function badResponse(string $message): self
    {
        return new self("API hari libur menolak permintaan: {$message}");
    }

    public static function unreachable(string $detail): self
    {
        return new self("Tidak dapat menghubungi API hari libur: {$detail}");
    }
}
