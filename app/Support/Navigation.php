<?php

namespace App\Support;

use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;

class Navigation
{
    /**
     * Menu yang boleh dilihat user yang sedang login.
     *
     * Item biasa dikembalikan apa adanya; grup dikembalikan hanya bila punya
     * minimal satu anak yang lolos filter, dengan daftar anak yang sudah
     * disaring.
     *
     * @return array<int, array<string, mixed>>
     */
    public static function items(): array
    {
        $user = Auth::user();

        if (! $user) {
            return [];
        }

        $result = [];

        foreach (config('navigation.items', []) as $item) {
            if (isset($item['children'])) {
                $children = array_values(array_filter(
                    $item['children'],
                    fn (array $child) => self::accessible($child, $user)
                ));

                if ($children !== []) {
                    $result[] = ['label' => $item['label'], 'children' => $children];
                }

                continue;
            }

            if (self::accessible($item, $user)) {
                $result[] = ['label' => $item['label'], 'route' => $item['route']];
            }
        }

        return $result;
    }

    /**
     * `permission` boleh berupa satu string atau array. Array diperlakukan
     * sebagai "salah satu cukup" (canAny), mis. Riwayat yang boleh dibuka baik
     * oleh karyawan (view-own) maupun peninjau manajerial (view-team/all).
     *
     * @param  array<string, mixed>  $item
     */
    private static function accessible(array $item, mixed $user): bool
    {
        if (! Route::has($item['route'])) {
            return false;
        }

        // Flag per-user opsional (mis. estimasi_gaji_visible): item disembunyikan
        // bila atribut boolean user ini tidak menyala.
        if (isset($item['flag']) && ! $user->{$item['flag']}) {
            return false;
        }

        $permission = $item['permission'] ?? null;

        return empty($permission) || $user->canAny((array) $permission);
    }
}
