<div>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">Manajemen Cabang</h2>
    </x-slot>

    <div class="py-8">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8 space-y-4">

            @if (session('status'))
                <div class="rounded-md bg-green-50 border border-green-200 px-4 py-3 text-sm text-green-800">
                    {{ session('status') }}
                </div>
            @endif

            @if (session('error'))
                <div class="rounded-md bg-red-50 border border-red-200 px-4 py-3 text-sm text-red-800">
                    {{ session('error') }}
                </div>
            @endif

            {{-- ------------------------------------------------------ Form --}}
            @if ($showForm)
                <div class="bg-white shadow sm:rounded-lg p-6">
                    <h3 class="text-lg font-medium text-gray-900 mb-4">
                        {{ $editingId ? 'Edit Cabang' : 'Tambah Cabang' }}
                    </h3>

                    <form wire:submit="save" class="grid grid-cols-1 lg:grid-cols-2 gap-6">
                        <div class="space-y-4">
                            <div>
                                <x-input-label for="nama_cabang" value="Nama Cabang" />
                                <x-text-input id="nama_cabang" wire:model="nama_cabang" class="block mt-1 w-full" />
                                <x-input-error :messages="$errors->get('nama_cabang')" class="mt-2" />
                            </div>

                            <div>
                                <x-input-label for="kode" value="Kode (opsional)" />
                                <x-text-input id="kode" wire:model="kode" class="block mt-1 w-full" placeholder="mis. JKT" />
                                <x-input-error :messages="$errors->get('kode')" class="mt-2" />
                            </div>

                            <div>
                                <x-input-label for="alamat" value="Alamat" />
                                <textarea id="alamat" wire:model="alamat" rows="3"
                                    class="block mt-1 w-full border-gray-300 focus:border-indigo-500 focus:ring-indigo-500 rounded-md shadow-sm"></textarea>
                                <x-input-error :messages="$errors->get('alamat')" class="mt-2" />
                            </div>

                            <div class="grid grid-cols-2 gap-3">
                                <div>
                                    <x-input-label for="latitude" value="Latitude" />
                                    <x-text-input id="latitude" wire:model="latitude" class="block mt-1 w-full" readonly />
                                    <x-input-error :messages="$errors->get('latitude')" class="mt-2" />
                                </div>
                                <div>
                                    <x-input-label for="longitude" value="Longitude" />
                                    <x-text-input id="longitude" wire:model="longitude" class="block mt-1 w-full" readonly />
                                    <x-input-error :messages="$errors->get('longitude')" class="mt-2" />
                                </div>
                            </div>

                            <div>
                                <x-input-label for="radius_meter"
                                    value="Radius Geofence ({{ \App\Models\Branch::RADIUS_MIN }}–{{ \App\Models\Branch::RADIUS_MAX }} m)" />
                                <x-text-input id="radius_meter" type="number" wire:model.live="radius_meter"
                                    min="{{ \App\Models\Branch::RADIUS_MIN }}" max="{{ \App\Models\Branch::RADIUS_MAX }}"
                                    class="block mt-1 w-full" />
                                <x-input-error :messages="$errors->get('radius_meter')" class="mt-2" />
                            </div>

                            <label class="flex items-center">
                                <input type="checkbox" wire:model="is_active"
                                    class="rounded border-gray-300 text-indigo-600 shadow-sm focus:ring-indigo-500">
                                <span class="ms-2 text-sm text-gray-600">Cabang aktif</span>
                            </label>

                            <div class="flex items-center gap-3 pt-2">
                                <x-primary-button>Simpan</x-primary-button>
                                <x-secondary-button type="button" wire:click="cancel">Batal</x-secondary-button>
                            </div>
                        </div>

                        {{-- Peta: wire:ignore wajib, kalau tidak Livewire akan
                             merusak DOM yang dikelola Leaflet setiap re-render. --}}
                        <div wire:ignore
                            x-data="mapPicker({
                                lat: $wire.entangle('latitude'),
                                lng: $wire.entangle('longitude'),
                                radius: $wire.entangle('radius_meter'),
                            })"
                            class="space-y-2">
                            <x-map-search />
                            <div x-ref="map" class="w-full h-80 rounded-md border border-gray-300 z-0"></div>
                            <div class="flex items-center justify-between text-xs text-gray-500">
                                <span>Klik peta atau geser marker untuk menentukan titik.</span>
                                <button type="button" x-on:click="locateMe()"
                                    class="text-indigo-600 hover:underline disabled:opacity-50"
                                    x-bind:disabled="searching">
                                    <span x-show="!searching">Pakai lokasi saya</span>
                                    <span x-show="searching" x-cloak>Mencari…</span>
                                </button>
                            </div>
                        </div>
                    </form>
                </div>
            @endif

            {{-- ------------------------------------------------------ Tabel --}}
            <div class="bg-white shadow sm:rounded-lg">
                <div class="p-4 flex flex-wrap items-center justify-between gap-3 border-b border-gray-100">
                    <x-text-input wire:model.live.debounce.300ms="search" placeholder="Cari cabang…" class="w-64" />

                    @unless ($showForm)
                        <x-primary-button wire:click="create" type="button">Tambah Cabang</x-primary-button>
                    @endunless
                </div>

                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-gray-200 text-sm">
                        <thead class="bg-gray-50 text-left text-xs uppercase tracking-wider text-gray-500">
                            <tr>
                                <th class="px-4 py-3">Cabang</th>
                                <th class="px-4 py-3">Koordinat</th>
                                <th class="px-4 py-3">Radius</th>
                                <th class="px-4 py-3">Karyawan</th>
                                <th class="px-4 py-3">Status</th>
                                <th class="px-4 py-3 text-right">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-100">
                            @forelse ($this->branches as $branch)
                                <tr wire:key="branch-{{ $branch->id }}">
                                    <td class="px-4 py-3">
                                        <div class="font-medium text-gray-900">
                                            {{ $branch->nama_cabang }}
                                            @if ($branch->kode)
                                                <span class="text-gray-400 font-normal">({{ $branch->kode }})</span>
                                            @endif
                                        </div>
                                        <div class="text-gray-500">{{ $branch->alamat }}</div>
                                    </td>
                                    <td class="px-4 py-3 text-gray-600 whitespace-nowrap">
                                        {{ number_format($branch->latitude, 6) }},<br>
                                        {{ number_format($branch->longitude, 6) }}
                                    </td>
                                    <td class="px-4 py-3 text-gray-600">{{ $branch->radius_meter }} m</td>
                                    <td class="px-4 py-3 text-gray-600">{{ $branch->users_count }}</td>
                                    <td class="px-4 py-3">
                                        <button wire:click="toggleActive({{ $branch->id }})"
                                            class="px-2 py-1 rounded-full text-xs font-medium
                                            {{ $branch->is_active ? 'bg-green-100 text-green-800' : 'bg-gray-100 text-gray-600' }}">
                                            {{ $branch->is_active ? 'Aktif' : 'Nonaktif' }}
                                        </button>
                                    </td>
                                    <td class="px-4 py-3 text-right whitespace-nowrap">
                                        <button wire:click="edit({{ $branch->id }})"
                                            class="text-indigo-600 hover:underline">Edit</button>
                                        <button wire:click="delete({{ $branch->id }})"
                                            wire:confirm="Hapus cabang {{ $branch->nama_cabang }}?"
                                            class="ms-3 text-red-600 hover:underline">Hapus</button>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="6" class="px-4 py-8 text-center text-gray-500">
                                        Belum ada cabang.
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

                <div class="p-4">
                    {{ $this->branches->links() }}
                </div>
            </div>
        </div>
    </div>
</div>
