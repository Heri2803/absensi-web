<?php

namespace App\Livewire\Profile;

use Livewire\Attributes\Computed;
use Livewire\Component;

/**
 * Token untuk Chrome Extension. Diberi ability tunggal `extension:log` supaya
 * kalaupun bocor, ia hanya bisa mengirim log aktivitas — bukan mengakses
 * seluruh akun.
 */
class ExtensionToken extends Component
{
    public const ABILITY = 'extension:log';

    public string $tokenName = '';

    /** Token mentah hanya tersedia sekali, tepat setelah dibuat. */
    public ?string $plainTextToken = null;

    public function mount(): void
    {
        $this->authorize('view-own-attendance');
    }

    public function generate(): void
    {
        $this->validate([
            'tokenName' => ['required', 'string', 'max:100'],
        ], [
            'tokenName.required' => 'Beri nama token, misalnya "Laptop Kantor".',
        ]);

        // Sanctum menyimpan hash-nya; nilai mentah tidak bisa dilihat lagi
        // setelah ini, jadi ditampilkan sekali untuk disalin.
        $this->plainTextToken = auth()->user()
            ->createToken($this->tokenName, [self::ABILITY])
            ->plainTextToken;

        $this->tokenName = '';
        unset($this->tokens);
    }

    public function revoke(int $id): void
    {
        auth()->user()->tokens()->whereKey($id)->delete();

        unset($this->tokens);

        session()->flash('token-status', 'Token dicabut.');
    }

    public function dismissPlainText(): void
    {
        $this->plainTextToken = null;
    }

    #[Computed]
    public function tokens()
    {
        return auth()->user()->tokens()->latest()->get();
    }

    public function render()
    {
        return view('livewire.profile.extension-token');
    }
}
