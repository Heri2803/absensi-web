<div>
    <x-slot name="header">
        <div class="flex items-center justify-between">
            <h2 class="font-semibold text-xl text-gray-800 leading-tight">Tarif Komponen (Se-Perusahaan)</h2>
            <a href="{{ route('admin.payroll') }}" wire:navigate class="text-sm text-gray-500 hover:underline">← Penggajian</a>
        </div>
    </x-slot>

    <div class="py-4 sm:py-8">
        <div class="max-w-3xl mx-auto px-3 sm:px-6 lg:px-8 space-y-4">

            @if (session('status'))
                <div class="rounded-md bg-green-50 border border-green-200 px-4 py-3 text-sm text-green-800">{{ session('status') }}</div>
            @endif

            <div class="rounded-md bg-blue-50 border border-blue-200 px-4 py-3 text-sm text-blue-800">
                Tarif ini <strong>berlaku sama untuk semua karyawan</strong> dan dikalikan otomatis: Uang Makan/Kehadiran/Transport
                × <strong>hari masuk</strong>, Pot Terlambat × <strong>jumlah jam</strong> (dibulatkan ke atas per hari; nominal
                yang sama juga dipakai <strong>Pot Pulang Cepat</strong>). Untuk komponen per-orang
                (BPJS, Telepon) atur di <a href="{{ route('admin.payroll.components') }}" wire:navigate class="underline font-medium">Komponen Gaji Karyawan</a>.
            </div>

            <div class="bg-white shadow sm:rounded-lg p-5">
                <table class="min-w-full text-sm">
                    <thead class="text-left text-xs uppercase tracking-wider text-gray-500">
                        <tr>
                            <th class="py-2">Komponen</th>
                            <th class="py-2">Perhitungan</th>
                            <th class="py-2 w-48 text-right">Tarif (Rp)</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100">
                        @foreach ($this->components as $c)
                            <tr wire:key="rate-{{ $c->id }}">
                                <td class="py-3 text-gray-800">
                                    {{ $c->nama }}
                                    <span class="ml-1 text-xs px-2 py-0.5 rounded {{ $c->tipe === \App\Enums\PayrollComponentType::Earning ? 'bg-green-100 text-green-700' : 'bg-red-100 text-red-700' }}">{{ $c->tipe->label() }}</span>
                                </td>
                                <td class="py-3 text-gray-500">
                                    @php($m = $c->metode)
                                    {{ $m === \App\Enums\PayrollComponentMethod::PerHariMasuk ? '× hari masuk' : ($m === \App\Enums\PayrollComponentMethod::PerJam ? '× jam (bulat ke atas)' : '× kejadian') }}
                                    @if ($c->code === 'pot_terlambat')
                                        <span class="block text-xs text-gray-400">nominal ini juga dipakai Pot Pulang Cepat</span>
                                    @endif
                                </td>
                                <td class="py-3 text-right">
                                    <x-rupiah-input wire:model="rates.{{ $c->id }}" class="w-40 text-right" />
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>

                <div class="flex justify-end mt-4">
                    <button wire:click="save" wire:loading.attr="disabled"
                        class="px-4 py-2 bg-orange-600 hover:bg-orange-700 text-white text-sm font-semibold rounded-md shadow-sm disabled:opacity-50">
                        Simpan Tarif
                    </button>
                </div>
            </div>
        </div>
    </div>
</div>
