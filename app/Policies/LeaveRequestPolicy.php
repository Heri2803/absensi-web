<?php

namespace App\Policies;

use App\Enums\RequestStatus;
use App\Models\LeaveRequest;
use App\Models\User;

class LeaveRequestPolicy
{
    /**
     * Super Admin sudah lolos lebih dulu lewat Gate::before.
     */
    public function view(User $user, LeaveRequest $request): bool
    {
        if ($user->id === $request->user_id) {
            return true;
        }

        return $this->canSupervise($user, $request);
    }

    /**
     * Menyetujui atau menolak. Pemohon tidak boleh menyetujui pengajuannya
     * sendiri, meskipun dia punya permission approve-leave — ini mencegah
     * seorang Manager meloloskan cutinya sendiri.
     */
    public function approve(User $user, LeaveRequest $request): bool
    {
        if ($user->id === $request->user_id) {
            return false;
        }

        if (! $user->can('approve-leave')) {
            return false;
        }

        if ($request->status->isFinal()) {
            return false;
        }

        return $this->canSupervise($user, $request);
    }

    /**
     * Pembatalan oleh pemohon sendiri, selagi masih menunggu persetujuan.
     */
    public function cancel(User $user, LeaveRequest $request): bool
    {
        return $user->id === $request->user_id
            && $request->status === RequestStatus::Pending;
    }

    /**
     * Menarik kembali pengajuan yang sudah disetujui — hanya pemegang
     * approve-leave yang berwenang atas orang tsb, bukan pemohonnya.
     */
    public function revoke(User $user, LeaveRequest $request): bool
    {
        return $request->status === RequestStatus::Approved
            && $user->can('approve-leave')
            && $user->id !== $request->user_id
            && $this->canSupervise($user, $request);
    }

    /**
     * Berwenang atas pemohon: entah lewat cakupan menyeluruh (HR), atau
     * karena pemohon adalah bawahan langsungnya (Manager).
     */
    private function canSupervise(User $user, LeaveRequest $request): bool
    {
        if ($user->can('view-all-attendance')) {
            return true;
        }

        return $user->can('view-team-attendance')
            && $user->subordinates()->whereKey($request->user_id)->exists();
    }
}
