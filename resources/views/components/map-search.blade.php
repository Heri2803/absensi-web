{{--
    Kotak pencarian lokasi untuk peta. Ditaruh di dalam elemen ber-x-data="mapPicker(...)";
    memakai state & method searchQuery / searchPlace() / searchResults / chooseResult().
--}}
<div class="relative">
    <div class="flex gap-2">
        <input type="text" x-model="searchQuery"
            x-on:keydown.enter.prevent="searchPlace()"
            placeholder="Cari nama tempat atau alamat…"
            class="block w-full border-gray-300 focus:border-orange-500 focus:ring-orange-500 rounded-md shadow-sm text-sm">
        <button type="button" x-on:click="searchPlace()" x-bind:disabled="geocoding"
            class="shrink-0 px-4 py-2 bg-gray-800 hover:bg-gray-900 text-white text-sm font-semibold rounded-md disabled:opacity-50">
            <span x-show="!geocoding">Cari</span>
            <span x-show="geocoding" x-cloak>…</span>
        </button>
    </div>

    <ul x-show="searchResults.length" x-cloak x-on:click.outside="searchResults = []"
        class="absolute z-30 mt-1 w-full max-h-60 overflow-auto bg-white border border-gray-200 rounded-md shadow-lg text-sm">
        <template x-for="(r, i) in searchResults" :key="i">
            <li x-on:click="chooseResult(r)"
                class="px-3 py-2 hover:bg-orange-50 cursor-pointer border-b border-gray-100 last:border-0"
                x-text="r.label"></li>
        </template>
    </ul>
</div>
