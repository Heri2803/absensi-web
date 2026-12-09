<?php

use App\Http\Controllers\Api\ExtensionController;
use App\Livewire\Profile\ExtensionToken;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| API Routes
|--------------------------------------------------------------------------
*/

/*
 * Endpoint Chrome Extension.
 *
 * Diamankan token Sanctum dengan ability `extension:log` — token yang bocor
 * hanya bisa mengirim log aktivitas, bukan mengakses seluruh akun. Throttle
 * mencegah extension yang rusak (atau disalahgunakan) membanjiri server.
 */
Route::middleware(['auth:sanctum', 'ability:'.ExtensionToken::ABILITY])
    ->prefix('extension')
    ->group(function () {
        Route::get('config', [ExtensionController::class, 'config'])
            ->middleware('throttle:30,1')
            ->name('api.extension.config');

        Route::post('heartbeat', [ExtensionController::class, 'heartbeat'])
            ->middleware('throttle:20,1')
            ->name('api.extension.heartbeat');
    });
