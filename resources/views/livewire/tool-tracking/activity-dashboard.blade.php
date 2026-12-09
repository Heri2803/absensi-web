<div>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">Aktivitas Tools</h2>
    </x-slot>

    <div class="py-8">
        <div class="max-w-6xl mx-auto sm:px-6 lg:px-8 space-y-4">

            <div class="bg-white shadow sm:rounded-lg p-4 flex flex-wrap items-end gap-3">
                <div>
                    <x-input-label for="tanggal" value="Tanggal" />
                    <x-text-input id="tanggal" type="date" wire:model.live="tanggal" class="mt-1" />
                </div>

                @if ($this->selectableUsers->count() > 1)
                    <div>
                        <x-input-label for="userFilter" value="Karyawan" />
                        <select id="userFilter" wire:model.live="userFilter"
                            class="mt-1 border-gray-300 focus:border-indigo-500 focus:ring-indigo-500 rounded-md shadow-sm text-sm">
                            <option value="">Semua</option>
                            @foreach ($this->selectableUsers as $u)
                                <option value="{{ $u->id }}">{{ $u->name }}</option>
                            @endforeach
                        </select>
                    </div>
                @endif
            </div>

            @forelse ($this->perEmployee as $userId => $rows)
                <div class="bg-white shadow sm:rounded-lg overflow-hidden">
                    <div class="p-4 border-b border-gray-100 flex items-center justify-between">
                        <div class="font-medium text-gray-900">
                            {{ $rows->first()->user->name }}
                            <span class="text-gray-400 font-normal">{{ $rows->first()->user->jabatan }}</span>
                        </div>
                        <div class="text-sm text-gray-600 text-right">
                            <div>Total: <strong>{{ $this->formatDuration((int) $this->totalPerUser[$userId]) }}</strong></div>
                            <div class="text-xs text-gray-500">
                                Stand by di jam kerja (08–17):
                                <strong>{{ $this->formatDuration((int) ($this->workHoursPerUser[$userId] ?? 0)) }}</strong>
                            </div>
                        </div>
                    </div>

                    <table class="min-w-full divide-y divide-gray-200 text-sm">
                        <thead class="bg-gray-50 text-left text-xs uppercase tracking-wider text-gray-500">
                            <tr>
                                <th class="px-4 py-3">Tool</th>
                                <th class="px-4 py-3">Domain</th>
                                <th class="px-4 py-3">Sesi</th>
                                <th class="px-4 py-3 text-right">Durasi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-100">
                            @foreach ($rows as $row)
                                <tr>
                                    <td class="px-4 py-3 text-gray-900">
                                        {{ $row->toolMapping?->nama_tool ?? '—' }}
                                        @unless ($row->toolMapping)
                                            <span class="ms-1 text-xs text-amber-600">(belum dipetakan)</span>
                                        @endunless
                                    </td>
                                    <td class="px-4 py-3 text-gray-500 font-mono text-xs">{{ $row->domain }}</td>
                                    <td class="px-4 py-3 text-gray-500">{{ $row->sesi }}</td>
                                    <td class="px-4 py-3 text-right text-gray-700">
                                        {{ $this->formatDuration((int) $row->total_detik) }}
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @empty
                <div class="bg-white shadow sm:rounded-lg p-8 text-center text-gray-500">
                    Belum ada aktivitas tercatat pada tanggal ini.
                    <div class="mt-1 text-xs text-gray-400">
                        Data muncul setelah karyawan memasang Chrome Extension dan aktif di tool yang dipantau.
                    </div>
                </div>
            @endforelse

            {{-- Domain belum dipetakan — hanya untuk pengelola tool --}}
            @if ($this->unmapped->isNotEmpty())
                <div class="bg-amber-50 border border-amber-200 shadow sm:rounded-lg overflow-hidden">
                    <div class="p-4 border-b border-amber-200 text-sm font-medium text-amber-900">
                        Domain aktif yang belum dipetakan ke tool
                    </div>
                    <table class="min-w-full divide-y divide-amber-200 text-sm">
                        <thead class="text-left text-xs uppercase tracking-wider text-amber-700">
                            <tr>
                                <th class="px-4 py-2">Domain</th>
                                <th class="px-4 py-2">Pengguna</th>
                                <th class="px-4 py-2 text-right">Durasi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-amber-100">
                            @foreach ($this->unmapped as $row)
                                <tr>
                                    <td class="px-4 py-2 font-mono text-xs text-amber-900">{{ $row->domain }}</td>
                                    <td class="px-4 py-2 text-amber-800">{{ $row->pengguna }}</td>
                                    <td class="px-4 py-2 text-right text-amber-800">
                                        {{ $this->formatDuration((int) $row->total_detik) }}
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                    <div class="p-3 text-xs text-amber-700">
                        Tambahkan mapping di menu <strong>Mapping Tool</strong> agar durasi ini terhitung ke tool tertentu.
                    </div>
                </div>
            @endif
        </div>
    </div>
</div>
