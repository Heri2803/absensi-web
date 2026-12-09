<div>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">Estimasi Gaji Bulan Berjalan</h2>
    </x-slot>

    @php($e = $this->estimate)

    <div class="py-8">
        <div class="max-w-3xl mx-auto sm:px-6 lg:px-8 space-y-4">

            <div class="rounded-md bg-blue-50 border border-blue-200 px-4 py-3 text-sm text-blue-800">
                Ini <strong>estimasi sementara</strong> untuk periode
                {{ $e['periode_mulai']->translatedFormat('d M Y') }} –
                {{ $e['periode_selesai']->translatedFormat('d M Y') }},
                dihitung sampai <strong>{{ $e['hitung_sampai']->translatedFormat('d M Y') }}</strong>.
                Angka bisa berubah sampai akhir periode dan belum termasuk komponen manual
                (THR/bonus, cicilan, PPh21) yang diproses HR saat gaji difinalkan.
            </div>

            <div class="grid grid-cols-2 sm:grid-cols-4 gap-3">
                <div class="bg-white shadow sm:rounded-lg p-4 text-center">
                    <div class="text-2xl font-semibold text-gray-900">{{ $e['hari_masuk'] }}</div>
                    <div class="text-xs text-gray-500">Hari masuk</div>
                </div>
                <div class="bg-white shadow sm:rounded-lg p-4 text-center">
                    <div class="text-2xl font-semibold text-gray-900">{{ $e['hari_libur_dibayar'] + $e['hari_cuti_dibayar'] }}</div>
                    <div class="text-xs text-gray-500">Hari dibayar lain</div>
                </div>
                <div class="bg-white shadow sm:rounded-lg p-4 text-center">
                    <div class="text-2xl font-semibold text-amber-700">{{ $e['blok_telat'] }}</div>
                    <div class="text-xs text-gray-500">Jam telat</div>
                </div>
                <div class="bg-white shadow sm:rounded-lg p-4 text-center">
                    <div class="text-2xl font-semibold text-amber-700">{{ $e['blok_pulang_cepat'] }}</div>
                    <div class="text-xs text-gray-500">Jam pulang cepat</div>
                </div>
            </div>

            <div class="bg-white shadow sm:rounded-lg overflow-hidden">
                <table class="min-w-full divide-y divide-gray-200 text-sm">
                    <thead class="bg-gray-50 text-left text-xs uppercase tracking-wider text-gray-500">
                        <tr>
                            <th class="px-4 py-3">Komponen</th>
                            <th class="px-4 py-3 text-right">Rincian</th>
                            <th class="px-4 py-3 text-right">Jumlah</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100">
                        @forelse ($e['items'] as $item)
                            <tr>
                                <td class="px-4 py-2 text-gray-800">
                                    {{ $item['nama'] }}
                                    @if ($item['tipe'] === 'deduction')
                                        <span class="text-red-500 text-xs">(potongan)</span>
                                    @endif
                                </td>
                                <td class="px-4 py-2 text-right text-gray-500">
                                    @if ($item['rincian_qty'] !== null && $item['rincian_rate'] !== null)
                                        {{ $item['rincian_qty'] }} × {{ number_format($item['rincian_rate'], 0, ',', '.') }}
                                    @endif
                                </td>
                                <td class="px-4 py-2 text-right {{ $item['tipe'] === 'deduction' ? 'text-red-600' : 'text-gray-900' }}">
                                    {{ $item['tipe'] === 'deduction' ? '−' : '' }}Rp{{ number_format($item['jumlah'], 0, ',', '.') }}
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="3" class="px-4 py-8 text-center text-gray-500">
                                    Belum ada data pada periode ini.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                    <tfoot class="bg-gray-50 text-sm">
                        <tr>
                            <td class="px-4 py-2 text-gray-600" colspan="2">Total Penerimaan</td>
                            <td class="px-4 py-2 text-right text-gray-900">Rp{{ number_format($e['total_penerimaan'], 0, ',', '.') }}</td>
                        </tr>
                        <tr>
                            <td class="px-4 py-2 text-gray-600" colspan="2">Total Potongan</td>
                            <td class="px-4 py-2 text-right text-red-600">−Rp{{ number_format($e['total_potongan'], 0, ',', '.') }}</td>
                        </tr>
                        <tr class="font-semibold">
                            <td class="px-4 py-3 text-gray-900" colspan="2">Estimasi Diterima</td>
                            <td class="px-4 py-3 text-right text-gray-900">Rp{{ number_format($e['total_ditransfer'], 0, ',', '.') }}</td>
                        </tr>
                    </tfoot>
                </table>
            </div>
        </div>
    </div>
</div>
