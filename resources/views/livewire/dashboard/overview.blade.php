<div>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">Dashboard</h2>
    </x-slot>

    <div class="py-4 sm:py-8">
        <div class="max-w-7xl mx-auto px-3 sm:px-6 lg:px-8 space-y-6">

            <div class="bg-white shadow sm:rounded-lg p-5 sm:p-6">
                <div class="text-sm text-gray-500">{{ now()->translatedFormat('l, d F Y') }}</div>
                <div class="text-lg font-medium text-gray-900 mt-1">
                    Halo, {{ auth()->user()->name }}
                </div>
            </div>

            {{-- ====================================================== KARYAWAN --}}
            {{-- Hanya untuk akun yang benar-benar karyawan (punya view-own-attendance).
                 Super Admin adalah akun sistem — tidak absen/cuti sendiri. --}}
            @can('view-own-attendance')
            <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                <div class="bg-white shadow sm:rounded-lg p-5">
                    <div class="text-xs uppercase tracking-wide text-gray-500">Absensi Hari Ini</div>
                    @if ($this->myAttendanceToday)
                        <div class="mt-2">
                            <span class="px-2 py-1 rounded-full text-xs font-medium {{ $this->myAttendanceToday->status->badgeClasses() }}">
                                {{ $this->myAttendanceToday->status->label() }}
                            </span>
                        </div>
                        <div class="mt-2 text-sm text-gray-600">
                            Masuk {{ $this->myAttendanceToday->waktu_in?->format('H:i') ?? '—' }}
                            &middot; Pulang {{ $this->myAttendanceToday->waktu_out?->format('H:i') ?? '—' }}
                        </div>
                    @else
                        <div class="mt-2 text-sm text-gray-500">Belum absen hari ini.</div>
                        <a href="{{ route('attendance.index') }}" wire:navigate
                            class="inline-block mt-2 text-sm text-orange-600 font-semibold hover:underline">Absen sekarang →</a>
                    @endif
                </div>

                <div class="bg-white shadow sm:rounded-lg p-5">
                    <div class="text-xs uppercase tracking-wide text-gray-500">Saldo Cuti</div>
                    <div class="mt-2 text-3xl font-semibold text-gray-900">
                        {{ $this->myBalance?->sisa ?? '—' }}
                        <span class="text-base font-normal text-gray-400">hari</span>
                    </div>
                    <a href="{{ route('leave.index') }}" wire:navigate
                        class="inline-block mt-1 text-sm text-orange-600 font-semibold hover:underline">Ajukan cuti →</a>
                </div>

                <div class="bg-white shadow sm:rounded-lg p-5">
                    <div class="text-xs uppercase tracking-wide text-gray-500">Pengajuan Saya</div>
                    <div class="mt-2 text-3xl font-semibold text-gray-900">
                        {{ $this->myPendingRequests }}
                        <span class="text-base font-normal text-gray-400">menunggu</span>
                    </div>
                    <div class="mt-1 text-xs text-gray-400">Cuti & pengajuan khusus yang belum diproses</div>
                </div>
            </div>
            @endcan

            {{-- ==================================================== MANAGERIAL --}}
            @if ($this->isManagerial)
                <div class="border-t border-gray-200 pt-6">
                    <h3 class="text-sm font-semibold text-gray-500 uppercase tracking-wide mb-3">
                        Ringkasan Tim
                    </h3>

                    {{-- Absensi hari ini --}}
                    <div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-6 gap-3">
                        @php
                            $labels = [
                                'hadir' => 'Tepat Waktu', 'telat' => 'Telat', 'pulang_cepat' => 'Pulang Cepat',
                                'izin' => 'Izin', 'cuti' => 'Cuti', 'belum_absen' => 'Belum Absen',
                            ];
                        @endphp
                        @foreach ($labels as $key => $label)
                            <div class="bg-white shadow sm:rounded-lg p-4">
                                <div class="text-xs text-gray-500">{{ $label }}</div>
                                <div class="text-2xl font-semibold text-gray-900 mt-1">
                                    {{ $this->todayBreakdown[$key] ?? 0 }}
                                </div>
                            </div>
                        @endforeach
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-3 gap-4 mt-4">
                        <a href="{{ route('approval.index') }}" wire:navigate
                            class="bg-white shadow sm:rounded-lg p-5 hover:bg-gray-50 transition">
                            <div class="text-xs uppercase tracking-wide text-gray-500">Persetujuan Menunggu</div>
                            <div class="mt-2 text-3xl font-semibold {{ $this->pendingApprovals > 0 ? 'text-amber-600' : 'text-gray-900' }}">
                                {{ $this->pendingApprovals }}
                            </div>
                        </a>

                        <a href="{{ route('attendance.history') }}" wire:navigate
                            class="bg-white shadow sm:rounded-lg p-5 hover:bg-gray-50 transition">
                            <div class="text-xs uppercase tracking-wide text-gray-500">Ditandai Hari Ini</div>
                            <div class="mt-2 text-3xl font-semibold {{ $this->flaggedToday > 0 ? 'text-red-600' : 'text-gray-900' }}">
                                {{ $this->flaggedToday }}
                            </div>
                            <div class="mt-1 text-xs text-gray-400">Anomali GPS untuk ditinjau</div>
                        </a>

                        @can('view-all-attendance')
                            <div class="bg-white shadow sm:rounded-lg p-5">
                                <div class="text-xs uppercase tracking-wide text-gray-500">Notifikasi Aktif</div>
                                <div class="mt-2 text-3xl font-semibold text-gray-900">
                                    {{ $this->pushStatus['aktif'] }}
                                    <span class="text-base font-normal text-gray-400">/ {{ $this->pushStatus['aktif'] + $this->pushStatus['belum'] }}</span>
                                </div>
                                <div class="mt-1 text-xs text-gray-400">Karyawan yang sudah aktifkan push</div>
                            </div>
                        @endcan
                    </div>

                    {{-- Karyawan belum aktifkan push --}}
                    @can('view-all-attendance')
                        @if ($this->usersWithoutPush->isNotEmpty())
                            <div class="mt-4 bg-white shadow sm:rounded-lg p-5">
                                <div class="text-sm font-medium text-gray-900 mb-2">
                                    Belum mengaktifkan notifikasi ({{ $this->pushStatus['belum'] }})
                                </div>
                                <div class="flex flex-wrap gap-2">
                                    @foreach ($this->usersWithoutPush as $u)
                                        <span class="px-2 py-1 rounded-md bg-gray-100 text-gray-700 text-xs">
                                            {{ $u->name }}
                                        </span>
                                    @endforeach
                                    @if ($this->pushStatus['belum'] > $this->usersWithoutPush->count())
                                        <span class="px-2 py-1 text-gray-400 text-xs">
                                            +{{ $this->pushStatus['belum'] - $this->usersWithoutPush->count() }} lainnya
                                        </span>
                                    @endif
                                </div>
                            </div>
                        @endif
                    @endcan
                </div>
            @endif
        </div>
    </div>
</div>
