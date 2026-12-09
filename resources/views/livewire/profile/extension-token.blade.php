<section class="space-y-6">
    <header>
        <h2 class="text-lg font-medium text-gray-900">Token Chrome Extension</h2>
        <p class="mt-1 text-sm text-gray-600">
            Buat token untuk menghubungkan Chrome Extension pelacak aktivitas. Satu token per
            perangkat agar mudah dicabut kalau perlu.
        </p>
    </header>

    @if (session('token-status'))
        <div class="rounded-md bg-green-50 border border-green-200 px-4 py-3 text-sm text-green-800">
            {{ session('token-status') }}
        </div>
    @endif

    {{-- Token mentah tampil sekali saja setelah dibuat. --}}
    @if ($plainTextToken)
        <div class="rounded-md bg-amber-50 border border-amber-200 p-4">
            <div class="text-sm font-medium text-amber-900">
                Salin token ini sekarang — tidak akan ditampilkan lagi.
            </div>
            <div class="mt-2 flex items-center gap-2"
                x-data="{ copied: false, token: @js($plainTextToken) }">
                <code class="flex-1 block bg-white border border-amber-300 rounded px-3 py-2 text-xs break-all">{{ $plainTextToken }}</code>
                <button type="button"
                    x-on:click="navigator.clipboard.writeText(token); copied = true; setTimeout(() => copied = false, 2000)"
                    class="px-3 py-2 bg-amber-600 text-white text-sm rounded-md hover:bg-amber-700 whitespace-nowrap">
                    <span x-show="!copied">Salin</span>
                    <span x-show="copied" x-cloak>Tersalin!</span>
                </button>
            </div>
            <button type="button" wire:click="dismissPlainText"
                class="mt-3 text-xs text-amber-700 hover:underline">Saya sudah menyalinnya</button>
        </div>
    @endif

    <form wire:submit="generate" class="flex items-end gap-3">
        <div class="flex-1">
            <x-input-label for="tokenName" value="Nama Token" />
            <x-text-input id="tokenName" wire:model="tokenName" class="block mt-1 w-full"
                placeholder="mis. Laptop Kantor" />
            <x-input-error :messages="$errors->get('tokenName')" class="mt-2" />
        </div>
        <x-primary-button>Buat Token</x-primary-button>
    </form>

    @if ($this->tokens->isNotEmpty())
        <div class="border-t border-gray-100 pt-4">
            <div class="text-sm font-medium text-gray-700 mb-2">Token Aktif</div>
            <ul class="divide-y divide-gray-100">
                @foreach ($this->tokens as $token)
                    <li wire:key="token-{{ $token->id }}" class="flex items-center justify-between py-3">
                        <div>
                            <div class="text-sm text-gray-900">{{ $token->name }}</div>
                            <div class="text-xs text-gray-400">
                                Dibuat {{ $token->created_at->translatedFormat('d M Y') }}
                                @if ($token->last_used_at)
                                    &middot; terakhir dipakai {{ $token->last_used_at->diffForHumans() }}
                                @else
                                    &middot; belum pernah dipakai
                                @endif
                            </div>
                        </div>
                        <button wire:click="revoke({{ $token->id }})"
                            wire:confirm="Cabut token {{ $token->name }}? Extension yang memakainya akan berhenti mengirim data."
                            class="text-sm text-red-600 hover:underline">Cabut</button>
                    </li>
                @endforeach
            </ul>
        </div>
    @endif
</section>
