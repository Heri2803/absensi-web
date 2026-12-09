<div>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">Absensi Hari Ini</h2>
    </x-slot>

    <div class="py-4 sm:py-8">
        <div class="max-w-3xl mx-auto px-3 sm:px-6 lg:px-8 space-y-4">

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

            {{-- ------------------------------------------- Ringkasan hari ini --}}
            <div class="bg-white shadow sm:rounded-lg p-4 sm:p-6">
                <div class="flex items-start justify-between gap-4">
                    <div>
                        <div class="text-sm text-gray-500">{{ now()->translatedFormat('l, d F Y') }}</div>
                        @if ($this->schedule)
                            <div class="text-sm text-gray-500 mt-1">
                                Jadwal: {{ substr($this->schedule->jam_masuk, 0, 5) }} –
                                {{ substr($this->schedule->jam_pulang, 0, 5) }}
                                (toleransi {{ $this->schedule->toleransi_menit }} menit)
                            </div>
                        @endif
                    </div>

                    @if ($this->attendance)
                        <span class="px-3 py-1 rounded-full text-xs font-medium whitespace-nowrap {{ $this->attendance->status->badgeClasses() }}">
                            {{ $this->attendance->status->label() }}
                        </span>
                    @endif
                </div>

                <div class="grid grid-cols-2 gap-4 mt-5">
                    <div class="rounded-lg border border-gray-200 p-4">
                        <div class="text-xs uppercase tracking-wide text-gray-500">Masuk</div>
                        <div class="text-2xl font-semibold text-gray-900 mt-1">
                            {{ $this->attendance?->waktu_in?->format('H:i') ?? '—' }}
                        </div>
                        @if ($this->attendance?->late_minutes > 0)
                            <div class="text-xs text-amber-600 mt-1">
                                Telat {{ $this->attendance->late_minutes }} menit
                            </div>
                        @endif
                    </div>

                    <div class="rounded-lg border border-gray-200 p-4">
                        <div class="text-xs uppercase tracking-wide text-gray-500">Pulang</div>
                        <div class="text-2xl font-semibold text-gray-900 mt-1">
                            {{ $this->attendance?->waktu_out?->format('H:i') ?? '—' }}
                        </div>
                        @if ($this->attendance?->workDuration())
                            <div class="text-xs text-gray-500 mt-1">
                                Durasi kerja {{ $this->attendance->workDuration() }}
                            </div>
                        @endif
                    </div>
                </div>

                @if ($this->attendance?->is_flagged)
                    <div class="mt-4 rounded-md bg-amber-50 border border-amber-200 px-4 py-3 text-xs text-amber-800">
                        <strong>Ditandai untuk ditinjau HR:</strong> {{ $this->attendance->flag_reason }}
                        <div class="mt-1 text-amber-700">
                            Absensi Anda tetap tercatat. Tanda ini hanya untuk keperluan audit.
                        </div>
                    </div>
                @endif
            </div>

            {{-- ------------------------------------------------- Form absensi --}}
            @php
                $sudahMasuk = $this->attendance?->hasCheckedIn();
                $sudahPulang = $this->attendance?->hasCheckedOut();
            @endphp

            @if ($this->leaveToday && ! $sudahMasuk)
                <div class="bg-white shadow sm:rounded-lg p-6">
                    <div class="rounded-md bg-indigo-50 border border-indigo-200 px-4 py-4 text-sm text-indigo-800">
                        <div class="font-semibold">
                            Anda sedang {{ $this->leaveToday->jenis->label() }} hari ini.
                        </div>
                        <p class="mt-1 text-indigo-700">
                            Absensi dinonaktifkan selama masa
                            {{ strtolower($this->leaveToday->jenis->label()) }}
                            ({{ $this->leaveToday->tanggal_mulai->translatedFormat('d M') }}
                            – {{ $this->leaveToday->tanggal_selesai->translatedFormat('d M Y') }}).
                            Anda tidak perlu absen; sistem sudah mencatat status Anda.
                        </p>
                    </div>
                </div>
            @elseif ($sudahPulang)
                <div class="bg-white shadow sm:rounded-lg p-6 text-center text-gray-600">
                    Absensi hari ini sudah lengkap. Sampai jumpa besok.
                </div>
            @else
                <div class="bg-white shadow sm:rounded-lg p-6"
                    x-data="cameraGps({
                        photo: $wire.entangle('photo'),
                        lat: $wire.entangle('lat'),
                        lng: $wire.entangle('lng'),
                        accuracy: $wire.entangle('accuracy'),
                    })">

                    <h3 class="text-lg font-medium text-gray-900 mb-4">
                        {{ $sudahMasuk ? ($this->canReturn ? 'Absen Kembali / Pulang' : 'Absen Pulang') : 'Absen Masuk' }}
                    </h3>

                    {{-- Mode absen hanya dipilih saat check-in. --}}
                    @unless ($sudahMasuk)
                        <div class="mb-4">
                            <x-input-label for="mode" value="Jenis Absen" />
                            <select id="mode" wire:model="mode"
                                class="block mt-1 w-full border-gray-300 focus:border-indigo-500 focus:ring-indigo-500 rounded-md shadow-sm">
                                @foreach ($this->availableModes as $value => $label)
                                    <option value="{{ $value }}">{{ $label }}</option>
                                @endforeach
                            </select>

                            @if (count($this->availableModes) === 1)
                                <p class="mt-2 text-xs text-gray-500">
                                    WFH dan visit hanya muncul di sini kalau pengajuannya sudah disetujui.
                                    @if ($this->pendingRequestCount > 0)
                                        Anda punya {{ $this->pendingRequestCount }} pengajuan yang masih menunggu persetujuan.
                                    @endif
                                </p>
                            @endif
                        </div>
                    @endunless

                    @if ($this->canReturn)
                        <div class="mb-4 rounded-md bg-blue-50 border border-blue-200 px-4 py-3 text-sm text-blue-800">
                            Anda sedang visit sebagian hari. Tekan <strong>Absen Kembali ke Kantor</strong>
                            saat sudah tiba kembali agar tidak ditutup otomatis pada jam kembali
                            ({{ substr($this->attendance->specialRequest->jam_kembali, 0, 5) }}).
                        </div>
                    @endif

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-5">
                        {{-- Kamera --}}
                        <div>
                            <div class="relative rounded-lg overflow-hidden bg-gray-900 aspect-[3/4]">
                                {{-- Pratinjau dicerminkan agar terasa natural seperti cermin. --}}
                                <video x-ref="video" playsinline muted
                                    class="w-full h-full object-cover scale-x-[-1]"
                                    x-show="!hasPhoto"></video>

                                <img x-show="hasPhoto" x-bind:src="photo" alt="Hasil foto"
                                    class="absolute inset-0 w-full h-full object-cover" x-cloak>

                                <div x-show="cameraState === 'starting'"
                                    class="absolute inset-0 flex items-center justify-center text-white text-sm">
                                    Membuka kamera…
                                </div>

                                <div x-show="cameraState === 'denied' || cameraState === 'error'" x-cloak
                                    class="absolute inset-0 flex items-center justify-center p-4 text-center text-white text-sm">
                                    <span x-text="cameraError"></span>
                                </div>
                            </div>

                            <div class="mt-3 flex gap-2">
                                <button type="button" x-on:click="capture()" x-show="!hasPhoto"
                                    x-bind:disabled="cameraState !== 'ready'"
                                    class="flex-1 inline-flex justify-center items-center px-4 py-2 bg-indigo-600 text-white text-sm font-medium rounded-md hover:bg-indigo-700 disabled:opacity-50">
                                    Ambil Foto
                                </button>

                                <button type="button" x-on:click="retake()" x-show="hasPhoto" x-cloak
                                    class="flex-1 inline-flex justify-center items-center px-4 py-2 bg-gray-200 text-gray-800 text-sm font-medium rounded-md hover:bg-gray-300">
                                    Ambil Ulang
                                </button>
                            </div>
                        </div>

                        {{-- Lokasi --}}
                        <div class="space-y-3">
                            <div class="rounded-lg border border-gray-200 p-4">
                                <div class="text-xs uppercase tracking-wide text-gray-500">Lokasi</div>

                                <div x-show="gpsState === 'locating'" class="mt-2 text-sm text-gray-600">
                                    Mencari sinyal GPS…
                                </div>

                                <div x-show="hasLocation" x-cloak class="mt-2 space-y-1">
                                    <div class="text-sm text-gray-900 font-mono" x-text="`${lat}, ${lng}`"></div>
                                    <div class="text-xs" x-bind:class="accuracyClass">
                                        Akurasi <span x-text="accuracyLabel"></span>
                                    </div>
                                </div>

                                <div x-show="gpsState === 'denied' || gpsState === 'error'" x-cloak class="mt-2">
                                    <p class="text-sm text-red-600" x-text="gpsError"></p>
                                    <button type="button" x-on:click="retryGps()"
                                        class="mt-2 text-xs text-indigo-600 hover:underline">
                                        Coba lagi
                                    </button>
                                </div>
                            </div>

                            <div x-show="accuracy !== null && accuracy > 100" x-cloak
                                class="rounded-md bg-amber-50 border border-amber-200 px-3 py-2 text-xs text-amber-800">
                                Akurasi GPS masih rendah. Absen tetap bisa dilakukan, tapi akan ditandai
                                untuk ditinjau HR. Coba pindah ke dekat jendela atau ruang terbuka.
                            </div>

                            @if (! $sudahMasuk)
                                <button type="button" wire:click="checkIn"
                                    wire:loading.attr="disabled" x-bind:disabled="!canSubmit"
                                    class="w-full inline-flex justify-center items-center px-4 py-3 bg-green-600 text-white text-sm font-semibold rounded-md hover:bg-green-700 disabled:opacity-50 disabled:cursor-not-allowed">
                                    <span wire:loading.remove wire:target="checkIn">Absen Masuk Sekarang</span>
                                    <span wire:loading wire:target="checkIn">Menyimpan…</span>
                                </button>
                            @else
                                @if ($this->canReturn)
                                    <button type="button" wire:click="checkReturn"
                                        wire:loading.attr="disabled" x-bind:disabled="!canSubmit"
                                        class="w-full inline-flex justify-center items-center px-4 py-3 bg-blue-600 text-white text-sm font-semibold rounded-md hover:bg-blue-700 disabled:opacity-50 disabled:cursor-not-allowed">
                                        <span wire:loading.remove wire:target="checkReturn">Absen Kembali ke Kantor</span>
                                        <span wire:loading wire:target="checkReturn">Menyimpan…</span>
                                    </button>
                                @endif

                                <button type="button" wire:click="checkOut"
                                    wire:loading.attr="disabled" x-bind:disabled="!canSubmit"
                                    class="w-full inline-flex justify-center items-center px-4 py-3 bg-green-600 text-white text-sm font-semibold rounded-md hover:bg-green-700 disabled:opacity-50 disabled:cursor-not-allowed">
                                    <span wire:loading.remove wire:target="checkOut">Absen Pulang Sekarang</span>
                                    <span wire:loading wire:target="checkOut">Menyimpan…</span>
                                </button>
                            @endif

                            <p class="text-xs text-gray-500 text-center" x-show="!canSubmit">
                                Foto dan lokasi harus tersedia sebelum absen bisa dikirim.
                            </p>
                        </div>
                    </div>
                </div>
            @endif
        </div>
    </div>
</div>
