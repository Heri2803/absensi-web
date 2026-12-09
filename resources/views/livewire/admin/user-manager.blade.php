<div>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">Manajemen Karyawan</h2>
    </x-slot>

    <div class="py-8">
        <div class="max-w-6xl mx-auto sm:px-6 lg:px-8 space-y-4">

            @if (session('status'))
                <div class="rounded-md bg-green-50 border border-green-200 px-4 py-3 text-sm text-green-800">
                    {{ session('status') }}
                </div>
            @endif

            {{-- Password akun baru tampil sekali di sini --}}
            @if ($generatedPassword)
                <div class="rounded-md bg-amber-50 border border-amber-200 p-4"
                    x-data="{ copied: false, pw: @js($generatedPassword) }">
                    <div class="text-sm font-medium text-amber-900">
                        Password untuk akun baru — salin dan serahkan ke karyawan. Tidak ditampilkan lagi.
                    </div>
                    <div class="mt-2 flex items-center gap-2">
                        <code class="flex-1 bg-white border border-amber-300 rounded px-3 py-2 text-sm">{{ $generatedPassword }}</code>
                        <button type="button"
                            x-on:click="navigator.clipboard.writeText(pw); copied = true; setTimeout(() => copied = false, 2000)"
                            class="px-3 py-2 bg-amber-600 text-white text-sm rounded-md hover:bg-amber-700">
                            <span x-show="!copied">Salin</span>
                            <span x-show="copied" x-cloak>Tersalin!</span>
                        </button>
                    </div>
                </div>
            @endif

            @if ($showForm)
                <div class="bg-white shadow sm:rounded-lg p-6">
                    <h3 class="text-lg font-medium text-gray-900 mb-4">
                        {{ $editingId ? 'Edit Karyawan' : 'Tambah Karyawan' }}
                    </h3>

                    <form wire:submit="save" class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div>
                            <x-input-label for="name" value="Nama Lengkap" />
                            <x-text-input id="name" wire:model="name" class="block mt-1 w-full" />
                            <x-input-error :messages="$errors->get('name')" class="mt-2" />
                        </div>

                        <div>
                            <x-input-label for="email" value="Email" />
                            <x-text-input id="email" type="email" wire:model="email" class="block mt-1 w-full" />
                            <x-input-error :messages="$errors->get('email')" class="mt-2" />
                        </div>

                        <div>
                            <x-input-label for="nip" value="NIP (otomatis)" />
                            <x-text-input id="nip" type="text"
                                :value="$editingId ? $nip : 'Dibuat otomatis saat disimpan (URB-…)'"
                                class="block mt-1 w-full bg-gray-100 text-gray-500 cursor-not-allowed"
                                readonly />
                            <p class="mt-1 text-xs text-gray-500">Format URB-&lt;kode role&gt;-urutan. Tidak bisa diubah manual.</p>
                        </div>

                        <div>
                            <x-input-label for="jabatan" value="Jabatan" />
                            <x-text-input id="jabatan" wire:model="jabatan" class="block mt-1 w-full" />
                            <x-input-error :messages="$errors->get('jabatan')" class="mt-2" />
                        </div>

                        <div>
                            <x-input-label for="role" value="Role" />
                            <select id="role" wire:model="role"
                                class="block mt-1 w-full border-gray-300 focus:border-indigo-500 focus:ring-indigo-500 rounded-md shadow-sm">
                                <option value="">— pilih role —</option>
                                @foreach ($this->roles as $r)
                                    <option value="{{ $r }}">{{ $r }}</option>
                                @endforeach
                            </select>
                            <x-input-error :messages="$errors->get('role')" class="mt-2" />
                        </div>

                        <div>
                            <x-input-label for="branch_id" value="Cabang" />
                            <select id="branch_id" wire:model="branch_id"
                                class="block mt-1 w-full border-gray-300 focus:border-indigo-500 focus:ring-indigo-500 rounded-md shadow-sm">
                                <option value="">— tanpa cabang —</option>
                                @foreach ($this->branches as $b)
                                    <option value="{{ $b->id }}">{{ $b->nama_cabang }}</option>
                                @endforeach
                            </select>
                            <x-input-error :messages="$errors->get('branch_id')" class="mt-2" />
                        </div>

                        <div>
                            <x-input-label for="supervisor_id" value="Atasan Langsung" />
                            <select id="supervisor_id" wire:model="supervisor_id"
                                class="block mt-1 w-full border-gray-300 focus:border-indigo-500 focus:ring-indigo-500 rounded-md shadow-sm">
                                <option value="">— tanpa atasan —</option>
                                @foreach ($this->supervisors as $s)
                                    <option value="{{ $s->id }}">{{ $s->name }} ({{ $s->jabatan }})</option>
                                @endforeach
                            </select>
                            <x-input-error :messages="$errors->get('supervisor_id')" class="mt-2" />
                        </div>

                        <div>
                            <x-input-label for="joined_at" value="Tanggal Mulai Kerja" />
                            <x-text-input id="joined_at" type="date" wire:model.live="joined_at" class="block mt-1 w-full" />
                            <x-input-error :messages="$errors->get('joined_at')" class="mt-2" />
                            <p class="mt-1 text-xs text-gray-500">
                                Jatah cuti dihitung dari sini: baru dapat setelah genap 1 tahun,
                                lalu prorata sisa bulan di tahun itu.
                            </p>
                        </div>

                        <div>
                            <x-input-label for="total_cuti" value="Jatah Cuti Tahun Ini (otomatis)" />
                            <x-text-input id="total_cuti" type="number"
                                wire:model="total_cuti"
                                class="block mt-1 w-full bg-gray-100 text-gray-500 cursor-not-allowed"
                                readonly />
                            <p class="mt-1 text-xs text-gray-500">
                                Dihitung otomatis dari tanggal masuk. Tidak bisa diubah manual.
                            </p>
                        </div>

                        <div>
                            <x-input-label for="gaji_pokok" value="Gaji Pokok Bulanan (Rp)" />
                            <x-rupiah-input id="gaji_pokok" wire:model="gaji_pokok" class="block mt-1 w-full" />
                            <x-input-error :messages="$errors->get('gaji_pokok')" class="mt-2" />
                            <p class="mt-1 text-xs text-gray-500">Gaji pokok penuh (basis 26 hari kerja). Diprorata otomatis sesuai kehadiran.</p>
                        </div>

                        <div>
                            <x-input-label for="phone" value="No. HP (opsional)" />
                            <x-text-input id="phone" wire:model="phone" class="block mt-1 w-full" />
                            <x-input-error :messages="$errors->get('phone')" class="mt-2" />
                        </div>

                        <div>
                            <x-input-label for="password"
                                :value="$editingId ? 'Password Baru (kosongkan bila tidak diubah)' : 'Password (kosongkan = dibuatkan otomatis)'" />
                            <x-text-input id="password" type="text" wire:model="password" class="block mt-1 w-full"
                                placeholder="{{ $editingId ? '••••••••' : 'minimal 8 karakter' }}" />
                            <x-input-error :messages="$errors->get('password')" class="mt-2" />
                        </div>

                        <div>
                            <x-input-label for="bank_code" value="Bank (untuk export gaji KOPRA)" />
                            <select id="bank_code" wire:model="bank_code"
                                class="block mt-1 w-full border-gray-300 focus:border-orange-500 focus:ring-orange-500 rounded-md shadow-sm text-sm">
                                <option value="">— pilih bank —</option>
                                @foreach (collect(config('kopra_banks', []))->sort() as $code => $nama)
                                    <option value="{{ $code }}">{{ $nama }}</option>
                                @endforeach
                            </select>
                            <x-input-error :messages="$errors->get('bank_code')" class="mt-2" />
                        </div>

                        <div>
                            <x-input-label for="bank_account_no" value="No. Rekening" />
                            <x-text-input id="bank_account_no" wire:model="bank_account_no" class="block mt-1 w-full"
                                placeholder="Numerik saja" />
                            <x-input-error :messages="$errors->get('bank_account_no')" class="mt-2" />
                        </div>

                        <label class="flex items-start sm:col-span-2">
                            <input type="checkbox" wire:model="auto_finalize_payroll"
                                class="mt-0.5 rounded border-gray-300 text-orange-600 shadow-sm focus:ring-orange-500">
                            <span class="ms-2 text-sm text-gray-600">
                                Auto-finalkan payroll
                                <span class="block text-xs text-gray-400">Slip karyawan ini otomatis difinalkan & dirilis tiap akhir periode (tanpa review manual). Cocok untuk gaji stabil.</span>
                            </span>
                        </label>

                        <label class="flex items-center sm:col-span-2">
                            <input type="checkbox" wire:model="is_active"
                                class="rounded border-gray-300 text-indigo-600 shadow-sm focus:ring-indigo-500">
                            <span class="ms-2 text-sm text-gray-600">Akun aktif</span>
                        </label>

                        <div class="sm:col-span-2 flex items-center gap-3 pt-2">
                            <x-primary-button>Simpan</x-primary-button>
                            <x-secondary-button type="button" wire:click="cancel">Batal</x-secondary-button>
                        </div>
                    </form>
                </div>
            @endif

            <div class="bg-white shadow sm:rounded-lg">
                <div class="p-4 flex flex-wrap items-center justify-between gap-3 border-b border-gray-100">
                    <x-text-input wire:model.live.debounce.300ms="search" placeholder="Cari nama / email / NIP…" class="w-full sm:w-72" />
                    @unless ($showForm)
                        <x-primary-button wire:click="create" type="button" class="w-full sm:w-auto justify-center">Tambah Karyawan</x-primary-button>
                    @endunless
                </div>

                {{-- Tampilan Desktop (sm:block) --}}
                <div class="hidden sm:block overflow-x-auto">
                    <table class="min-w-full divide-y divide-gray-200 text-sm">
                        <thead class="bg-gray-50 text-left text-xs uppercase tracking-wider text-gray-500">
                            <tr>
                                <th class="px-4 py-3">Nama</th>
                                <th class="px-4 py-3">Role</th>
                                <th class="px-4 py-3">Cabang</th>
                                <th class="px-4 py-3">Atasan</th>
                                <th class="px-4 py-3">Status</th>
                                <th class="px-4 py-3 text-right">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-100">
                            @forelse ($this->users as $user)
                                <tr wire:key="user-{{ $user->id }}">
                                    <td class="px-4 py-3">
                                        <div class="font-medium text-gray-900">{{ $user->name }}</div>
                                        <div class="text-xs text-gray-500">
                                            {{ $user->email }}
                                            @if ($user->nip) &middot; {{ $user->nip }} @endif
                                        </div>
                                    </td>
                                    <td class="px-4 py-3 text-gray-600">{{ $user->getRoleNames()->first() ?? '—' }}</td>
                                    <td class="px-4 py-3 text-gray-600">{{ $user->branch?->nama_cabang ?? '—' }}</td>
                                    <td class="px-4 py-3 text-gray-600">{{ $user->supervisor?->name ?? '—' }}</td>
                                    <td class="px-4 py-3">
                                        @can('deactivate', $user)
                                            <button wire:click="toggleActive({{ $user->id }})"
                                                class="px-2 py-1 rounded-full text-xs font-medium
                                                {{ $user->is_active ? 'bg-green-100 text-green-800' : 'bg-gray-100 text-gray-600' }}">
                                                {{ $user->is_active ? 'Aktif' : 'Nonaktif' }}
                                            </button>
                                        @else
                                            <span class="px-2 py-1 rounded-full text-xs font-medium bg-green-100 text-green-800">Aktif</span>
                                        @endcan
                                    </td>
                                    <td class="px-4 py-3 text-right whitespace-nowrap">
                                        @can('manage-payroll')
                                            <a href="{{ route('admin.users.payroll', $user) }}" wire:navigate
                                                class="text-blue-600 hover:underline">Gaji</a>
                                            <span class="text-gray-300">·</span>
                                        @endcan
                                        @can('update', $user)
                                            <button wire:click="edit({{ $user->id }})"
                                                class="text-orange-600 hover:underline">Edit</button>
                                        @else
                                            <span class="text-xs text-gray-400" title="Akun Super Admin hanya bisa diubah oleh Super Admin">Terkunci</span>
                                        @endcan
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="6" class="px-4 py-8 text-center text-gray-500">
                                        Tidak ada karyawan.
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

                {{-- Tampilan Kartu Mobile (< sm) --}}
                <div class="block sm:hidden divide-y divide-gray-100">
                    @forelse ($this->users as $user)
                        <div wire:key="user-mob-{{ $user->id }}" class="p-4 space-y-2">
                            <div class="flex items-center justify-between">
                                <div>
                                    <div class="font-semibold text-gray-900">{{ $user->name }}</div>
                                    <div class="text-xs text-gray-500">{{ $user->email }} @if ($user->nip) &middot; {{ $user->nip }} @endif</div>
                                </div>
                                @can('deactivate', $user)
                                    <button wire:click="toggleActive({{ $user->id }})"
                                        class="px-2.5 py-1 rounded-full text-xs font-medium {{ $user->is_active ? 'bg-green-100 text-green-800' : 'bg-gray-100 text-gray-600' }}">
                                        {{ $user->is_active ? 'Aktif' : 'Nonaktif' }}
                                    </button>
                                @else
                                    <span class="px-2.5 py-1 rounded-full text-xs font-medium bg-green-100 text-green-800">Aktif</span>
                                @endcan
                            </div>
                            <div class="grid grid-cols-2 text-xs text-gray-600 gap-1 bg-gray-50 p-2 rounded">
                                <div><span class="text-gray-400">Role:</span> {{ $user->getRoleNames()->first() ?? '—' }}</div>
                                <div><span class="text-gray-400">Cabang:</span> {{ $user->branch?->nama_cabang ?? '—' }}</div>
                                <div class="col-span-2"><span class="text-gray-400">Atasan:</span> {{ $user->supervisor?->name ?? '—' }}</div>
                            </div>
                            <div class="flex justify-end gap-2 pt-1">
                                @can('manage-payroll')
                                    <a href="{{ route('admin.users.payroll', $user) }}" wire:navigate
                                        class="px-3 py-1 bg-blue-50 text-blue-600 rounded text-xs font-semibold hover:bg-blue-100">Gaji & Slip</a>
                                @endcan
                                @can('update', $user)
                                    <button wire:click="edit({{ $user->id }})" class="px-3 py-1 bg-orange-50 text-orange-600 rounded text-xs font-semibold hover:bg-orange-100">Edit Karyawan</button>
                                @else
                                    <span class="text-xs text-gray-400">Terkunci</span>
                                @endcan
                            </div>
                        </div>
                    @empty
                        <div class="p-6 text-center text-sm text-gray-500">Tidak ada karyawan.</div>
                    @endforelse
                </div>

                <div class="p-4">{{ $this->users->links() }}</div>
            </div>
        </div>
    </div>
</div>
