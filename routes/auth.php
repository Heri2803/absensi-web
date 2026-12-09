<?php

use App\Http\Controllers\Auth\VerifyEmailController;
use Illuminate\Support\Facades\Route;
use Livewire\Volt\Volt;

Route::middleware('guest')->group(function () {
    // Pendaftaran publik sengaja dinonaktifkan: ini sistem internal, akun
    // dibuat oleh HR lewat manajemen karyawan (M8), bukan daftar sendiri.
    // Route register tidak didaftarkan agar /register mengembalikan 404 dan
    // tautan "Register" di UI hilang dengan sendirinya (Route::has cek false).

    Volt::route('login', 'pages.auth.login')
        ->name('login');

    Route::post('login', function (\Illuminate\Http\Request $request) {
        $credentials = $request->validate([
            'email' => ['required', 'string', 'email'],
            'password' => ['required', 'string'],
        ]);

        if (\Illuminate\Support\Facades\Auth::attempt($credentials, $request->boolean('remember'))) {
            $request->session()->regenerate();

            return redirect()->intended(\App\Providers\RouteServiceProvider::HOME);
        }

        return back()->withErrors([
            'form.email' => trans('auth.failed'),
        ])->onlyInput('email');
    });

    Volt::route('forgot-password', 'pages.auth.forgot-password')
        ->name('password.request');

    Volt::route('reset-password/{token}', 'pages.auth.reset-password')
        ->name('password.reset');
});

Route::middleware('auth')->group(function () {
    Volt::route('verify-email', 'pages.auth.verify-email')
        ->name('verification.notice');

    Route::get('verify-email/{id}/{hash}', VerifyEmailController::class)
        ->middleware(['signed', 'throttle:6,1'])
        ->name('verification.verify');

    Volt::route('confirm-password', 'pages.auth.confirm-password')
        ->name('password.confirm');
});
