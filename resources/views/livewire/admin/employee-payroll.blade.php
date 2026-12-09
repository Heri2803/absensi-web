<div>
    <x-slot name="header">
        <div class="flex items-center justify-between">
            <h2 class="font-semibold text-xl text-gray-800 leading-tight">Gaji — {{ $user->name }}</h2>
            <a href="{{ route('admin.users') }}" wire:navigate class="text-sm text-gray-500 hover:underline">← Manajemen Karyawan</a>
        </div>
    </x-slot>

    <div class="py-4 sm:py-8">
        <div class="max-w-5xl mx-auto px-3 sm:px-6 lg:px-8 space-y-4">

            @if (session('status'))
                <div class="rounded-md bg-green-50 border border-green-200 px-4 py-3 text-sm text-green-800">{{ session('status') }}</div>
            @endif
            @if ($errorMessage)
                <div class="rounded-md bg-red-50 border border-red-200 px-4 py-3 text-sm text-red-800">{{ $errorMessage }}</div>
            @endif

            {{-- Ringkasan karyawan --}}
            <div class="bg-white shadow sm:rounded-lg p-5">
                <div class="grid grid-cols-2 sm:grid-cols-4 gap-3 text-sm">
                    <div>
                        <div class="text-xs text-gray-400 uppercase">Karyawan</div>
                        <div class="font-semibold text-gray-900">{{ $user->name }}</div>
                    </div>
                    <div>
                        <div class="text-xs text-gray-400 uppercase">Jabatan</div>
                        <div class="text-gray-700">{{ $user->jabatan ?? '—' }}</div>
                    </div>
                    <div>
                        <div class="text-xs text-gray-400 uppercase">Gaji Pokok Penuh</div>
                        <div class="text-gray-700">Rp {{ number_format((int) $user->gaji_pokok, 0, ',', '.') }}</div>
                    </div>
                    <div>
                        <div class="text-xs text-gray-400 uppercase">Basis</div>
                        <div class="text-gray-700">{{ \App\Services\PayrollService::BASIS_HARI }} hari</div>
                    </div>
                </div>
            </div>

            {{-- Generate periode --}}
            <div class="bg-white shadow sm:rounded-lg p-5">
                <h3 class="text-sm font-medium text-gray-800 mb-3">Hitung Slip Periode</h3>
                <div class="grid grid-cols-1 sm:grid-cols-4 gap-3 items-end">
                    <div>
                        <x-input-label for="bulan" value="Bulan" />
                        <select id="bulan" wire:model.live="bulan"
                            class="block mt-1 w-full border-gray-300 focus:border-orange-500 focus:ring-orange-500 rounded-md shadow-sm text-sm">
                            @foreach (range(1, 12) as $m)
                                <option value="{{ $m }}">{{ \Carbon\Carbon::create(null, $m, 1)->translatedFormat('F') }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <x-input-label for="tahun" value="Tahun" />
                        <select id="tahun" wire:model.live="tahun"
                            class="block mt-1 w-full border-gray-300 focus:border-orange-500 focus:ring-orange-500 rounded-md shadow-sm text-sm">
                            @foreach ($this->tahunOptions() as $y)
                                <option value="{{ $y }}">{{ $y }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="text-xs text-gray-500 pb-2">Periode:<br><strong>{{ $this->periode }}</strong></div>
                    <div>
                        <button wire:click="generate" wire:loading.attr="disabled"
                            class="w-full px-4 py-2 bg-orange-600 hover:bg-orange-700 text-white text-sm font-semibold rounded-md shadow-sm disabled:opacity-50">
                            <span wire:loading.remove wire:target="generate">Generate / Regenerate</span>
                            <span wire:loading wire:target="generate">Memproses…</span>
                        </button>
                    </div>
                </div>
            </div>

            {{-- Riwayat gaji per periode --}}
            <div class="bg-white shadow sm:rounded-lg overflow-hidden">
                <div class="px-4 py-3 border-b border-gray-100 font-semibold text-gray-800">Monitoring Gaji per Periode</div>
                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-gray-200 text-sm">
                        <thead class="bg-gray-50 text-left text-xs uppercase tracking-wider text-gray-500">
                            <tr>
                                <th class="px-4 py-3">Periode</th>
                                <th class="px-4 py-3 text-center">Hari Masuk</th>
                                <th class="px-4 py-3 text-center">Pengali Pokok</th>
                                <th class="px-4 py-3 text-right">Penerimaan</th>
                                <th class="px-4 py-3 text-right">Potongan</th>
                                <th class="px-4 py-3 text-right">Ditransfer</th>
                                <th class="px-4 py-3 text-center">Status</th>
                                <th class="px-4 py-3 text-right">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-100">
                            @forelse ($this->payrolls as $p)
                                <tr wire:key="ep-{{ $p->id }}">
                                    <td class="px-4 py-3 text-gray-800 whitespace-nowrap">
                                        {{ \Carbon\Carbon::create($p->tahun, $p->bulan, 1)->translatedFormat('F Y') }}
                                    </td>
                                    <td class="px-4 py-3 text-center text-gray-600">{{ $p->hari_masuk }}</td>
                                    <td class="px-4 py-3 text-center text-gray-600">{{ $p->pengaliPokok() }}/{{ $p->basis_hari }}</td>
                                    <td class="px-4 py-3 text-right text-gray-600">Rp {{ number_format($p->total_penerimaan, 0, ',', '.') }}</td>
                                    <td class="px-4 py-3 text-right text-gray-600">Rp {{ number_format($p->total_potongan, 0, ',', '.') }}</td>
                                    <td class="px-4 py-3 text-right font-semibold text-gray-900">Rp {{ number_format($p->total_ditransfer, 0, ',', '.') }}</td>
                                    <td class="px-4 py-3 text-center">
                                        <span class="px-2 py-1 rounded-full text-xs font-medium {{ $p->status->badgeClasses() }}">{{ $p->status->label() }}</span>
                                    </td>
                                    <td class="px-4 py-3 text-right whitespace-nowrap">
                                        <a href="{{ route('admin.payroll.detail', $p) }}" wire:navigate class="text-orange-600 font-semibold hover:underline">Detail</a>
                                        <span class="text-gray-300">·</span>
                                        <a href="{{ route('admin.payroll.slip', $p) }}" target="_blank" class="text-blue-600 font-semibold hover:underline">Slip</a>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="8" class="px-4 py-8 text-center text-gray-500">
                                        Belum ada slip gaji. Pilih periode di atas lalu klik <strong>Generate</strong>.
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
