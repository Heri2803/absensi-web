<div>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">Jadwal Kerja</h2>
    </x-slot>

    <div class="py-8">
        <div class="max-w-5xl mx-auto sm:px-6 lg:px-8 space-y-4">

            @if (session('status'))
                <div class="rounded-md bg-green-50 border border-green-200 px-4 py-3 text-sm text-green-800">
                    {{ session('status') }}
                </div>
            @endif

            @if (session('error'))
                <div class="rounded-md bg-red-50 border border-red-200 px-4 py-3 text-sm text-red-800">
                    {{ session('error') }}
                </div>
            @endif

            <div class="rounded-md bg-blue-50 border border-blue-200 px-4 py-3 text-sm text-blue-800">
                Jadwal cabang menang atas jadwal global. Cabang tanpa jadwal khusus otomatis memakai
                jadwal global (yang kolom cabangnya kosong).
            </div>

            @if ($showForm)
                <div class="bg-white shadow sm:rounded-lg p-6">
                    <h3 class="text-lg font-medium text-gray-900 mb-4">
                        {{ $editingId ? 'Edit Jadwal' : 'Tambah Jadwal' }}
                    </h3>

                    <form wire:submit="save" class="space-y-4">
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                            <div>
                                <x-input-label for="nama" value="Nama Jadwal" />
                                <x-text-input id="nama" wire:model="nama" class="block mt-1 w-full" />
                                <x-input-error :messages="$errors->get('nama')" class="mt-2" />
                            </div>

                            <div>
                                <x-input-label for="branch_id" value="Berlaku Untuk" />
                                <select id="branch_id" wire:model="branch_id"
                                    class="block mt-1 w-full border-gray-300 focus:border-indigo-500 focus:ring-indigo-500 rounded-md shadow-sm">
                                    <option value="">Semua cabang (global)</option>
                                    @foreach ($this->branches as $branch)
                                        <option value="{{ $branch->id }}">{{ $branch->nama_cabang }}</option>
                                    @endforeach
                                </select>
                                <x-input-error :messages="$errors->get('branch_id')" class="mt-2" />
                            </div>
                        </div>

                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                            <div>
                                <x-input-label for="jam_masuk" value="Jam Masuk" />
                                <x-text-input id="jam_masuk" type="time" wire:model="jam_masuk" class="block mt-1 w-full" />
                                <x-input-error :messages="$errors->get('jam_masuk')" class="mt-2" />
                            </div>
                            <div>
                                <x-input-label for="jam_pulang" value="Jam Pulang" />
                                <x-text-input id="jam_pulang" type="time" wire:model="jam_pulang" class="block mt-1 w-full" />
                                <x-input-error :messages="$errors->get('jam_pulang')" class="mt-2" />
                            </div>
                            <div>
                                <x-input-label for="toleransi_menit" value="Toleransi Masuk (menit)" />
                                <x-text-input id="toleransi_menit" type="number" min="0" max="120"
                                    wire:model="toleransi_menit" class="block mt-1 w-full" />
                                <x-input-error :messages="$errors->get('toleransi_menit')" class="mt-2" />
                                <p class="mt-1 text-xs text-gray-500">Absen sesudah jam masuk + toleransi ini dihitung telat (potongan per jam).</p>
                            </div>
                            <div>
                                <x-input-label for="toleransi_pulang_menit" value="Toleransi Pulang (menit)" />
                                <x-text-input id="toleransi_pulang_menit" type="number" min="0" max="120"
                                    wire:model="toleransi_pulang_menit" class="block mt-1 w-full" />
                                <x-input-error :messages="$errors->get('toleransi_pulang_menit')" class="mt-2" />
                                <p class="mt-1 text-xs text-gray-500">Pulang sebelum jam pulang − toleransi ini dihitung pulang cepat (potongan per jam).</p>
                            </div>
                        </div>

                        <div>
                            <x-input-label value="Hari Kerja" />
                            <div class="mt-2 flex flex-wrap gap-3">
                                @foreach (\App\Livewire\Admin\WorkScheduleManager::HARI as $num => $label)
                                    <label class="flex items-center gap-2 text-sm text-gray-700">
                                        <input type="checkbox" value="{{ $num }}" wire:model="hari_kerja"
                                            class="rounded border-gray-300 text-indigo-600 shadow-sm focus:ring-indigo-500">
                                        {{ $label }}
                                    </label>
                                @endforeach
                            </div>
                            <x-input-error :messages="$errors->get('hari_kerja')" class="mt-2" />
                        </div>

                        <label class="flex items-center">
                            <input type="checkbox" wire:model="is_active"
                                class="rounded border-gray-300 text-indigo-600 shadow-sm focus:ring-indigo-500">
                            <span class="ms-2 text-sm text-gray-600">Jadwal aktif</span>
                        </label>

                        <div class="flex items-center gap-3 pt-2">
                            <x-primary-button>Simpan</x-primary-button>
                            <x-secondary-button type="button" wire:click="cancel">Batal</x-secondary-button>
                        </div>
                    </form>
                </div>
            @endif

            <div class="bg-white shadow sm:rounded-lg">
                <div class="p-4 flex justify-end border-b border-gray-100">
                    @unless ($showForm)
                        <x-primary-button wire:click="create" type="button">Tambah Jadwal</x-primary-button>
                    @endunless
                </div>

                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-gray-200 text-sm">
                        <thead class="bg-gray-50 text-left text-xs uppercase tracking-wider text-gray-500">
                            <tr>
                                <th class="px-4 py-3">Jadwal</th>
                                <th class="px-4 py-3">Berlaku</th>
                                <th class="px-4 py-3">Jam</th>
                                <th class="px-4 py-3">Toleransi</th>
                                <th class="px-4 py-3">Hari Kerja</th>
                                <th class="px-4 py-3">Status</th>
                                <th class="px-4 py-3 text-right">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-100">
                            @forelse ($this->schedules as $schedule)
                                <tr wire:key="schedule-{{ $schedule->id }}">
                                    <td class="px-4 py-3 font-medium text-gray-900">{{ $schedule->nama }}</td>
                                    <td class="px-4 py-3 text-gray-600">
                                        {{ $schedule->branch?->nama_cabang ?? 'Global' }}
                                    </td>
                                    <td class="px-4 py-3 text-gray-600 whitespace-nowrap">
                                        {{ substr($schedule->jam_masuk, 0, 5) }} – {{ substr($schedule->jam_pulang, 0, 5) }}
                                    </td>
                                    <td class="px-4 py-3 text-gray-600 whitespace-nowrap">
                                        {{ $schedule->toleransi_menit }}m masuk / {{ $schedule->toleransi_pulang_menit }}m pulang
                                    </td>
                                    <td class="px-4 py-3 text-gray-600">
                                        {{ collect($schedule->hari_kerja)
                                            ->map(fn ($d) => \Illuminate\Support\Str::substr(\App\Livewire\Admin\WorkScheduleManager::HARI[$d] ?? '?', 0, 3))
                                            ->implode(', ') }}
                                    </td>
                                    <td class="px-4 py-3">
                                        <span class="px-2 py-1 rounded-full text-xs font-medium
                                            {{ $schedule->is_active ? 'bg-green-100 text-green-800' : 'bg-gray-100 text-gray-600' }}">
                                            {{ $schedule->is_active ? 'Aktif' : 'Nonaktif' }}
                                        </span>
                                    </td>
                                    <td class="px-4 py-3 text-right whitespace-nowrap">
                                        <button wire:click="edit({{ $schedule->id }})"
                                            class="text-indigo-600 hover:underline">Edit</button>
                                        <button wire:click="delete({{ $schedule->id }})"
                                            wire:confirm="Hapus jadwal {{ $schedule->nama }}?"
                                            class="ms-3 text-red-600 hover:underline">Hapus</button>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="7" class="px-4 py-8 text-center text-gray-500">
                                        Belum ada jadwal kerja.
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>
