<div>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">Mapping Tool Kerja</h2>
    </x-slot>

    <div class="py-8">
        <div class="max-w-5xl mx-auto sm:px-6 lg:px-8 space-y-4">

            @if (session('status'))
                <div class="rounded-md bg-green-50 border border-green-200 px-4 py-3 text-sm text-green-800">
                    {{ session('status') }}
                </div>
            @endif

            <div class="rounded-md bg-blue-50 border border-blue-200 px-4 py-3 text-sm text-blue-800">
                Domain di sini dicocokkan dengan aktivitas yang dikirim Chrome Extension. Tiap
                mapping ditujukan ke <strong>karyawan tertentu</strong> — hanya tools yang memang
                bagian pekerjaannya. Cukup tulis domain tanpa <code>https://</code> — misalnya
                <code>ads.tiktok.com</code>.
            </div>

            @if ($showForm)
                <div class="bg-white shadow sm:rounded-lg p-6">
                    <h3 class="text-lg font-medium text-gray-900 mb-4">
                        {{ $editingId ? 'Edit Mapping' : 'Tambah Mapping' }}
                    </h3>

                    <form wire:submit="save" class="space-y-4">
                        <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                            <div>
                                <x-input-label for="user_id" value="Karyawan" />
                                <select id="user_id" wire:model="user_id"
                                    class="block mt-1 w-full border-gray-300 focus:border-indigo-500 focus:ring-indigo-500 rounded-md shadow-sm">
                                    <option value="">— pilih karyawan —</option>
                                    @foreach ($this->users as $u)
                                        <option value="{{ $u->id }}">{{ $u->name }}</option>
                                    @endforeach
                                </select>
                                <x-input-error :messages="$errors->get('user_id')" class="mt-2" />
                            </div>

                            <div>
                                <x-input-label for="nama_tool" value="Nama Tool" />
                                <x-text-input id="nama_tool" wire:model="nama_tool" class="block mt-1 w-full"
                                    placeholder="mis. TikTok Ads" />
                                <x-input-error :messages="$errors->get('nama_tool')" class="mt-2" />
                            </div>

                            <div>
                                <x-input-label for="url_domain" value="Domain" />
                                <x-text-input id="url_domain" wire:model="url_domain" class="block mt-1 w-full"
                                    placeholder="ads.tiktok.com" />
                                <x-input-error :messages="$errors->get('url_domain')" class="mt-2" />
                            </div>
                        </div>

                        <label class="flex items-center">
                            <input type="checkbox" wire:model="is_active"
                                class="rounded border-gray-300 text-indigo-600 shadow-sm focus:ring-indigo-500">
                            <span class="ms-2 text-sm text-gray-600">Aktif</span>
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
                        <x-primary-button wire:click="create" type="button">Tambah Mapping</x-primary-button>
                    @endunless
                </div>

                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-gray-200 text-sm">
                        <thead class="bg-gray-50 text-left text-xs uppercase tracking-wider text-gray-500">
                            <tr>
                                <th class="px-4 py-3">Tool</th>
                                <th class="px-4 py-3">Domain</th>
                                <th class="px-4 py-3">Karyawan</th>
                                <th class="px-4 py-3">Log</th>
                                <th class="px-4 py-3">Status</th>
                                <th class="px-4 py-3 text-right">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-100">
                            @forelse ($this->mappings as $mapping)
                                <tr wire:key="jtm-{{ $mapping->id }}">
                                    <td class="px-4 py-3 font-medium text-gray-900">{{ $mapping->nama_tool }}</td>
                                    <td class="px-4 py-3 text-gray-600 font-mono text-xs">{{ $mapping->url_domain }}</td>
                                    <td class="px-4 py-3 text-gray-600">{{ $mapping->user?->name ?? '—' }}</td>
                                    <td class="px-4 py-3 text-gray-500">{{ $mapping->activity_logs_count }}</td>
                                    <td class="px-4 py-3">
                                        <button wire:click="toggleActive({{ $mapping->id }})"
                                            class="px-2 py-1 rounded-full text-xs font-medium
                                            {{ $mapping->is_active ? 'bg-green-100 text-green-800' : 'bg-gray-100 text-gray-600' }}">
                                            {{ $mapping->is_active ? 'Aktif' : 'Nonaktif' }}
                                        </button>
                                    </td>
                                    <td class="px-4 py-3 text-right whitespace-nowrap">
                                        <button wire:click="edit({{ $mapping->id }})"
                                            class="text-indigo-600 hover:underline">Edit</button>
                                        <button wire:click="delete({{ $mapping->id }})"
                                            wire:confirm="Hapus mapping {{ $mapping->nama_tool }}?"
                                            class="ms-3 text-red-600 hover:underline">Hapus</button>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="6" class="px-4 py-8 text-center text-gray-500">
                                        Belum ada mapping tool.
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
