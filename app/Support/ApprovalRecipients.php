<?php

namespace App\Support;

use App\Models\User;
use Illuminate\Support\Collection;

class ApprovalRecipients
{
    /**
     * Siapa yang perlu diberi tahu saat seorang karyawan mengajukan sesuatu.
     *
     * Atasan langsung adalah penerima utama. HR ikut disertakan karena mereka
     * berwenang atas semua karyawan — dan menjadi jaring pengaman kalau
     * karyawan tsb belum punya atasan.
     *
     * @return Collection<int, User>
     */
    public static function forRequester(User $requester, string $permission): Collection
    {
        $recipients = collect();

        if ($requester->supervisor && $requester->supervisor->is_active) {
            $recipients->push($requester->supervisor);
        }

        $recipients = $recipients->merge(
            User::active()
                ->whereKeyNot($requester->id)
                ->get()
                ->filter(fn (User $u) => $u->can($permission) && $u->can('view-all-attendance'))
        );

        // Pemohon tidak pernah diberi tahu soal pengajuannya sendiri, meski
        // dia kebetulan punya wewenang menyetujui.
        return $recipients
            ->reject(fn (User $u) => $u->id === $requester->id)
            ->unique('id')
            ->values();
    }
}
