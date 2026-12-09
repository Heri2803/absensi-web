<?php

namespace App\Enums;

enum DurasiMode: string
{
    case Sehari = 'sehari';
    case Sebagian = 'sebagian';

    public function label(): string
    {
        return match ($this) {
            self::Sehari => 'Sehari Penuh',
            self::Sebagian => 'Sebagian Hari',
        };
    }

    /**
     * Mode sebagian butuh jam keluar & jam kembali; mode sehari ditutup di
     * jam operasional.
     */
    public function needsHours(): bool
    {
        return $this === self::Sebagian;
    }
}
