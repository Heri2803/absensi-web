<div>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">Hari Libur</h2>
    </x-slot>

    <div class="py-8">
        <div class="max-w-4xl mx-auto sm:px-6 lg:px-8 space-y-4">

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

            <div class="rounded-md bg-amber-50 border border-amber-200 px-4 py-3 text-sm text-amber-800">
                Klik <strong>Sinkron dari API</strong> untuk menarik libur nasional &amp; cuti bersama
                tahun terpilih secara otomatis (termasuk hari raya kalender lunar). Data API menimpa
                tanggal yang sama; libur yang Anda tambahkan manual tidak terhapus dan tetap bisa
                ditambah kapan saja.
            </div>

            @if ($showForm)
                <div class="bg-white shadow sm:rounded-lg p-6">
                    <h3 class="text-lg font-medium text-gray-900 mb-4">
                        {{ $editingId ? 'Edit Hari Libur' : 'Tambah Hari Libur' }}
                    </h3>

                    <form wire:submit="save" class="space-y-4">
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                            <div>
                                <x-input-label for="tanggal" value="Tanggal" />
                                <x-text-input id="tanggal" type="date" wire:model="tanggal" class="block mt-1 w-full" />
                                <x-input-error :messages="$errors->get('tanggal')" class="mt-2" />
                            </div>
                            <div>
                                <x-input-label for="nama" value="Keterangan" />
                                <x-text-input id="nama" wire:model="nama" class="block mt-1 w-full"
                                    placeholder="mis. Idulfitri 1447 H" />
                                <x-input-error :messages="$errors->get('nama')" class="mt-2" />
                            </div>
                        </div>

                        <label class="flex items-center">
                            <input type="checkbox" wire:model="is_cuti_bersama"
                                class="rounded border-gray-300 text-indigo-600 shadow-sm focus:ring-indigo-500">
                            <span class="ms-2 text-sm text-gray-600">Cuti bersama (memotong saldo cuti tahunan)</span>
                        </label>

                        <div class="flex items-center gap-3 pt-2">
                            <x-primary-button>Simpan</x-primary-button>
                            <x-secondary-button type="button" wire:click="cancel">Batal</x-secondary-button>
                        </div>
                    </form>
                </div>
            @endif

            <div class="bg-white shadow sm:rounded-lg">
                <div class="p-4 flex flex-wrap items-center justify-between gap-3 border-b border-gray-100">
                    <select wire:model.live="tahun"
                        class="border-gray-300 focus:border-indigo-500 focus:ring-indigo-500 rounded-md shadow-sm text-sm">
                        @foreach ($this->availableYears as $year)
                            <option value="{{ $year }}">{{ $year }}</option>
                        @endforeach
                    </select>

                    @unless ($showForm)
                        <div class="flex items-center gap-2">
                            <x-secondary-button wire:click="sync" wire:loading.attr="disabled" wire:target="sync" type="button">
                                <span wire:loading.remove wire:target="sync">Sinkron dari API</span>
                                <span wire:loading wire:target="sync">Menyinkron…</span>
                            </x-secondary-button>
                            <x-primary-button wire:click="create" type="button">Tambah Hari Libur</x-primary-button>
                        </div>
                    @endunless
                </div>

                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-gray-200 text-sm">
                        <thead class="bg-gray-50 text-left text-xs uppercase tracking-wider text-gray-500">
                            <tr>
                                <th class="px-4 py-3">Tanggal</th>
                                <th class="px-4 py-3">Keterangan</th>
                                <th class="px-4 py-3">Jenis</th>
                                <th class="px-4 py-3 text-right">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-100">
                            @forelse ($this->holidays as $holiday)
                                <tr wire:key="holiday-{{ $holiday->id }}">
                                    <td class="px-4 py-3 text-gray-900 whitespace-nowrap">
                                        {{ $holiday->tanggal->translatedFormat('d F Y') }}
                                        <span class="text-gray-400">
                                            ({{ $holiday->tanggal->translatedFormat('l') }})
                                        </span>
                                    </td>
                                    <td class="px-4 py-3 text-gray-600">{{ $holiday->nama }}</td>
                                    <td class="px-4 py-3">
                                        <span class="px-2 py-1 rounded-full text-xs font-medium
                                            {{ $holiday->is_cuti_bersama ? 'bg-amber-100 text-amber-800' : 'bg-gray-100 text-gray-600' }}">
                                            {{ $holiday->is_cuti_bersama ? 'Cuti Bersama' : 'Libur Nasional' }}
                                        </span>
                                    </td>
                                    <td class="px-4 py-3 text-right whitespace-nowrap">
                                        <button wire:click="edit({{ $holiday->id }})"
                                            class="text-indigo-600 hover:underline">Edit</button>
                                        <button wire:click="delete({{ $holiday->id }})"
                                            wire:confirm="Hapus hari libur ini?"
                                            class="ms-3 text-red-600 hover:underline">Hapus</button>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="4" class="px-4 py-8 text-center text-gray-500">
                                        Belum ada hari libur terdaftar untuk {{ $tahun }}.
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>
