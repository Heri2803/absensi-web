<div>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">Estimasi Gaji Berjalan</h2>
    </x-slot>

    <div class="py-8">
        <div class="max-w-5xl mx-auto sm:px-6 lg:px-8 space-y-4">

            @if (session('status'))
                <div class="rounded-md bg-green-50 border border-green-200 px-4 py-3 text-sm text-green-800">
                    {{ session('status') }}
                </div>
            @endif

            <div class="rounded-md bg-blue-50 border border-blue-200 px-4 py-3 text-sm text-blue-800">
                Estimasi sementara periode berjalan (dihitung sampai hari ini), hanya komponen otomatis —
                belum termasuk THR/bonus, cicilan, PPh21. Kolom <strong>Visibilitas</strong> menentukan apakah
                karyawan bisa melihat estimasinya sendiri.
            </div>

            <div class="flex flex-wrap items-center gap-2">
                <x-secondary-button wire:click="showAll" wire:confirm="Tampilkan estimasi ke SEMUA karyawan aktif?" type="button">
                    Tampilkan ke semua
                </x-secondary-button>
                <x-secondary-button wire:click="hideAll" wire:confirm="Sembunyikan estimasi dari semua karyawan?" type="button">
                    Sembunyikan semua
                </x-secondary-button>
            </div>

            <div class="bg-white shadow sm:rounded-lg overflow-x-auto">
                <table class="min-w-full divide-y divide-gray-200 text-sm">
                    <thead class="bg-gray-50 text-left text-xs uppercase tracking-wider text-gray-500">
                        <tr>
                            <th class="px-4 py-3">Karyawan</th>
                            <th class="px-4 py-3 text-right">Hari Masuk</th>
                            <th class="px-4 py-3 text-right">Telat / Pulang Cepat</th>
                            <th class="px-4 py-3 text-right">Estimasi Diterima</th>
                            <th class="px-4 py-3 text-center">Visibilitas</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100">
                        @foreach ($this->rows as $row)
                            @php($u = $row['user'])
                            @php($e = $row['estimate'])
                            <tr wire:key="rp-{{ $u->id }}">
                                <td class="px-4 py-3 text-gray-900">
                                    {{ $u->name }}
                                    <span class="block text-xs text-gray-400">{{ $u->nip }}</span>
                                </td>
                                <td class="px-4 py-3 text-right text-gray-700">{{ $e['hari_masuk'] }}</td>
                                <td class="px-4 py-3 text-right text-amber-700">
                                    {{ $e['blok_telat'] }}j / {{ $e['blok_pulang_cepat'] }}j
                                </td>
                                <td class="px-4 py-3 text-right font-medium text-gray-900">
                                    Rp{{ number_format($e['total_ditransfer'], 0, ',', '.') }}
                                </td>
                                <td class="px-4 py-3 text-center">
                                    <button wire:click="toggleVisible({{ $u->id }})" type="button"
                                        class="px-2 py-1 rounded-full text-xs font-medium
                                            {{ $u->estimasi_gaji_visible ? 'bg-green-100 text-green-800 hover:bg-green-200' : 'bg-gray-100 text-gray-500 hover:bg-gray-200' }}">
                                        {{ $u->estimasi_gaji_visible ? 'Terlihat' : 'Tersembunyi' }}
                                    </button>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
