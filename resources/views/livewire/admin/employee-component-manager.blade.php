<div>
    <x-slot name="header">
        <div class="flex items-center justify-between">
            <h2 class="font-semibold text-xl text-gray-800 leading-tight">Komponen Gaji Karyawan</h2>
            <a href="{{ route('admin.payroll') }}" wire:navigate class="text-sm text-gray-500 hover:underline">← Penggajian</a>
        </div>
    </x-slot>

    <div class="py-4 sm:py-8">
        <div class="max-w-full mx-auto px-3 sm:px-6 lg:px-8 space-y-4">

            @if (session('status'))
                <div class="rounded-md bg-green-50 border border-green-200 px-4 py-3 text-sm text-green-800">{{ session('status') }}</div>
            @endif

            <div class="rounded-md bg-blue-50 border border-blue-200 px-4 py-3 text-sm text-blue-800">
                Rekap komponen gaji <strong>semua karyawan</strong>, edit langsung di tabel.
                <strong>Tarif harian</strong> (Uang Makan/Kehadiran/Transport/Denda Telat): kosong = pakai
                <a href="{{ route('admin.payroll.rates') }}" wire:navigate class="underline font-medium">tarif default perusahaan</a>; isi = override khusus orang itu.
                <strong>Tetap</strong> (BPJS/Telepon): isi nominal = didaftarkan, kosong = tidak.
                Gaji pokok diatur di <a href="{{ route('admin.users') }}" wire:navigate class="underline font-medium">Manajemen Karyawan</a>.
            </div>

            <div class="bg-white shadow sm:rounded-lg overflow-hidden">
                <div class="overflow-x-auto">
                    <table class="min-w-full text-sm border-separate border-spacing-0">
                        <thead>
                            <tr class="bg-gray-50 text-xs uppercase tracking-wider text-gray-500">
                                <th class="sticky left-0 z-10 bg-gray-50 px-4 py-3 text-left border-b border-gray-200">Karyawan</th>
                                @foreach ($this->columns as $c)
                                    <th class="px-3 py-3 text-right border-b border-gray-200 whitespace-nowrap">
                                        <div>{{ $c->nama }}</div>
                                        <div class="font-normal normal-case text-[10px] text-gray-400">
                                            @if ($this->rateComponents->contains('id', $c->id))
                                                default {{ $c->default_rate ? number_format($c->default_rate, 0, ',', '.') : '—' }}
                                            @else
                                                {{ $c->tipe->label() }}
                                            @endif
                                        </div>
                                    </th>
                                @endforeach
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-100">
                            @foreach ($this->employees as $u)
                                <tr wire:key="emp-{{ $u->id }}" class="hover:bg-gray-50">
                                    <td class="sticky left-0 z-10 bg-white px-4 py-2 border-b border-gray-100 whitespace-nowrap">
                                        <div class="font-medium text-gray-900">{{ $u->name }}</div>
                                        <div class="text-xs text-gray-400">{{ $u->jabatan ?? '—' }}</div>
                                    </td>
                                    @foreach ($this->columns as $c)
                                        @php
                                            $placeholder = ($this->rateComponents->contains('id', $c->id) && $c->default_rate)
                                                ? number_format($c->default_rate, 0, ',', '.')
                                                : '';
                                        @endphp
                                        <td class="px-2 py-2 border-b border-gray-100 text-right">
                                            <x-rupiah-input wire:model="data.{{ $u->id }}.{{ $c->id }}" class="w-28 text-right text-xs" placeholder="{{ $placeholder }}" />
                                        </td>
                                    @endforeach
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>

                <div class="flex justify-end p-4 border-t border-gray-100">
                    <button wire:click="save" wire:loading.attr="disabled"
                        class="px-4 py-2 bg-orange-600 hover:bg-orange-700 text-white text-sm font-semibold rounded-md shadow-sm disabled:opacity-50">
                        <span wire:loading.remove wire:target="save">Simpan Semua</span>
                        <span wire:loading wire:target="save">Menyimpan…</span>
                    </button>
                </div>
            </div>
        </div>
    </div>
</div>
