<?php

namespace App\Console\Commands;

use App\Models\User;
use App\Support\NipGenerator;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Console\Command;

/**
 * Membuat ulang NIP seluruh user ke format URB-<KODE ROLE>-NNN (M16 #5).
 * Urutan per role mengikuti id (urutan pembuatan akun).
 */
class RegenerateNipCommand extends Command
{
    protected $signature = 'absensi:regenerate-nip';

    protected $description = 'Generate ulang NIP semua user ke format URB-<ROLE>-urutan';

    public function handle(): int
    {
        $roles = [
            RolePermissionSeeder::SUPER_ADMIN,
            RolePermissionSeeder::HR,
            RolePermissionSeeder::MANAGER,
            RolePermissionSeeder::KARYAWAN,
        ];

        $total = 0;

        foreach ($roles as $role) {
            $urutan = 0;

            User::role($role)->orderBy('id')->get()->each(function (User $user) use (&$urutan, $role, &$total) {
                $urutan++;
                $user->nip = NipGenerator::prefixFor($role).str_pad((string) $urutan, 3, '0', STR_PAD_LEFT);
                $user->saveQuietly(); // tanpa memicu audit log
                $total++;
            });
        }

        $this->info("NIP diperbarui untuk {$total} user.");

        return self::SUCCESS;
    }
}
