<?php

namespace App\Policies;

use App\Models\User;
use Database\Seeders\RolePermissionSeeder;

class UserPolicy
{
    public function manage(User $actor): bool
    {
        return $actor->can('manage-users');
    }

    /**
     * Mengubah data seorang user. Selain butuh permission, akun ber-role
     * Super Admin hanya boleh disentuh oleh sesama Super Admin — mencegah HR
     * (yang juga punya manage-users) mengedit atau menurunkan akun pemilik
     * sistem. Super Admin sendiri sudah lolos lewat Gate::before, jadi cek ini
     * hanya benar-benar mengeksekusi untuk aktor non-Super Admin.
     */
    public function update(User $actor, User $target): bool
    {
        if (! $actor->can('manage-users')) {
            return false;
        }

        return ! $this->targetIsProtected($actor, $target);
    }

    /**
     * Menonaktifkan/menghapus. Seseorang tidak boleh menonaktifkan dirinya
     * sendiri — mencegah admin tak sengaja mengunci akunnya sendiri. Akun Super
     * Admin juga hanya bisa dinonaktifkan oleh sesama Super Admin.
     */
    public function deactivate(User $actor, User $target): bool
    {
        if (! $actor->can('manage-users') || $actor->id === $target->id) {
            return false;
        }

        return ! $this->targetIsProtected($actor, $target);
    }

    /**
     * Target dilindungi bila ia Super Admin sedangkan aktornya bukan.
     */
    private function targetIsProtected(User $actor, User $target): bool
    {
        return $target->hasRole(RolePermissionSeeder::SUPER_ADMIN)
            && ! $actor->hasRole(RolePermissionSeeder::SUPER_ADMIN);
    }
}
