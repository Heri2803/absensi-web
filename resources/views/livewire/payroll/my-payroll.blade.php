<div>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">Slip Gaji Saya</h2>
    </x-slot>

    <div class="py-4 sm:py-8">
        <div class="max-w-4xl mx-auto px-3 sm:px-6 lg:px-8 space-y-4">

            <div class="rounded-md bg-blue-50 border border-blue-200 px-4 py-3 text-sm text-blue-800">
                Daftar slip gaji Anda yang sudah difinalkan. Klik <strong>Lihat Slip</strong> untuk membuka & mencetak (simpan PDF).
            </div>

            <div class="bg-white shadow sm:rounded-lg overflow-hidden">
                {{-- Desktop --}}
                <div class="hidden sm:block overflow-x-auto">
                    <table class="min-w-full divide-y divide-gray-200 text-sm">
                        <thead class="bg-gray-50 text-left text-xs uppercase tracking-wider text-gray-500">
                            <tr>
                                <th class="px-4 py-3">Periode</th>
                                <th class="px-4 py-3 text-center">Hari Masuk</th>
                                <th class="px-4 py-3 text-right">Diterima</th>
                                <th class="px-4 py-3 text-center">Status</th>
                                <th class="px-4 py-3 text-right">Slip</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-100">
                            @forelse ($this->payrolls as $p)
                                <tr wire:key="mp-{{ $p->id }}">
                                    <td class="px-4 py-3 text-gray-800 whitespace-nowrap">
                                        {{ \Carbon\Carbon::create($p->tahun, $p->bulan, 1)->translatedFormat('F Y') }}
                                    </td>
                                    <td class="px-4 py-3 text-center text-gray-600">{{ $p->hari_masuk }}</td>
                                    <td class="px-4 py-3 text-right font-semibold text-gray-900">Rp {{ number_format($p->total_ditransfer, 0, ',', '.') }}</td>
                                    <td class="px-4 py-3 text-center">
                                        <span class="px-2 py-1 rounded-full text-xs font-medium {{ $p->status->badgeClasses() }}">{{ $p->status->label() }}</span>
                                    </td>
                                    <td class="px-4 py-3 text-right">
                                        <a href="{{ route('payslip.show', $p) }}" target="_blank" class="text-blue-600 font-semibold hover:underline">Lihat Slip →</a>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="5" class="px-4 py-8 text-center text-gray-500">Belum ada slip gaji yang difinalkan.</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

                {{-- Mobile --}}
                <div class="block sm:hidden divide-y divide-gray-100">
                    @forelse ($this->payrolls as $p)
                        <div wire:key="mp-mob-{{ $p->id }}" class="p-4 space-y-2">
                            <div class="flex items-center justify-between">
                                <div class="font-semibold text-gray-900">{{ \Carbon\Carbon::create($p->tahun, $p->bulan, 1)->translatedFormat('F Y') }}</div>
                                <span class="px-2 py-0.5 rounded-full text-xs font-medium {{ $p->status->badgeClasses() }}">{{ $p->status->label() }}</span>
                            </div>
                            <div class="flex items-center justify-between text-sm">
                                <span class="text-gray-500">Diterima: <strong class="text-green-600">Rp {{ number_format($p->total_ditransfer, 0, ',', '.') }}</strong></span>
                                <a href="{{ route('payslip.show', $p) }}" target="_blank" class="text-blue-600 font-semibold hover:underline">Lihat Slip →</a>
                            </div>
                        </div>
                    @empty
                        <div class="p-6 text-center text-sm text-gray-500">Belum ada slip gaji yang difinalkan.</div>
                    @endforelse
                </div>
            </div>
        </div>
    </div>
</div>
