<div>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">Pengajuan Khusus</h2>
    </x-slot>

    <div class="py-8">
        <div class="max-w-5xl mx-auto sm:px-6 lg:px-8 space-y-4">

            @if (session('status'))
                <div class="rounded-md bg-green-50 border border-green-200 px-4 py-3 text-sm text-green-800">
                    {{ session('status') }}
                </div>
            @endif

            @if ($errorMessage)
                <div class="rounded-md bg-red-50 border border-red-200 px-4 py-3 text-sm text-red-800">
                    {{ $errorMessage }}
                </div>
            @endif

            <div class="rounded-md bg-blue-50 border border-blue-200 px-4 py-3 text-sm text-blue-800">
                Absen WFH atau visit <strong>baru bisa dilakukan setelah pengajuannya disetujui</strong>.
                Mode <strong>sehari penuh</strong> ditutup otomatis di jam pulang; mode
                <strong>sebagian hari</strong> ditutup di jam kembali kecuali Anda menekan
                "Absen Kembali ke Kantor".
            </div>

            @if ($showForm)
                <div class="bg-white shadow sm:rounded-lg p-6">
                    <h3 class="text-lg font-medium text-gray-900 mb-4">Ajukan WFH / Visit</h3>

                    <form wire:submit="save" class="space-y-4">
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                            <div>
                                <x-input-label for="jenis" value="Jenis Pengajuan" />
                                <select id="jenis" wire:model.live="jenis"
                                    class="block mt-1 w-full border-gray-300 focus:border-indigo-500 focus:ring-indigo-500 rounded-md shadow-sm">
                                    @foreach (\App\Enums\SpecialRequestType::cases() as $type)
                                        <option value="{{ $type->value }}">{{ $type->label() }}</option>
                                    @endforeach
                                </select>
                                <x-input-error :messages="$errors->get('jenis')" class="mt-2" />
                            </div>

                            <div>
                                <x-input-label for="durasi_mode" value="Durasi" />
                                <select id="durasi_mode" wire:model.live="durasi_mode"
                                    class="block mt-1 w-full border-gray-300 focus:border-indigo-500 focus:ring-indigo-500 rounded-md shadow-sm">
                                    @foreach (\App\Enums\DurasiMode::cases() as $mode)
                                        <option value="{{ $mode->value }}">{{ $mode->label() }}</option>
                                    @endforeach
                                </select>
                                <x-input-error :messages="$errors->get('durasi_mode')" class="mt-2" />
                            </div>
                        </div>

                        {{-- Jam keluar & kembali (mode sebagian) --}}
                        @if ($durasi_mode === \App\Enums\DurasiMode::Sebagian->value)
                            <div class="grid grid-cols-2 gap-4">
                                <div>
                                    <x-input-label for="jam_keluar" value="Jam Keluar" />
                                    <x-text-input id="jam_keluar" type="time" wire:model="jam_keluar" class="block mt-1 w-full" />
                                    <x-input-error :messages="$errors->get('jam_keluar')" class="mt-2" />
                                </div>
                                <div>
                                    <x-input-label for="jam_kembali" value="Jam Kembali (batas auto check-out)" />
                                    <x-text-input id="jam_kembali" type="time" wire:model="jam_kembali" class="block mt-1 w-full" />
                                    <x-input-error :messages="$errors->get('jam_kembali')" class="mt-2" />
                                </div>
                            </div>
                        @endif

                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                            <div>
                                <x-input-label for="tanggal_mulai" value="Tanggal Mulai" />
                                <x-text-input id="tanggal_mulai" type="date" wire:model="tanggal_mulai" class="block mt-1 w-full" />
                                <x-input-error :messages="$errors->get('tanggal_mulai')" class="mt-2" />
                            </div>
                            <div>
                                <x-input-label for="tanggal_selesai" value="Tanggal Selesai" />
                                <x-text-input id="tanggal_selesai" type="date" wire:model="tanggal_selesai" class="block mt-1 w-full" />
                                <x-input-error :messages="$errors->get('tanggal_selesai')" class="mt-2" />
                            </div>
                        </div>

                        {{-- Lokasi visit (pin peta) --}}
                        @if ($jenis === \App\Enums\SpecialRequestType::VisitCabang->value)
                            <div class="border-t border-gray-100 pt-4">
                                <x-input-label value="Lokasi Tujuan Visit" />
                                <p class="text-xs text-gray-500 mb-2">
                                    Tandai titik lokasi tujuan di peta. Absen visit akan divalidasi ke titik ini.
                                </p>

                                <div class="grid grid-cols-1 lg:grid-cols-2 gap-4">
                                    <div wire:ignore
                                        x-data="mapPicker({
                                            lat: $wire.entangle('lat'),
                                            lng: $wire.entangle('lng'),
                                            radius: $wire.entangle('radius_meter'),
                                        })" class="space-y-2">
                                        <x-map-search />
                                        <div x-ref="map" class="w-full h-72 rounded-md border border-gray-300 z-0"></div>
                                        <div class="mt-2 flex items-center justify-between text-xs text-gray-500">
                                            <span>Klik peta atau geser marker.</span>
                                            <button type="button" x-on:click="locateMe()"
                                                class="text-indigo-600 hover:underline" x-bind:disabled="searching">
                                                <span x-show="!searching">Pakai lokasi saya</span>
                                                <span x-show="searching" x-cloak>Mencari…</span>
                                            </button>
                                        </div>
                                    </div>

                                    <div class="space-y-3">
                                        <div class="grid grid-cols-2 gap-3">
                                            <div>
                                                <x-input-label for="lat" value="Latitude" />
                                                <x-text-input id="lat" wire:model="lat" class="block mt-1 w-full" readonly />
                                            </div>
                                            <div>
                                                <x-input-label for="lng" value="Longitude" />
                                                <x-text-input id="lng" wire:model="lng" class="block mt-1 w-full" readonly />
                                            </div>
                                        </div>
                                        <x-input-error :messages="$errors->get('lat')" class="mt-1" />

                                        <div>
                                            <x-input-label for="radius_meter" value="Radius (m)" />
                                            <x-text-input id="radius_meter" type="number" wire:model.live="radius_meter"
                                                min="{{ \App\Models\Branch::RADIUS_MIN }}" max="{{ \App\Models\Branch::RADIUS_MAX }}"
                                                class="block mt-1 w-full" />
                                            <x-input-error :messages="$errors->get('radius_meter')" class="mt-2" />
                                        </div>

                                        <div>
                                            <x-input-label for="alamat" value="Alamat / Keterangan (opsional)" />
                                            <x-text-input id="alamat" wire:model="alamat" class="block mt-1 w-full"
                                                placeholder="mis. Kantor Klien PT ABC" />
                                        </div>
                                    </div>
                                </div>
                            </div>
                        @endif

                        <div>
                            <x-input-label for="alasan" value="Alasan (opsional)" />
                            <textarea id="alasan" wire:model="alasan" rows="3"
                                class="block mt-1 w-full border-gray-300 focus:border-indigo-500 focus:ring-indigo-500 rounded-md shadow-sm"></textarea>
                            <x-input-error :messages="$errors->get('alasan')" class="mt-2" />
                        </div>

                        <div class="flex items-center gap-3 pt-2">
                            <x-primary-button>Kirim Pengajuan</x-primary-button>
                            <x-secondary-button type="button" wire:click="cancelForm">Batal</x-secondary-button>
                        </div>
                    </form>
                </div>
            @endif

            <div class="bg-white shadow sm:rounded-lg">
                <div class="p-4 flex items-center justify-between border-b border-gray-100">
                    <h3 class="font-medium text-gray-900">Pengajuan Saya</h3>
                    @unless ($showForm)
                        <x-primary-button wire:click="create" type="button">Ajukan WFH / Visit</x-primary-button>
                    @endunless
                </div>

                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-gray-200 text-sm">
                        <thead class="bg-gray-50 text-left text-xs uppercase tracking-wider text-gray-500">
                            <tr>
                                <th class="px-4 py-3">Jenis</th>
                                <th class="px-4 py-3">Durasi</th>
                                <th class="px-4 py-3">Lokasi Visit</th>
                                <th class="px-4 py-3">Tanggal</th>
                                <th class="px-4 py-3">Status</th>
                                <th class="px-4 py-3 text-right">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-100">
                            @forelse ($this->requests as $req)
                                <tr wire:key="sr-{{ $req->id }}">
                                    <td class="px-4 py-3 text-gray-900">{{ $req->jenis->label() }}</td>
                                    <td class="px-4 py-3 text-gray-600">
                                        {{ $req->durasi_mode?->label() ?? '—' }}
                                        @if ($req->durasi_mode === \App\Enums\DurasiMode::Sebagian)
                                            <div class="text-xs text-gray-400">
                                                {{ substr($req->jam_keluar, 0, 5) }}–{{ substr($req->jam_kembali, 0, 5) }}
                                            </div>
                                        @endif
                                    </td>
                                    <td class="px-4 py-3 text-gray-600">{{ $req->alamat ?: ($req->lat ? 'Titik peta' : '—') }}</td>
                                    <td class="px-4 py-3 text-gray-600 whitespace-nowrap">
                                        {{ $req->tanggal_mulai->translatedFormat('d M Y') }}
                                        @if (! $req->tanggal_mulai->isSameDay($req->tanggal_selesai))
                                            <br>s/d {{ $req->tanggal_selesai->translatedFormat('d M Y') }}
                                        @endif
                                    </td>
                                    <td class="px-4 py-3">
                                        <span class="px-2 py-1 rounded-full text-xs font-medium whitespace-nowrap {{ $req->status->badgeClasses() }}">
                                            {{ $req->status->label() }}
                                        </span>
                                        @if ($req->status === \App\Enums\RequestStatus::Rejected && $req->rejection_reason)
                                            <div class="text-xs text-red-600 mt-1">{{ $req->rejection_reason }}</div>
                                        @endif
                                    </td>
                                    <td class="px-4 py-3 text-right">
                                        @can('cancel', $req)
                                            <button wire:click="cancelRequest({{ $req->id }})"
                                                wire:confirm="Batalkan pengajuan ini?"
                                                class="text-red-600 hover:underline">Batalkan</button>
                                        @else
                                            <span class="text-gray-300">—</span>
                                        @endcan
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="6" class="px-4 py-8 text-center text-gray-500">
                                        Belum ada pengajuan khusus.
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

                <div class="p-4">{{ $this->requests->links() }}</div>
            </div>
        </div>
    </div>
</div>
