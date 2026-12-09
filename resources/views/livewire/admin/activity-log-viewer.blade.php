<div>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">Log Aktivitas</h2>
    </x-slot>

    <div class="py-8">
        <div class="max-w-6xl mx-auto sm:px-6 lg:px-8 space-y-4">

            <div class="bg-white shadow sm:rounded-lg p-4">
                <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-3">
                    <div class="lg:col-span-2">
                        <x-input-label for="search" value="Cari deskripsi" />
                        <x-text-input id="search" wire:model.live.debounce.400ms="search"
                            placeholder="mis. Menyetujui, Absen masuk…" class="block mt-1 w-full" />
                    </div>

                    <div>
                        <x-input-label for="userFilter" value="Pelaku" />
                        <select id="userFilter" wire:model.live="userFilter"
                            class="block mt-1 w-full border-gray-300 focus:border-indigo-500 focus:ring-indigo-500 rounded-md shadow-sm text-sm">
                            <option value="">Semua</option>
                            @foreach ($this->actors as $actor)
                                <option value="{{ $actor->id }}">{{ $actor->name }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div>
                        <x-input-label for="eventFilter" value="Jenis" />
                        <select id="eventFilter" wire:model.live="eventFilter"
                            class="block mt-1 w-full border-gray-300 focus:border-indigo-500 focus:ring-indigo-500 rounded-md shadow-sm text-sm">
                            <option value="">Semua</option>
                            @foreach ($this->events as $event)
                                <option value="{{ $event }}">{{ $event }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div class="grid grid-cols-2 gap-2">
                        <div>
                            <x-input-label for="dari" value="Dari" />
                            <x-text-input id="dari" type="date" wire:model.live="dari" class="block mt-1 w-full text-sm" />
                        </div>
                        <div>
                            <x-input-label for="sampai" value="Sampai" />
                            <x-text-input id="sampai" type="date" wire:model.live="sampai" class="block mt-1 w-full text-sm" />
                        </div>
                    </div>
                </div>

                <div class="mt-3">
                    <button type="button" wire:click="resetFilters"
                        class="text-xs text-gray-500 hover:text-gray-700 hover:underline">
                        Reset filter
                    </button>
                </div>
            </div>

            <div class="bg-white shadow sm:rounded-lg overflow-hidden">
                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-gray-200 text-sm">
                        <thead class="bg-gray-50 text-left text-xs uppercase tracking-wider text-gray-500">
                            <tr>
                                <th class="px-4 py-3 whitespace-nowrap">Waktu</th>
                                <th class="px-4 py-3">Pelaku</th>
                                <th class="px-4 py-3">Jenis</th>
                                <th class="px-4 py-3">Aktivitas</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-100">
                            @forelse ($this->logs as $log)
                                <tr wire:key="log-{{ $log->id }}">
                                    <td class="px-4 py-3 text-gray-500 whitespace-nowrap">
                                        {{ $log->created_at?->translatedFormat('d M Y H:i') ?? '—' }}
                                    </td>
                                    <td class="px-4 py-3">
                                        <span class="font-medium text-gray-900">
                                            {{ $log->user?->name ?? 'Sistem' }}
                                        </span>
                                    </td>
                                    <td class="px-4 py-3">
                                        <span class="px-2 py-1 rounded-full text-xs font-medium bg-gray-100 text-gray-700">
                                            {{ $log->event }}
                                        </span>
                                    </td>
                                    <td class="px-4 py-3 text-gray-700">{{ $log->description }}</td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="4" class="px-4 py-8 text-center text-gray-500">
                                        Belum ada aktivitas yang cocok dengan filter.
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

                <div class="p-4">{{ $this->logs->links() }}</div>
            </div>
        </div>
    </div>
</div>
