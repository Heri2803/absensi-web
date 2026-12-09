<div>
    <x-slot name="header">
        <div class="flex items-center justify-between">
            <h2 class="font-semibold text-xl text-gray-800 leading-tight">Detail Slip Gaji</h2>
            <a href="{{ route('admin.payroll') }}" wire:navigate class="text-sm text-gray-500 hover:underline">← Kembali</a>
        </div>
    </x-slot>

    <div class="py-4 sm:py-8">
        <div class="max-w-4xl mx-auto px-3 sm:px-6 lg:px-8 space-y-4">

            @if (session('status'))
                <div class="rounded-md bg-green-50 border border-green-200 px-4 py-3 text-sm text-green-800">{{ session('status') }}</div>
            @endif
            @if ($errorMessage)
                <div class="rounded-md bg-red-50 border border-red-200 px-4 py-3 text-sm text-red-800">{{ $errorMessage }}</div>
            @endif

            {{-- Ringkasan header --}}
            <div class="bg-white shadow sm:rounded-lg p-5 space-y-3">
                <div class="flex items-start justify-between flex-wrap gap-2">
                    <div>
                        <div class="text-lg font-semibold text-gray-900">{{ $payroll->user->name }}</div>
                        <div class="text-sm text-gray-500">{{ $payroll->user->jabatan ?? '—' }}</div>
                    </div>
                    <div class="text-right">
                        <span class="px-2 py-1 rounded-full text-xs font-medium {{ $payroll->status->badgeClasses() }}">{{ $payroll->status->label() }}</span>
                        <div class="text-xs text-gray-400 mt-1">
                            {{ $payroll->periode_mulai->translatedFormat('d M Y') }} – {{ $payroll->periode_selesai->translatedFormat('d M Y') }}
                        </div>
                    </div>
                </div>
                <div class="grid grid-cols-2 sm:grid-cols-4 gap-2 text-xs bg-gray-50 rounded p-3 border border-gray-100">
                    <div><span class="text-gray-400">Hari Masuk:</span> <strong>{{ $payroll->hari_masuk }}</strong></div>
                    <div><span class="text-gray-400">Tanggal Merah:</span> <strong>{{ $payroll->hari_libur_dibayar }}</strong></div>
                    <div><span class="text-gray-400">Cuti/Izin/Sakit:</span> <strong>{{ $payroll->hari_cuti_dibayar }}</strong></div>
                    <div><span class="text-gray-400">Pengali Pokok:</span> <strong>{{ $payroll->pengaliPokok() }}/{{ $payroll->basis_hari }}</strong></div>
                </div>
            </div>

            {{-- Rincian penerimaan & potongan --}}
            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                {{-- Penerimaan --}}
                <div class="bg-white shadow sm:rounded-lg overflow-hidden">
                    <div class="px-4 py-3 border-b border-gray-100 font-semibold text-gray-800 bg-green-50">Penerimaan</div>
                    <table class="min-w-full text-sm">
                        <tbody class="divide-y divide-gray-100">
                            @forelse ($this->earnings as $item)
                                <tr wire:key="e-{{ $item->id }}">
                                    <td class="px-4 py-2 text-gray-700">
                                        {{ $item->nama }}
                                        @if ($item->rincian())
                                            <span class="text-xs text-gray-400 block">{{ $item->rincian() }}</span>
                                        @endif
                                    </td>
                                    <td class="px-4 py-2 text-right text-gray-900 whitespace-nowrap">Rp {{ number_format($item->jumlah, 0, ',', '.') }}</td>
                                    <td class="px-2 py-2 text-right">
                                        @if ($this->isDraft() && $item->payroll_component_id && $item->component?->metode === \App\Enums\PayrollComponentMethod::Manual)
                                            <button wire:click="removeItem({{ $item->id }})" class="text-red-500 hover:text-red-700 text-xs">Hapus</button>
                                        @endif
                                    </td>
                                </tr>
                            @empty
                                <tr><td class="px-4 py-3 text-gray-400 text-sm">Belum ada.</td></tr>
                            @endforelse
                        </tbody>
                        <tfoot class="bg-gray-50 font-semibold">
                            <tr>
                                <td class="px-4 py-2 text-gray-700">Total Penerimaan</td>
                                <td class="px-4 py-2 text-right text-gray-900" colspan="2">Rp {{ number_format($payroll->total_penerimaan, 0, ',', '.') }}</td>
                            </tr>
                        </tfoot>
                    </table>
                </div>

                {{-- Potongan --}}
                <div class="bg-white shadow sm:rounded-lg overflow-hidden">
                    <div class="px-4 py-3 border-b border-gray-100 font-semibold text-gray-800 bg-red-50">Potongan</div>
                    <table class="min-w-full text-sm">
                        <tbody class="divide-y divide-gray-100">
                            @forelse ($this->deductions as $item)
                                <tr wire:key="d-{{ $item->id }}">
                                    <td class="px-4 py-2 text-gray-700">
                                        {{ $item->nama }}
                                        @if ($item->rincian())
                                            <span class="text-xs text-gray-400 block">{{ $item->rincian() }}</span>
                                        @endif
                                    </td>
                                    <td class="px-4 py-2 text-right text-gray-900 whitespace-nowrap">Rp {{ number_format($item->jumlah, 0, ',', '.') }}</td>
                                    <td class="px-2 py-2 text-right">
                                        @if ($this->isDraft() && $item->payroll_component_id && $item->component?->metode === \App\Enums\PayrollComponentMethod::Manual)
                                            <button wire:click="removeItem({{ $item->id }})" class="text-red-500 hover:text-red-700 text-xs">Hapus</button>
                                        @endif
                                    </td>
                                </tr>
                            @empty
                                <tr><td class="px-4 py-3 text-gray-400 text-sm">Tidak ada potongan.</td></tr>
                            @endforelse
                        </tbody>
                        <tfoot class="bg-gray-50 font-semibold">
                            <tr>
                                <td class="px-4 py-2 text-gray-700">Total Potongan</td>
                                <td class="px-4 py-2 text-right text-gray-900" colspan="2">Rp {{ number_format($payroll->total_potongan, 0, ',', '.') }}</td>
                            </tr>
                        </tfoot>
                    </table>
                </div>
            </div>

            {{-- Total ditransfer --}}
            <div class="bg-white shadow sm:rounded-lg p-5 flex items-center justify-between">
                <span class="font-semibold text-gray-700">Total Ditransfer</span>
                <span class="text-2xl font-bold text-green-600">Rp {{ number_format($payroll->total_ditransfer, 0, ',', '.') }}</span>
            </div>

            {{-- Tambah baris manual (hanya draft) --}}
            @if ($this->isDraft())
                <div class="bg-white shadow sm:rounded-lg p-5 space-y-3">
                    <h3 class="font-medium text-gray-800 text-sm">Tambah Baris Manual (THR, Cicilan, PPh21, Overtime)</h3>
                    <div class="grid grid-cols-1 sm:grid-cols-3 gap-3 items-end">
                        <div>
                            <x-input-label for="manualCode" value="Komponen" />
                            <select id="manualCode" wire:model="manualCode"
                                class="block mt-1 w-full border-gray-300 focus:border-orange-500 focus:ring-orange-500 rounded-md shadow-sm text-sm">
                                <option value="">— pilih —</option>
                                @foreach ($this->manualComponents as $c)
                                    <option value="{{ $c->code }}">{{ $c->nama }} ({{ $c->tipe->label() }})</option>
                                @endforeach
                            </select>
                            <x-input-error :messages="$errors->get('manualCode')" class="mt-1" />
                        </div>
                        <div>
                            <x-input-label for="manualJumlah" value="Jumlah (Rp)" />
                            <x-rupiah-input id="manualJumlah" wire:model="manualJumlah" class="block mt-1 w-full" />
                            <x-input-error :messages="$errors->get('manualJumlah')" class="mt-1" />
                        </div>
                        <div>
                            <button wire:click="addManual" wire:loading.attr="disabled"
                                class="w-full px-4 py-2 bg-gray-800 hover:bg-gray-900 text-white text-sm font-semibold rounded-md disabled:opacity-50">
                                Tambah
                            </button>
                        </div>
                    </div>
                    @if ($this->manualComponents->isEmpty())
                        <p class="text-xs text-gray-400">Semua komponen manual sudah ditambahkan.</p>
                    @endif
                </div>
            @endif

            {{-- Aksi --}}
            <div class="flex flex-wrap gap-2 justify-end">
                <a href="{{ route('admin.payroll.slip', $payroll) }}" target="_blank"
                    class="px-4 py-2 bg-white border border-gray-300 text-gray-700 text-sm font-semibold rounded-md hover:bg-gray-50">
                    Cetak Slip
                </a>

                @if ($payroll->status === \App\Enums\PayrollStatus::Draft)
                    <button wire:click="regenerate" wire:confirm="Hitung ulang draft ini? Baris manual tetap dipertahankan."
                        class="px-4 py-2 bg-white border border-gray-300 text-gray-700 text-sm font-semibold rounded-md hover:bg-gray-50">
                        Hitung Ulang
                    </button>
                    <button wire:click="finalize" wire:confirm="Finalkan & kunci payroll ini? Angka tidak bisa diubah lagi."
                        class="px-4 py-2 bg-blue-600 hover:bg-blue-700 text-white text-sm font-semibold rounded-md">
                        Finalkan & Kunci
                    </button>
                @elseif ($payroll->status === \App\Enums\PayrollStatus::Final)
                    <button wire:click="markPaid" wire:confirm="Tandai payroll ini sudah dibayar?"
                        class="px-4 py-2 bg-green-600 hover:bg-green-700 text-white text-sm font-semibold rounded-md">
                        Tandai Sudah Dibayar
                    </button>
                @endif

                @if ($payroll->status !== \App\Enums\PayrollStatus::Draft)
                    <button wire:click="revertToDraft"
                        wire:confirm="Buka kunci payroll ini kembali ke draft? Persetujuan/pembayaran direset, dan angka bisa dihitung ulang."
                        class="px-4 py-2 bg-white border border-amber-300 text-amber-700 text-sm font-semibold rounded-md hover:bg-amber-50">
                        Buka Kunci (ke Draft)
                    </button>
                @endif
            </div>
        </div>
    </div>
</div>
