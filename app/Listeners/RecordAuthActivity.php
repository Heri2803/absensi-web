<?php

namespace App\Listeners;

use App\Models\ActivityLog;
use Illuminate\Auth\Events\Login;
use Illuminate\Auth\Events\Logout;
use Illuminate\Support\Facades\Request;

/**
 * Mencatat login & logout ke jejak audit. Login memakai Auth::id() yang sudah
 * terisi; logout memakai user dari event karena guard bisa sudah dikosongkan.
 */
class RecordAuthActivity
{
    public function handleLogin(Login $event): void
    {
        ActivityLog::record('login', 'Login ke sistem');
    }

    public function handleLogout(Logout $event): void
    {
        if (! $event->user) {
            return;
        }

        ActivityLog::create([
            'user_id' => $event->user->getAuthIdentifier(),
            'event' => 'logout',
            'description' => 'Logout dari sistem',
            'ip_address' => Request::ip(),
        ]);
    }
}
