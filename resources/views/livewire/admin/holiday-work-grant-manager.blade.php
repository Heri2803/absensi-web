<div>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">Izin Masuk Hari Libur</h2>
    </x-slot>

    <div class="py-8">
        <div class="max-w-5xl mx-auto sm:px-6 lg:px-8 space-y-4">

            @if (session('status'))
                <div class="rounded-md bg-green-50 border border-green-200 px-4 py-3 text-sm text-green-800">
                    {{ session('status') }}
                </div>
            @endif

            <div class="bg-white shadow sm:rounded-lg p-6">
                <p class="text-sm text-gray-500 mb-4">
                    Beri izin karyawan tertentu untuk absen di hari libur nasional atau hari
                    non-kerja. Hanya karyawan yang diberi izin yang absennya dihitung sah pada
                    tanggal tersebut. Sabtu yang sudah menjadi hari kerja biasa tidak perlu izin ini.
                </p>

                <form wire:submit="save" class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                    <div>
                        <x-input-label for="user_id" value="Karyawan" />
                        <select id="user_id" wire:model="user_id"
                            class="block mt-1 w-full border-gray-300 focus:border-indigo-500 focus:ring-indigo-500 rounded-md shadow-sm text-sm">
                            <option value="">— pilih karyawan —</option>
                            @foreach ($this->users as $u)
                                <option value="{{ $u->id }}">{{ $u->name }}@if ($u->jabatan) ({{ $u->jabatan }}) @endif</option>
                            @endforeach
                        </select>
                        <x-input-error :messages="$errors->get('user_id')" class="mt-2" />
                    </div>

                    <div>
                        <x-input-label for="tanggal" value="Tanggal" />
                        <x-text-input id="tanggal" type="date" wire:model="tanggal" class="block mt-1 w-full" />
                        <x-input-error :messages="$errors->get('tanggal')" class="mt-2" />
                    </div>

                    <div>
                        <x-input-label for="alasan" value="Alasan (opsional)" />
                        <x-text-input id="alasan" wire:model="alasan" class="block mt-1 w-full" placeholder="mis. lembur project" />
                        <x-input-error :messages="$errors->get('alasan')" class="mt-2" />
                    </div>

                    <div class="sm:col-span-3">
                        <x-primary-button>Beri Izin</x-primary-button>
                    </div>
                </form>
            </div>

            <div class="bg-white shadow sm:rounded-lg overflow-hidden">
                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-gray-200 text-sm">
                        <thead class="bg-gray-50 text-left text-xs uppercase tracking-wider text-gray-500">
                            <tr>
                                <th class="px-4 py-3">Tanggal</th>
                                <th class="px-4 py-3">Karyawan</th>
                                <th class="px-4 py-3">Alasan</th>
                                <th class="px-4 py-3">Diberi oleh</th>
                                <th class="px-4 py-3 text-right">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-100">
                            @forelse ($this->grants as $grant)
                                <tr wire:key="grant-{{ $grant->id }}">
                                    <td class="px-4 py-3 text-gray-900 whitespace-nowrap">{{ $grant->tanggal->translatedFormat('d M Y') }}</td>
                                    <td class="px-4 py-3 text-gray-700">{{ $grant->user?->name ?? '—' }}</td>
                                    <td class="px-4 py-3 text-gray-600">{{ $grant->alasan ?? '—' }}</td>
                                    <td class="px-4 py-3 text-gray-500">{{ $grant->grantedBy?->name ?? 'Sistem' }}</td>
                                    <td class="px-4 py-3 text-right">
                                        <button wire:click="delete({{ $grant->id }})"
                                            wire:confirm="Cabut izin masuk ini?"
                                            class="text-red-600 hover:underline">Cabut</button>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="5" class="px-4 py-8 text-center text-gray-500">Belum ada izin masuk hari libur.</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>
