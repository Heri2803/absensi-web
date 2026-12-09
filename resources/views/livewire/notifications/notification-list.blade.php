<div>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">
            Notifikasi
            @if ($this->unreadCount > 0)
                <span class="ms-2 px-2 py-1 rounded-full text-xs font-medium bg-indigo-100 text-indigo-800">
                    {{ $this->unreadCount }} belum dibaca
                </span>
            @endif
        </h2>
    </x-slot>

    <div class="py-8">
        <div class="max-w-3xl mx-auto sm:px-6 lg:px-8 space-y-4">

            @if (session('status'))
                <div class="rounded-md bg-green-50 border border-green-200 px-4 py-3 text-sm text-green-800">
                    {{ session('status') }}
                </div>
            @endif

            <div class="bg-white shadow sm:rounded-lg p-4 flex flex-wrap items-center justify-between gap-3">
                <select wire:model.live="filter"
                    class="border-gray-300 focus:border-indigo-500 focus:ring-indigo-500 rounded-md shadow-sm text-sm">
                    <option value="all">Semua</option>
                    <option value="unread">Belum dibaca</option>
                </select>

                <div class="flex gap-2">
                    @if ($this->unreadCount > 0)
                        <x-secondary-button wire:click="markAllAsRead">Tandai semua dibaca</x-secondary-button>
                    @endif
                    <x-secondary-button wire:click="destroyRead"
                        wire:confirm="Hapus semua notifikasi yang sudah dibaca?">Bersihkan</x-secondary-button>
                </div>
            </div>

            <div class="space-y-2">
                @forelse ($this->notifications as $notification)
                    @php $data = $notification->data; @endphp

                    <div wire:key="notif-{{ $notification->id }}"
                        class="bg-white shadow sm:rounded-lg p-4 flex gap-3 {{ $notification->read_at ? '' : 'border-s-4 border-indigo-500' }}">

                        <div class="flex-1 min-w-0">
                            <div class="font-medium text-gray-900">{{ $data['title'] ?? 'Notifikasi' }}</div>
                            <p class="mt-1 text-sm text-gray-600">{{ $data['body'] ?? '' }}</p>
                            <div class="mt-2 text-xs text-gray-400">
                                {{ $notification->created_at->diffForHumans() }}
                            </div>
                        </div>

                        <div class="flex flex-col items-end gap-2 whitespace-nowrap">
                            @if (! empty($data['url']))
                                <a href="{{ $data['url'] }}" wire:click="markAsRead('{{ $notification->id }}')"
                                    class="text-sm text-indigo-600 hover:underline">Buka</a>
                            @endif

                            @unless ($notification->read_at)
                                <button wire:click="markAsRead('{{ $notification->id }}')"
                                    class="text-xs text-gray-500 hover:underline">Tandai dibaca</button>
                            @endunless
                        </div>
                    </div>
                @empty
                    <div class="bg-white shadow sm:rounded-lg p-8 text-center text-gray-500">
                        Tidak ada notifikasi.
                    </div>
                @endforelse
            </div>

            <div>{{ $this->notifications->links() }}</div>
        </div>
    </div>
</div>
