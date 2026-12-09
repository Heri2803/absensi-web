<div>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">Laporan</h2>
    </x-slot>

    <div class="py-8">
        <div class="max-w-4xl mx-auto sm:px-6 lg:px-8 space-y-4">

            @unless ($canExport)
                <div class="rounded-md bg-amber-50 border border-amber-200 px-4 py-3 text-sm text-amber-800">
                    Anda bisa melihat ringkasan, tapi tidak punya izin mengekspor laporan.
                </div>
            @endunless

            {{-- Form export pakai GET biasa ke controller: browser mengunduh
                 file langsung, tidak lewat siklus Livewire. --}}

            {{-- Absensi --}}
            <div class="bg-white shadow sm:rounded-lg p-6">
                <h3 class="text-lg font-medium text-gray-900">Rekap Absensi</h3>
                <p class="text-sm text-gray-500 mt-1">Semua absensi pada bulan terpilih, format Excel.</p>

                <form method="GET" action="{{ route('report.attendance') }}" class="mt-4 flex flex-wrap items-end gap-3">
                    <div>
                        <x-input-label for="att-bulan" value="Bulan" />
                        <select id="att-bulan" name="bulan"
                            class="mt-1 border-gray-300 focus:border-indigo-500 focus:ring-indigo-500 rounded-md shadow-sm text-sm">
                            @foreach (range(1, 12) as $m)
                                <option value="{{ $m }}" @selected($m == now()->month)>
                                    {{ \Carbon\Carbon::create(null, $m, 1)->translatedFormat('F') }}
                                </option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <x-input-label for="att-tahun" value="Tahun" />
                        <input id="att-tahun" name="tahun" type="number" value="{{ now()->year }}" min="2020" max="2100"
                            class="mt-1 border-gray-300 focus:border-indigo-500 focus:ring-indigo-500 rounded-md shadow-sm text-sm w-28">
                    </div>
                    <x-primary-button type="submit" :disabled="! $canExport">Unduh Excel</x-primary-button>
                </form>
            </div>

            {{-- Gaji → template Bank Mandiri KOPRA --}}
            @can('manage-payroll')
                <div class="bg-white shadow sm:rounded-lg p-6 border-l-4 border-orange-400">
                    <h3 class="text-lg font-medium text-gray-900">Export Gaji — Template KOPRA (Bank Mandiri)</h3>
                    <p class="text-sm text-gray-500 mt-1">
                        File upload transfer massal untuk KOPRA. Diambil dari slip gaji <strong>Final/Paid</strong> pada
                        periode terpilih (Amount = Total Ditransfer). Pastikan tiap karyawan sudah punya
                        <a href="{{ route('admin.users') }}" wire:navigate class="underline">Bank &amp; No. Rekening</a>.
                    </p>

                    <form method="GET" action="{{ route('report.payroll-kopra') }}" class="mt-4 flex flex-wrap items-end gap-3">
                        <div>
                            <x-input-label for="kopra-bulan" value="Bulan" />
                            <select id="kopra-bulan" name="bulan"
                                class="mt-1 border-gray-300 focus:border-orange-500 focus:ring-orange-500 rounded-md shadow-sm text-sm">
                                @foreach (range(1, 12) as $m)
                                    <option value="{{ $m }}" @selected($m == now()->month)>
                                        {{ \Carbon\Carbon::create(null, $m, 1)->translatedFormat('F') }}
                                    </option>
                                @endforeach
                            </select>
                        </div>
                        <div>
                            <x-input-label for="kopra-tahun" value="Tahun" />
                            <input id="kopra-tahun" name="tahun" type="number" value="{{ now()->year }}" min="2020" max="2100"
                                class="mt-1 border-gray-300 focus:border-orange-500 focus:ring-orange-500 rounded-md shadow-sm text-sm w-28">
                        </div>
                        <x-primary-button type="submit" :disabled="! $canExport">Unduh KOPRA (.xlsx)</x-primary-button>
                    </form>
                    @unless (config('kopra.debit_account'))
                        <p class="mt-3 text-xs text-amber-700">⚠ <code>KOPRA_DEBIT_ACCOUNT</code> belum diisi di .env — kolom Debit Account akan kosong.</p>
                    @endunless
                </div>
            @endcan

            {{-- Cuti --}}
            <div class="bg-white shadow sm:rounded-lg p-6">
                <h3 class="text-lg font-medium text-gray-900">Rekap Cuti &amp; Izin</h3>
                <p class="text-sm text-gray-500 mt-1">Semua pengajuan cuti/izin dalam satu tahun.</p>

                <form method="GET" action="{{ route('report.leave') }}" class="mt-4 flex flex-wrap items-end gap-3">
                    <div>
                        <x-input-label for="leave-tahun" value="Tahun" />
                        <input id="leave-tahun" name="tahun" type="number" value="{{ now()->year }}" min="2020" max="2100"
                            class="mt-1 border-gray-300 focus:border-indigo-500 focus:ring-indigo-500 rounded-md shadow-sm text-sm w-28">
                    </div>
                    <x-primary-button type="submit" :disabled="! $canExport">Unduh Excel</x-primary-button>
                </form>
            </div>

            {{-- Aktivitas Tools --}}
            <div class="bg-white shadow sm:rounded-lg p-6">
                <h3 class="text-lg font-medium text-gray-900">Aktivitas Tools</h3>
                <p class="text-sm text-gray-500 mt-1">Durasi per tool per karyawan dalam rentang tanggal.</p>

                <form method="GET" action="{{ route('report.tool-activity') }}" class="mt-4 flex flex-wrap items-end gap-3">
                    <div>
                        <x-input-label for="tool-mulai" value="Dari" />
                        <input id="tool-mulai" name="tanggal_mulai" type="date"
                            value="{{ now()->startOfMonth()->toDateString() }}"
                            class="mt-1 border-gray-300 focus:border-indigo-500 focus:ring-indigo-500 rounded-md shadow-sm text-sm">
                    </div>
                    <div>
                        <x-input-label for="tool-selesai" value="Sampai" />
                        <input id="tool-selesai" name="tanggal_selesai" type="date"
                            value="{{ now()->toDateString() }}"
                            class="mt-1 border-gray-300 focus:border-indigo-500 focus:ring-indigo-500 rounded-md shadow-sm text-sm">
                    </div>
                    <x-primary-button type="submit" :disabled="! $canExport">Unduh Excel</x-primary-button>
                </form>
            </div>
        </div>
    </div>
</div>
