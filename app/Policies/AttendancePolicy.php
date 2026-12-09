<?php

namespace App\Policies;

use App\Models\Attendance;
use App\Models\User;

class AttendancePolicy
{
    /**
     * Siapa yang boleh melihat satu baris absensi — termasuk fotonya.
     *
     * Super Admin sudah lolos lebih dulu lewat Gate::before, jadi tidak perlu
     * ditangani di sini.
     */
    public function view(User $user, Attendance $attendance): bool
    {
        if ($user->id === $attendance->user_id) {
            return true;
        }

        if ($user->can('view-all-attendance')) {
            return true;
        }

        // Atasan hanya boleh melihat bawahan langsungnya sendiri, bukan seluruh
        // karyawan yang kebetulan punya atasan lain.
        return $user->can('view-team-attendance')
            && $attendance->user_id !== null
            && $user->subordinates()->whereKey($attendance->user_id)->exists();
    }
}
