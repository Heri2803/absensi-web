<div>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">Riwayat Absensi</h2>
    </x-slot>

    <div class="py-4 sm:py-8">
        <div class="max-w-7xl mx-auto px-3 sm:px-6 lg:px-8 space-y-4">

            {{-- ------------------------------------------------------ Filter --}}
            <div class="bg-white shadow sm:rounded-lg p-4 grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-3 items-end">
                <div>
                    <x-input-label for="bulan" value="Bulan" />
                    <select id="bulan" wire:model.live="bulan"
                        class="mt-1 w-full border-gray-300 focus:border-orange-500 focus:ring-orange-500 rounded-md shadow-sm text-sm">
                        @foreach (range(1, 12) as $m)
                            <option value="{{ $m }}">
                                {{ \Carbon\Carbon::create(null, $m, 1)->translatedFormat('F') }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <x-input-label for="tahun" value="Tahun" />
                    <select id="tahun" wire:model.live="tahun"
                        class="mt-1 w-full border-gray-300 focus:border-orange-500 focus:ring-orange-500 rounded-md shadow-sm text-sm">
                        @foreach ($this->availableYears as $y)
                            <option value="{{ $y }}">{{ $y }}</option>
                        @endforeach
                    </select>
                </div>

                @if ($this->selectableUsers->isNotEmpty())
                    <div>
                        <x-input-label for="userFilter" value="Karyawan" />
                        <select id="userFilter" wire:model.live="userFilter"
                            class="mt-1 w-full border-gray-300 focus:border-orange-500 focus:ring-orange-500 rounded-md shadow-sm text-sm">
                            <option value="">Semua</option>
                            @foreach ($this->selectableUsers as $u)
                                <option value="{{ $u->id }}">{{ $u->name }}</option>
                            @endforeach
                        </select>
                    </div>
                @endif

                <div>
                    <x-input-label for="statusFilter" value="Status" />
                    <select id="statusFilter" wire:model.live="statusFilter"
                        class="mt-1 w-full border-gray-300 focus:border-orange-500 focus:ring-orange-500 rounded-md shadow-sm text-sm">
                        <option value="">Semua</option>
                        @foreach (\App\Enums\AttendanceStatus::cases() as $status)
                            <option value="{{ $status->value }}">{{ $status->label() }}</option>
                        @endforeach
                    </select>
                </div>

                <div class="flex items-center pb-2">
                    <label for="onlyFlagged" class="inline-flex items-center cursor-pointer">
                        <input id="onlyFlagged" type="checkbox" wire:model.live="onlyFlagged"
                            class="rounded border-gray-300 text-orange-600 shadow-sm focus:ring-orange-500">
                        <span class="ms-2 text-sm text-gray-600 font-medium">Hanya Ditandai (Flagged)</span>
                    </label>
                </div>
            </div>

            {{-- ---------------------------------------------------- Ringkasan --}}
            <div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-6 gap-2 sm:gap-3">
                @foreach (\App\Enums\AttendanceStatus::cases() as $status)
                    <div class="bg-white shadow sm:rounded-lg p-3 sm:p-4">
                        <div class="text-xs text-gray-500 truncate">{{ $status->label() }}</div>
                        <div class="text-xl sm:text-2xl font-semibold text-gray-900 mt-1">
                            {{ $this->summary[$status->value] }}
                        </div>
                    </div>
                @endforeach
            </div>

            {{-- -------------------------------------------------------- Tabel & Mobile Cards --}}
            <div class="bg-white shadow sm:rounded-lg overflow-hidden">
                {{-- Tampilan Desktop (sm:block) --}}
                <div class="hidden sm:block overflow-x-auto">
                    <table class="min-w-full divide-y divide-gray-200 text-sm">
                        <thead class="bg-gray-50 text-left text-xs uppercase tracking-wider text-gray-500">
                            <tr>
                                <th class="px-4 py-3">Tanggal</th>
                                @if ($this->selectableUsers->isNotEmpty())
                                    <th class="px-4 py-3">Karyawan</th>
                                @endif
                                <th class="px-4 py-3">Jenis</th>
                                <th class="px-4 py-3">Lokasi</th>
                                <th class="px-4 py-3">Masuk</th>
                                <th class="px-4 py-3">Pulang</th>
                                <th class="px-4 py-3">Durasi</th>
                                <th class="px-4 py-3">Status</th>
                                <th class="px-4 py-3">Foto</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-100">
                            @forelse ($this->records as $row)
                                <tr wire:key="att-{{ $row->id }}" class="{{ $row->is_flagged ? 'bg-amber-50' : '' }}">
                                    <td class="px-4 py-3 whitespace-nowrap text-gray-900">
                                        {{ $row->tanggal->translatedFormat('d M Y') }}
                                        <div class="text-xs text-gray-400">
                                            {{ $row->tanggal->translatedFormat('l') }}
                                        </div>
                                    </td>

                                    @if ($this->selectableUsers->isNotEmpty())
                                        <td class="px-4 py-3 text-gray-700">{{ $row->user->name }}</td>
                                    @endif

                                    <td class="px-4 py-3 text-gray-600">{{ $row->type->label() }}</td>

                                    <td class="px-4 py-3 text-gray-600">
                                        {{ $row->branch?->nama_cabang ?? '—' }}
                                        @if ($row->distance_in_meter !== null)
                                            <div class="text-xs text-gray-400">{{ $row->distance_in_meter }} m dari titik</div>
                                        @endif
                                    </td>

                                    <td class="px-4 py-3 whitespace-nowrap">
                                        {{ $row->waktu_in?->format('H:i') ?? '—' }}
                                        @if ($row->late_minutes > 0)
                                            <div class="text-xs text-amber-600">+{{ \App\Models\Attendance::formatMinutes($row->late_minutes) }}</div>
                                        @endif
                                        @if ($row->ip_in)
                                            <div class="text-xs text-gray-400" title="IP Masuk: {{ $row->ip_in }}">IP: {{ $row->ip_in }}</div>
                                        @endif
                                    </td>

                                    <td class="px-4 py-3 whitespace-nowrap">
                                        {{ $row->waktu_out?->format('H:i') ?? '—' }}
                                        @if ($row->early_leave_minutes > 0)
                                            <div class="text-xs text-amber-600">-{{ \App\Models\Attendance::formatMinutes($row->early_leave_minutes) }}</div>
                                        @endif
                                        @if ($row->ip_out)
                                            <div class="text-xs text-gray-400" title="IP Pulang: {{ $row->ip_out }}">IP: {{ $row->ip_out }}</div>
                                        @endif
                                    </td>

                                    <td class="px-4 py-3 text-gray-600 whitespace-nowrap">
                                        {{ $row->workDuration() ?? '—' }}
                                    </td>

                                    <td class="px-4 py-3">
                                        <span class="px-2 py-1 rounded-full text-xs font-medium whitespace-nowrap {{ $row->status->badgeClasses() }}">
                                            {{ $row->status->label() }}
                                        </span>
                                        @if ($row->is_flagged)
                                            <div class="text-xs text-amber-700 mt-1" title="{{ $row->flag_reason }}">
                                                ditandai
                                            </div>
                                        @endif
                                    </td>

                                    <td class="px-4 py-3 whitespace-nowrap">
                                        @if ($row->foto_in_path)
                                            <a href="{{ route('attendance.photo', ['attendance' => $row->id, 'kind' => 'in']) }}"
                                                target="_blank" class="text-orange-600 hover:underline">masuk</a>
                                        @endif
                                        @if ($row->foto_out_path)
                                            <a href="{{ route('attendance.photo', ['attendance' => $row->id, 'kind' => 'out']) }}"
                                                target="_blank" class="ms-2 text-orange-600 hover:underline">pulang</a>
                                        @endif
                                        @if (! $row->foto_in_path && ! $row->foto_out_path)
                                            <span class="text-gray-400">—</span>
                                        @endif
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="9" class="px-4 py-8 text-center text-gray-500">
                                        Tidak ada data absensi pada periode ini.
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

                {{-- Tampilan Kartu Mobile (< sm) --}}
                <div class="block sm:hidden divide-y divide-gray-100">
                    @forelse ($this->records as $row)
                        <div wire:key="att-mob-{{ $row->id }}" class="p-4 space-y-2 {{ $row->is_flagged ? 'bg-amber-50' : '' }}">
                            <div class="flex items-center justify-between">
                                <div>
                                    <div class="font-semibold text-gray-900">{{ $row->tanggal->translatedFormat('d M Y') }}</div>
                                    @if ($this->selectableUsers->isNotEmpty())
                                        <div class="text-xs text-gray-600 font-medium">{{ $row->user->name }}</div>
                                    @endif
                                </div>
                                <span class="px-2.5 py-1 rounded-full text-xs font-medium {{ $row->status->badgeClasses() }}">
                                    {{ $row->status->label() }}
                                </span>
                            </div>
                            <div class="grid grid-cols-2 text-xs text-gray-600 gap-1.5 pt-1 bg-gray-50/50 p-2.5 rounded-md border border-gray-100">
                                <div><span class="text-gray-400">Masuk:</span> <strong>{{ $row->waktu_in?->format('H:i') ?? '—' }}</strong> {{ $row->late_minutes > 0 ? '(+'.\App\Models\Attendance::formatMinutes($row->late_minutes).')' : '' }}</div>
                                <div><span class="text-gray-400">Pulang:</span> <strong>{{ $row->waktu_out?->format('H:i') ?? '—' }}</strong> {{ $row->early_leave_minutes > 0 ? '(-'.\App\Models\Attendance::formatMinutes($row->early_leave_minutes).')' : '' }}</div>
                                <div><span class="text-gray-400">Jenis:</span> {{ $row->type->label() }}</div>
                                <div><span class="text-gray-400">Durasi:</span> {{ $row->workDuration() ?? '—' }}</div>
                                @if ($row->ip_in || $row->ip_out)
                                    <div class="col-span-2 text-gray-400 text-[11px]">IP: {{ $row->ip_in ?? '-' }} / {{ $row->ip_out ?? '-' }}</div>
                                @endif
                                <div class="col-span-2 flex items-center gap-3 pt-0.5">
                                    <span class="text-gray-400">Foto:</span>
                                    @if ($row->foto_in_path)
                                        <a href="{{ route('attendance.photo', ['attendance' => $row->id, 'kind' => 'in']) }}"
                                            target="_blank" class="text-orange-600 hover:underline font-medium">masuk</a>
                                    @endif
                                    @if ($row->foto_out_path)
                                        <a href="{{ route('attendance.photo', ['attendance' => $row->id, 'kind' => 'out']) }}"
                                            target="_blank" class="text-orange-600 hover:underline font-medium">pulang</a>
                                    @endif
                                    @if (! $row->foto_in_path && ! $row->foto_out_path)
                                        <span class="text-gray-400">—</span>
                                    @endif
                                </div>
                            </div>
                            @if ($row->is_flagged)
                                <div class="text-xs text-amber-700 bg-amber-100/70 p-2 rounded">
                                    ⚠️ <strong>Ditandai:</strong> {{ $row->flag_reason }}
                                </div>
                            @endif
                        </div>
                    @empty
                        <div class="p-6 text-center text-sm text-gray-500">Tidak ada data absensi pada periode ini.</div>
                    @endforelse
                </div>

                <div class="p-4">
                    {{ $this->records->links() }}
                </div>
            </div>
        </div>
    </div>
</div>
