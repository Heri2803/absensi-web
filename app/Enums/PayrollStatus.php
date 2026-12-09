<?php

namespace App\Enums;

enum PayrollStatus: string
{
    /** Baru digenerate, masih bisa dihitung ulang & diedit HR. */
    case Draft = 'draft';

    /** Sudah disetujui & dikunci — angka tidak boleh berubah lagi. */
    case Final = 'final';

    /** Sudah dibayarkan/ditransfer. */
    case Paid = 'paid';

    public function label(): string
    {
        return match ($this) {
            self::Draft => 'Draft',
            self::Final => 'Final',
            self::Paid => 'Dibayar',
        };
    }

    public function badgeClasses(): string
    {
        return match ($this) {
            self::Draft => 'bg-gray-100 text-gray-700',
            self::Final => 'bg-blue-100 text-blue-800',
            self::Paid => 'bg-green-100 text-green-800',
        };
    }

    /** Terkunci: hanya draft yang boleh diregenerate/diedit. */
    public function isLocked(): bool
    {
        return $this !== self::Draft;
    }
}
