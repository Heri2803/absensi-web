<div>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">
            Persetujuan Cuti &amp; Izin
            @if ($this->pendingCount > 0)
                <span class="ms-2 px-2 py-1 rounded-full text-xs font-medium bg-amber-100 text-amber-800">
                    {{ $this->pendingCount }} menunggu
                </span>
            @endif
        </h2>
    </x-slot>

    <div class="py-4 sm:py-8">
        <div class="max-w-6xl mx-auto px-3 sm:px-6 lg:px-8 space-y-4">

            @if (session('status'))
                <div class="rounded-md bg-green-50 border border-green-200 px-4 py-3 text-sm text-green-800">
                    {{ session('status') }}
                </div>
            @endif

            @if ($errorMessage)
                <div class="rounded-md bg-red-50 border border-red-200 px-4 py-3 text-sm text-red-800">
                    {{ $errorMessage }}
                </div>
            @endif

            <div class="bg-white shadow sm:rounded-lg p-4">
                <x-input-label for="statusFilter" value="Status" />
                <select id="statusFilter" wire:model.live="statusFilter"
                    class="mt-1 border-gray-300 focus:border-indigo-500 focus:ring-indigo-500 rounded-md shadow-sm text-sm">
                    <option value="">Semua</option>
                    @foreach (\App\Enums\RequestStatus::cases() as $status)
                        <option value="{{ $status->value }}">{{ $status->label() }}</option>
                    @endforeach
                </select>
            </div>

            <div class="space-y-3">
                @forelse ($this->requests as $req)
                    <div wire:key="approval-{{ $req->id }}" class="bg-white shadow sm:rounded-lg p-5">
                        <div class="flex flex-wrap items-start justify-between gap-3">
                            <div>
                                <div class="font-medium text-gray-900">
                                    {{ $req->user->name }}
                                    <span class="text-gray-400 font-normal">{{ $req->user->jabatan }}</span>
                                </div>
                                <div class="text-sm text-gray-600 mt-1">
                                    {{ $req->jenis->label() }} &middot;
                                    {{ $req->tanggal_mulai->translatedFormat('d M Y') }}
                                    @if (! $req->tanggal_mulai->isSameDay($req->tanggal_selesai))
                                        – {{ $req->tanggal_selesai->translatedFormat('d M Y') }}
                                    @endif
                                    &middot; <strong>{{ $req->total_hari }} hari kerja</strong>
                                </div>
                            </div>

                            <span class="px-2 py-1 rounded-full text-xs font-medium whitespace-nowrap {{ $req->status->badgeClasses() }}">
                                {{ $req->status->label() }}
                            </span>
                        </div>

                        <p class="mt-3 text-sm text-gray-700">{{ $req->alasan }}</p>

                        @if ($req->lampiran_path)
                            <a href="{{ route('leave.attachment', $req) }}" target="_blank"
                                class="inline-block mt-2 text-sm text-indigo-600 hover:underline">Lihat lampiran</a>
                        @endif

                        @if ($req->jenis->deductsBalance())
                            @php $bal = $req->user->leaveBalanceFor($req->tanggal_mulai->year); @endphp
                            @if ($bal)
                                <div class="mt-3 text-xs text-gray-500">
                                    Saldo {{ $bal->tahun }}: sisa {{ $bal->sisa }} hari dari {{ $bal->hak() }} hari.
                                    @if ($req->status === \App\Enums\RequestStatus::Pending && $bal->sisa < $req->total_hari)
                                        <span class="text-red-600 font-medium">
                                            Tidak mencukupi untuk pengajuan ini.
                                        </span>
                                    @endif
                                </div>
                            @endif
                        @endif

                        @if ($req->status === \App\Enums\RequestStatus::Rejected && $req->rejection_reason)
                            <div class="mt-3 rounded-md bg-red-50 border border-red-200 px-3 py-2 text-xs text-red-800">
                                Alasan penolakan: {{ $req->rejection_reason }}
                            </div>
                        @endif

                        @if ($req->approver)
                            <div class="mt-2 text-xs text-gray-400">
                                Diproses {{ $req->approver->name }}
                                {{ $req->approved_at?->translatedFormat('d M Y H:i') }}
                            </div>
                        @endif

                        {{-- ------------------------------------------- Aksi --}}
                        @if ($rejectingId === $req->id)
                            <div class="mt-4 border-t border-gray-100 pt-4">
                                <x-input-label for="reason-{{ $req->id }}" value="Alasan penolakan" />
                                <textarea id="reason-{{ $req->id }}" wire:model="rejectionReason" rows="2"
                                    class="block mt-1 w-full border-gray-300 focus:border-indigo-500 focus:ring-indigo-500 rounded-md shadow-sm text-sm"></textarea>
                                <x-input-error :messages="$errors->get('rejectionReason')" class="mt-2" />

                                <div class="mt-3 flex gap-2">
                                    <button wire:click="confirmReject"
                                        class="px-4 py-2 bg-red-600 text-white text-sm font-medium rounded-md hover:bg-red-700">
                                        Konfirmasi Tolak
                                    </button>
                                    <x-secondary-button wire:click="cancelReject">Batal</x-secondary-button>
                                </div>
                            </div>
                        @else
                            <div class="mt-4 grid grid-cols-2 sm:flex sm:flex-wrap gap-2">
                                @can('approve', $req)
                                    <button wire:click="approve({{ $req->id }})"
                                        wire:confirm="Setujui pengajuan {{ $req->user->name }}?"
                                        class="px-4 py-2.5 bg-green-600 text-white text-sm font-semibold rounded-md hover:bg-green-700 text-center">
                                        Setujui
                                    </button>
                                    <button wire:click="startReject({{ $req->id }})"
                                        class="px-4 py-2.5 bg-white border border-red-300 text-red-700 text-sm font-semibold rounded-md hover:bg-red-50 text-center">
                                        Tolak
                                    </button>
                                @endcan

                                @can('revoke', $req)
                                    <button wire:click="revoke({{ $req->id }})"
                                        wire:confirm="Tarik persetujuan ini? Saldo cuti akan dikembalikan."
                                        class="px-4 py-2 bg-white border border-gray-300 text-gray-700 text-sm font-medium rounded-md hover:bg-gray-50">
                                        Tarik Persetujuan
                                    </button>
                                @endcan
                            </div>
                        @endif
                    </div>
                @empty
                    <div class="bg-white shadow sm:rounded-lg p-8 text-center text-gray-500">
                        Tidak ada pengajuan pada filter ini.
                    </div>
                @endforelse
            </div>

            <div>{{ $this->requests->links() }}</div>
        </div>
    </div>
</div>
