<?php

namespace App\Support;

use App\Models\User;
use Database\Seeders\RolePermissionSeeder;

/**
 * Membuat NIP berformat URB-<KODE ROLE>-<urutan 3 digit>, urutan dihitung per
 * role mulai 001. Contoh: URB-KRY-001, URB-MGR-002.
 */
class NipGenerator
{
    public const PREFIX = 'URB';

    private const CODES = [
        RolePermissionSeeder::SUPER_ADMIN => 'SA',
        RolePermissionSeeder::HR => 'HR',
        RolePermissionSeeder::MANAGER => 'MGR',
        RolePermissionSeeder::KARYAWAN => 'KRY',
    ];

    public static function codeFor(string $role): string
    {
        return self::CODES[$role] ?? strtoupper(preg_replace('/[^A-Za-z]/', '', $role) ?: 'X');
    }

    public static function prefixFor(string $role): string
    {
        return self::PREFIX.'-'.self::codeFor($role).'-';
    }

    /**
     * NIP berikutnya untuk sebuah role: urutan tertinggi yang ada + 1.
     */
    public function next(string $role): string
    {
        return self::prefixFor($role).str_pad((string) ($this->maxSequence($role) + 1), 3, '0', STR_PAD_LEFT);
    }

    public function maxSequence(string $role): int
    {
        $prefix = self::prefixFor($role);

        return (int) User::where('nip', 'like', $prefix.'%')
            ->pluck('nip')
            ->map(fn ($nip) => (int) substr((string) $nip, strlen($prefix)))
            ->max();
    }
}
