<div>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">Cuti &amp; Izin</h2>
    </x-slot>

    <div class="py-8">
        <div class="max-w-5xl mx-auto sm:px-6 lg:px-8 space-y-4">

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

            {{-- --------------------------------------------- Kartu saldo cuti --}}
            @if ($this->balance)
                <div class="bg-white shadow sm:rounded-lg p-6">
                    <div class="flex items-center justify-between mb-4">
                        <h3 class="text-lg font-medium text-gray-900">Saldo Cuti {{ $this->balance->tahun }}</h3>
                        @if ($this->balance->isLow())
                            <span class="px-2 py-1 rounded-full text-xs font-medium bg-amber-100 text-amber-800">
                                Hampir habis
                            </span>
                        @endif
                    </div>

                    <div class="grid grid-cols-2 sm:grid-cols-4 gap-4">
                        <div class="rounded-lg border border-gray-200 p-4">
                            <div class="text-xs uppercase tracking-wide text-gray-500">Jatah</div>
                            <div class="text-2xl font-semibold text-gray-900 mt-1">{{ $this->balance->total_cuti }}</div>
                        </div>
                        <div class="rounded-lg border border-gray-200 p-4">
                            <div class="text-xs uppercase tracking-wide text-gray-500">Sisa Tahun Lalu</div>
                            <div class="text-2xl font-semibold text-gray-900 mt-1">{{ $this->balance->carried_over }}</div>
                        </div>
                        <div class="rounded-lg border border-gray-200 p-4">
                            <div class="text-xs uppercase tracking-wide text-gray-500">Terpakai</div>
                            <div class="text-2xl font-semibold text-gray-900 mt-1">{{ $this->balance->terpakai }}</div>
                        </div>
                        <div class="rounded-lg border-2 {{ $this->balance->isLow() ? 'border-amber-300 bg-amber-50' : 'border-green-300 bg-green-50' }} p-4">
                            <div class="text-xs uppercase tracking-wide text-gray-600">Sisa</div>
                            <div class="text-2xl font-semibold text-gray-900 mt-1">{{ $this->balance->sisa }}</div>
                        </div>
                    </div>

                    <p class="mt-3 text-xs text-gray-500">
                        Hanya cuti tahunan yang memotong saldo. Sakit dan izin tidak.
                    </p>
                </div>
            @endif

            {{-- --------------------------------------------------------- Form --}}
            @if ($showForm)
                <div class="bg-white shadow sm:rounded-lg p-6">
                    <h3 class="text-lg font-medium text-gray-900 mb-4">Ajukan Cuti / Izin</h3>

                    <form wire:submit="save" class="space-y-4">
                        <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                            <div>
                                <x-input-label for="jenis" value="Jenis" />
                                <select id="jenis" wire:model.live="jenis"
                                    class="block mt-1 w-full border-gray-300 focus:border-indigo-500 focus:ring-indigo-500 rounded-md shadow-sm">
                                    @foreach (\App\Enums\LeaveType::cases() as $type)
                                        <option value="{{ $type->value }}">{{ $type->label() }}</option>
                                    @endforeach
                                </select>
                                <x-input-error :messages="$errors->get('jenis')" class="mt-2" />
                            </div>

                            <div>
                                <x-input-label for="tanggal_mulai" value="Tanggal Mulai" />
                                <x-text-input id="tanggal_mulai" type="date" wire:model.live="tanggal_mulai"
                                    class="block mt-1 w-full" />
                                <x-input-error :messages="$errors->get('tanggal_mulai')" class="mt-2" />
                            </div>

                            <div>
                                <x-input-label for="tanggal_selesai" value="Tanggal Selesai" />
                                <x-text-input id="tanggal_selesai" type="date" wire:model.live="tanggal_selesai"
                                    class="block mt-1 w-full" />
                                <x-input-error :messages="$errors->get('tanggal_selesai')" class="mt-2" />
                            </div>
                        </div>

                        @if ($this->suggestReserve)
                            <div class="rounded-md bg-amber-50 border border-amber-200 px-4 py-3 text-sm text-amber-800">
                                <strong>Saran:</strong> ini masih paruh pertama tahun. Pertimbangkan
                                menyisakan sebagian jatah cuti (sisa Anda
                                <strong>{{ $this->balance->sisa }} hari</strong>) untuk kebutuhan di
                                bulan-bulan akhir tahun.
                            </div>
                        @endif

                        @if ($this->previewDays !== null)
                            <div class="rounded-md bg-blue-50 border border-blue-200 px-4 py-3 text-sm text-blue-800">
                                Rentang ini berisi <strong>{{ $this->previewDays }} hari kerja</strong>
                                (akhir pekan dan hari libur sudah dikecualikan).
                                @if ($this->previewDays === 0)
                                    Pengajuan tidak bisa dikirim karena tidak ada hari kerja di dalamnya.
                                @elseif (\App\Enums\LeaveType::from($jenis)->deductsBalance() && $this->balance)
                                    Saldo akan berkurang menjadi
                                    <strong>{{ max(0, $this->balance->sisa - $this->previewDays) }}</strong> hari.
                                @endif
                            </div>
                        @endif

                        <div>
                            <x-input-label for="alasan" value="Alasan" />
                            <textarea id="alasan" wire:model="alasan" rows="3"
                                class="block mt-1 w-full border-gray-300 focus:border-indigo-500 focus:ring-indigo-500 rounded-md shadow-sm"></textarea>
                            <x-input-error :messages="$errors->get('alasan')" class="mt-2" />
                        </div>

                        <div>
                            @php $lampiranWajib = \App\Enums\LeaveType::tryFrom($jenis)?->requiresAttachment() ?? false; @endphp
                            <x-input-label for="lampiran"
                                :value="$lampiranWajib
                                    ? 'Surat dokter (wajib — JPG, PNG, PDF maks 4 MB)'
                                    : 'Lampiran (opsional — JPG, PNG, PDF maks 4 MB)'" />
                            <input id="lampiran" type="file" wire:model="lampiran"
                                class="block mt-1 w-full text-sm text-gray-600 file:mr-3 file:py-2 file:px-4 file:rounded-md file:border-0 file:bg-gray-100 file:text-sm file:font-medium hover:file:bg-gray-200">
                            <div wire:loading wire:target="lampiran" class="mt-1 text-xs text-gray-500">Mengunggah…</div>

                            {{-- Pratinjau gambar setelah dipilih (M15) --}}
                            @if ($lampiran && $lampiran->isPreviewable())
                                <div class="mt-3">
                                    <div class="text-xs text-gray-500 mb-1">Pratinjau:</div>
                                    <img src="{{ $lampiran->temporaryUrl() }}" alt="Pratinjau lampiran"
                                        class="max-h-48 rounded-md border border-gray-200 object-contain">
                                </div>
                            @elseif ($lampiran)
                                <p class="mt-2 text-xs text-gray-600">Berkas terpilih: {{ $lampiran->getClientOriginalName() }}</p>
                            @endif

                            @if (\App\Enums\LeaveType::from($jenis)->requiresAttachment())
                                <p class="mt-1 text-xs text-amber-700">
                                    Pengajuan sakit sebaiknya disertai surat dokter.
                                </p>
                            @endif
                            <x-input-error :messages="$errors->get('lampiran')" class="mt-2" />
                        </div>

                        <div class="flex items-center gap-3 pt-2">
                            <x-primary-button wire:loading.attr="disabled">Kirim Pengajuan</x-primary-button>
                            <x-secondary-button type="button" wire:click="cancelForm">Batal</x-secondary-button>
                        </div>
                    </form>
                </div>
            @endif

            {{-- ----------------------------------------------- Daftar riwayat --}}
            <div class="bg-white shadow sm:rounded-lg">
                <div class="p-4 flex items-center justify-between border-b border-gray-100">
                    <h3 class="font-medium text-gray-900">Pengajuan Saya</h3>
                    @unless ($showForm)
                        <x-primary-button wire:click="create" type="button">Ajukan Cuti / Izin</x-primary-button>
                    @endunless
                </div>

                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-gray-200 text-sm">
                        <thead class="bg-gray-50 text-left text-xs uppercase tracking-wider text-gray-500">
                            <tr>
                                <th class="px-4 py-3">Jenis</th>
                                <th class="px-4 py-3">Tanggal</th>
                                <th class="px-4 py-3">Hari</th>
                                <th class="px-4 py-3">Alasan</th>
                                <th class="px-4 py-3">Status</th>
                                <th class="px-4 py-3 text-right">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-100">
                            @forelse ($this->requests as $req)
                                <tr wire:key="leave-{{ $req->id }}">
                                    <td class="px-4 py-3 text-gray-900">{{ $req->jenis->label() }}</td>
                                    <td class="px-4 py-3 text-gray-600 whitespace-nowrap">
                                        {{ $req->tanggal_mulai->translatedFormat('d M Y') }}
                                        @if (! $req->tanggal_mulai->isSameDay($req->tanggal_selesai))
                                            <br>s/d {{ $req->tanggal_selesai->translatedFormat('d M Y') }}
                                        @endif
                                    </td>
                                    <td class="px-4 py-3 text-gray-600">{{ $req->total_hari }}</td>
                                    <td class="px-4 py-3 text-gray-600">
                                        {{ Str::limit($req->alasan, 60) }}
                                        @if ($req->lampiran_path)
                                            <a href="{{ route('leave.attachment', $req) }}" target="_blank"
                                                class="block text-xs text-indigo-600 hover:underline mt-1">lihat lampiran</a>
                                        @endif
                                    </td>
                                    <td class="px-4 py-3">
                                        <span class="px-2 py-1 rounded-full text-xs font-medium whitespace-nowrap {{ $req->status->badgeClasses() }}">
                                            {{ $req->status->label() }}
                                        </span>
                                        @if ($req->status === \App\Enums\RequestStatus::Rejected && $req->rejection_reason)
                                            <div class="text-xs text-red-600 mt-1">{{ $req->rejection_reason }}</div>
                                        @endif
                                        @if ($req->approver)
                                            <div class="text-xs text-gray-400 mt-1">oleh {{ $req->approver->name }}</div>
                                        @endif
                                    </td>
                                    <td class="px-4 py-3 text-right">
                                        @can('cancel', $req)
                                            <button wire:click="cancelRequest({{ $req->id }})"
                                                wire:confirm="Batalkan pengajuan ini?"
                                                class="text-red-600 hover:underline">Batalkan</button>
                                        @else
                                            <span class="text-gray-300">—</span>
                                        @endcan
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="6" class="px-4 py-8 text-center text-gray-500">
                                        Belum ada pengajuan.
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

                <div class="p-4">{{ $this->requests->links() }}</div>
            </div>
        </div>
    </div>
</div>
