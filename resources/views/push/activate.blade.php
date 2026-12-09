<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">Aktifkan Notifikasi</h2>
    </x-slot>

    <div class="py-8">
        <div class="max-w-2xl mx-auto sm:px-6 lg:px-8">
            <div class="bg-white shadow sm:rounded-lg p-8"
                x-data="pushActivation(@js(config('webpush.vapid.public_key')), @js(route('dashboard')))">

                <div class="text-center">
                    <div class="mx-auto w-16 h-16 rounded-2xl bg-indigo-600 flex items-center justify-center">
                        <svg class="w-8 h-8 text-white" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round"
                                d="M14.857 17.082a23.85 23.85 0 005.454-1.31A8.967 8.967 0 0118 9.75V9A6 6 0 006 9v.75a8.967 8.967 0 01-2.312 6.022c1.733.64 3.56 1.085 5.455 1.31m5.714 0a24.255 24.255 0 01-5.714 0m5.714 0a3 3 0 11-5.714 0" />
                        </svg>
                    </div>

                    <h3 class="mt-5 text-lg font-medium text-gray-900">
                        Satu langkah lagi sebelum mulai
                    </h3>
                    <p class="mt-2 text-sm text-gray-600 max-w-md mx-auto">
                        Persetujuan cuti, pengajuan visit, dan pengingat absen dikirim lewat notifikasi.
                        Aktifkan sekali saja agar tidak ada yang terlewat.
                    </p>
                </div>

                {{-- ----------------------------------------- Keadaan normal --}}
                <div x-show="state === 'idle' || state === 'working'" class="mt-8 text-center">
                    <button type="button" x-on:click="activate()" x-bind:disabled="state === 'working'"
                        class="inline-flex justify-center items-center px-6 py-3 bg-indigo-600 text-white text-sm font-semibold rounded-md hover:bg-indigo-700 disabled:opacity-50">
                        <span x-show="state !== 'working'">Aktifkan Notifikasi</span>
                        <span x-show="state === 'working'" x-cloak>Menunggu izin…</span>
                    </button>

                    <p class="mt-3 text-xs text-gray-500">
                        Browser akan menampilkan permintaan izin. Pilih <strong>Izinkan</strong>.
                    </p>

                    <p x-show="message" x-cloak class="mt-3 text-sm text-amber-700" x-text="message"></p>
                </div>

                {{-- ------------------------------- Izin pernah diblokir user --}}
                <div x-show="state === 'denied'" x-cloak class="mt-8">
                    <div class="rounded-md bg-amber-50 border border-amber-200 px-4 py-3 text-sm text-amber-900">
                        <strong>Notifikasi sedang diblokir untuk situs ini.</strong>
                        Browser tidak akan menampilkan permintaan izin lagi sampai Anda membukanya manual.
                    </div>

                    <div class="mt-5 space-y-4 text-sm text-gray-700">
                        <div>
                            <div class="font-medium text-gray-900">Chrome / Edge (desktop)</div>
                            <ol class="mt-1 ms-5 list-decimal space-y-1 text-gray-600">
                                <li>Klik ikon gembok di sebelah kiri alamat situs.</li>
                                <li>Cari <em>Notifikasi</em>, ubah dari <em>Blokir</em> menjadi <em>Izinkan</em>.</li>
                                <li>Muat ulang halaman ini.</li>
                            </ol>
                        </div>

                        <div>
                            <div class="font-medium text-gray-900">Chrome (Android)</div>
                            <ol class="mt-1 ms-5 list-decimal space-y-1 text-gray-600">
                                <li>Ketuk ikon gembok di address bar, lalu <em>Izin</em>.</li>
                                <li>Ketuk <em>Notifikasi</em>, ubah menjadi <em>Izinkan</em>.</li>
                                <li>Muat ulang halaman ini.</li>
                            </ol>
                        </div>

                        <div>
                            <div class="font-medium text-gray-900">Firefox</div>
                            <ol class="mt-1 ms-5 list-decimal space-y-1 text-gray-600">
                                <li>Klik ikon gembok, lalu tombol <em>x</em> di samping "Kirim notifikasi: Diblokir".</li>
                                <li>Muat ulang halaman ini.</li>
                            </ol>
                        </div>
                    </div>

                    <button type="button" x-on:click="recheck()"
                        class="mt-6 w-full inline-flex justify-center items-center px-4 py-3 bg-indigo-600 text-white text-sm font-semibold rounded-md hover:bg-indigo-700">
                        Saya sudah mengubahnya — periksa lagi
                    </button>
                </div>

                {{-- ------------------------------------------------- iOS PWA --}}
                <div x-show="state === 'ios'" x-cloak class="mt-8">
                    <div class="rounded-md bg-blue-50 border border-blue-200 px-4 py-3 text-sm text-blue-900">
                        Di iPhone dan iPad, notifikasi hanya bisa diaktifkan setelah aplikasi ini
                        dipasang ke layar utama.
                    </div>

                    <ol class="mt-4 ms-5 list-decimal space-y-1 text-sm text-gray-600">
                        <li>Buka halaman ini di <strong>Safari</strong> (bukan Chrome).</li>
                        <li>Ketuk tombol <strong>Bagikan</strong> di bawah layar.</li>
                        <li>Pilih <strong>Tambahkan ke Layar Utama</strong>.</li>
                        <li>Buka aplikasi dari ikon barunya, lalu aktifkan notifikasi dari sana.</li>
                    </ol>
                </div>

                {{-- --------------------------------- Browser tidak mendukung --}}
                <div x-show="state === 'unsupported'" x-cloak class="mt-8">
                    <div class="rounded-md bg-red-50 border border-red-200 px-4 py-3 text-sm text-red-900">
                        Browser ini tidak mendukung Web Push. Gunakan Chrome, Edge, Firefox, atau
                        Safari versi terbaru.
                    </div>
                    <p class="mt-3 text-xs text-gray-500">
                        Catatan: notifikasi juga membutuhkan koneksi HTTPS. Kalau Anda membuka
                        aplikasi ini lewat alamat <code>http://</code> selain localhost, browser
                        akan menonaktifkan fiturnya.
                    </p>
                </div>

                <div x-show="state === 'error'" x-cloak class="mt-6">
                    <div class="rounded-md bg-red-50 border border-red-200 px-4 py-3 text-sm text-red-900"
                        x-text="message"></div>
                    <button type="button" x-on:click="activate()"
                        class="mt-4 w-full inline-flex justify-center px-4 py-3 bg-indigo-600 text-white text-sm font-semibold rounded-md hover:bg-indigo-700">
                        Coba Lagi
                    </button>
                </div>

                <p class="mt-8 text-center text-xs text-gray-400">
                    Email tetap dikirim sebagai cadangan, jadi Anda tidak akan kehilangan informasi
                    penting meski notifikasi gagal muncul.
                </p>
            </div>
        </div>
    </div>
</x-app-layout>
