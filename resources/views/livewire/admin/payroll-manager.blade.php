<div>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">Penggajian</h2>
    </x-slot>

    <div class="py-4 sm:py-8">
        <div class="max-w-6xl mx-auto px-3 sm:px-6 lg:px-8 space-y-4">

            @if (session('status'))
                <div class="rounded-md bg-green-50 border border-green-200 px-4 py-3 text-sm text-green-800">
                    {{ session('status') }}
                </div>
            @endif

            <div class="rounded-md bg-blue-50 border border-blue-200 px-4 py-3 text-sm text-blue-800 flex items-start justify-between gap-3 flex-wrap">
                <span>
                    Gaji pokok penuh diatur per karyawan di
                    <a href="{{ route('admin.users') }}" wire:navigate class="underline font-medium">Manajemen Karyawan</a>.
                    Halaman ini menghitung slip berbasis kehadiran (basis {{ \App\Services\PayrollService::BASIS_HARI }} hari) &
                    komponen. Klik <strong>Generate</strong> untuk membuat/memperbarui draft periode terpilih.
                </span>
                <a href="{{ route('admin.payroll.components') }}" wire:navigate
                    class="shrink-0 inline-flex items-center px-3 py-1.5 bg-white border border-blue-300 text-blue-700 text-xs font-semibold rounded-md hover:bg-blue-100">
                    Komponen Gaji Karyawan →
                </a>
            </div>

            <div class="bg-white shadow sm:rounded-lg overflow-hidden">
                <div class="p-4 sm:p-6 border-b border-gray-100">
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

                        <div class="text-sm text-gray-500 pb-2">
                            Periode:<br><strong>{{ $this->periode }}</strong>
                        </div>

                        <div>
                            <button wire:click="generate" wire:loading.attr="disabled"
                                class="w-full inline-flex justify-center items-center px-4 py-2 bg-orange-600 hover:bg-orange-700 text-white text-sm font-semibold rounded-md shadow-sm disabled:opacity-50">
                                <span wire:loading.remove wire:target="generate">Generate / Regenerate</span>
                                <span wire:loading wire:target="generate">Memproses…</span>
                            </button>
                        </div>
                    </div>
                </div>

                {{-- Desktop --}}
                <div class="hidden sm:block overflow-x-auto">
                    <table class="min-w-full divide-y divide-gray-200 text-sm">
                        <thead class="bg-gray-50 text-left text-xs uppercase tracking-wider text-gray-500">
                            <tr>
                                <th class="px-4 py-3">Karyawan</th>
                                <th class="px-4 py-3 text-center">Hari Masuk</th>
                                <th class="px-4 py-3 text-right">Penerimaan</th>
                                <th class="px-4 py-3 text-right">Potongan</th>
                                <th class="px-4 py-3 text-right">Ditransfer</th>
                                <th class="px-4 py-3 text-center">Status</th>
                                <th class="px-4 py-3"></th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-100">
                            @forelse ($this->rows as $p)
                                <tr wire:key="pay-{{ $p->id }}">
                                    <td class="px-4 py-3 font-medium text-gray-900">
                                        {{ $p->user->name }}
                                        @if ($p->user->jabatan)
                                            <div class="text-xs text-gray-400">{{ $p->user->jabatan }}</div>
                                        @endif
                                    </td>
                                    <td class="px-4 py-3 text-center text-gray-600">{{ $p->hari_masuk }}</td>
                                    <td class="px-4 py-3 text-right text-gray-600">Rp {{ number_format($p->total_penerimaan, 0, ',', '.') }}</td>
                                    <td class="px-4 py-3 text-right text-gray-600">Rp {{ number_format($p->total_potongan, 0, ',', '.') }}</td>
                                    <td class="px-4 py-3 text-right font-semibold text-gray-900">Rp {{ number_format($p->total_ditransfer, 0, ',', '.') }}</td>
                                    <td class="px-4 py-3 text-center">
                                        <span class="px-2 py-1 rounded-full text-xs font-medium {{ $p->status->badgeClasses() }}">{{ $p->status->label() }}</span>
                                    </td>
                                    <td class="px-4 py-3 text-right">
                                        <a href="{{ route('admin.payroll.detail', $p) }}" wire:navigate
                                            class="text-orange-600 font-semibold hover:underline">Detail →</a>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="7" class="px-4 py-8 text-center text-gray-500">
                                        Belum ada payroll untuk periode ini. Klik <strong>Generate</strong> di atas.
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

                {{-- Mobile --}}
                <div class="block sm:hidden divide-y divide-gray-100">
                    @forelse ($this->rows as $p)
                        <a href="{{ route('admin.payroll.detail', $p) }}" wire:navigate
                            wire:key="pay-mob-{{ $p->id }}" class="block p-4 space-y-2 hover:bg-gray-50">
                            <div class="flex items-center justify-between">
                                <div class="font-semibold text-gray-900">{{ $p->user->name }}</div>
                                <span class="px-2 py-0.5 rounded-full text-xs font-medium {{ $p->status->badgeClasses() }}">{{ $p->status->label() }}</span>
                            </div>
                            <div class="grid grid-cols-2 text-xs text-gray-600 gap-1">
                                <div><span class="text-gray-400">Hari Masuk:</span> {{ $p->hari_masuk }}</div>
                                <div><span class="text-gray-400">Potongan:</span> Rp {{ number_format($p->total_potongan, 0, ',', '.') }}</div>
                                <div class="col-span-2 text-sm"><span class="text-gray-500 font-medium">Ditransfer:</span> <strong class="text-green-600">Rp {{ number_format($p->total_ditransfer, 0, ',', '.') }}</strong></div>
                            </div>
                        </a>
                    @empty
                        <div class="p-6 text-center text-sm text-gray-500">Belum ada payroll. Klik Generate.</div>
                    @endforelse
                </div>
            </div>
        </div>
    </div>
</div>
