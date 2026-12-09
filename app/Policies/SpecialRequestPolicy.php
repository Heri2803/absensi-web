<?php

namespace App\Policies;

use App\Enums\RequestStatus;
use App\Models\SpecialRequest;
use App\Models\User;

class SpecialRequestPolicy
{
    /**
     * Aturannya sengaja dibuat identik dengan LeaveRequestPolicy — dari sudut
     * pandang karyawan, kedua jenis pengajuan mengikuti rantai wewenang yang sama.
     */
    public function view(User $user, SpecialRequest $request): bool
    {
        return $user->id === $request->user_id || $this->canSupervise($user, $request);
    }

    public function approve(User $user, SpecialRequest $request): bool
    {
        if ($user->id === $request->user_id) {
            return false;
        }

        return $user->can('approve-special')
            && ! $request->status->isFinal()
            && $this->canSupervise($user, $request);
    }

    public function cancel(User $user, SpecialRequest $request): bool
    {
        return $user->id === $request->user_id
            && $request->status === RequestStatus::Pending;
    }

    public function revoke(User $user, SpecialRequest $request): bool
    {
        return $request->status === RequestStatus::Approved
            && $user->can('approve-special')
            && $user->id !== $request->user_id
            && $this->canSupervise($user, $request);
    }

    private function canSupervise(User $user, SpecialRequest $request): bool
    {
        if ($user->can('view-all-attendance')) {
            return true;
        }

        return $user->can('view-team-attendance')
            && $user->subordinates()->whereKey($request->user_id)->exists();
    }
}
