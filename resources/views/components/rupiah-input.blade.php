{{--
    Input nominal rupiah: menampilkan angka dengan pemisah ribuan (mis. 2.448.000)
    sambil menyimpan digit mentah ke properti Livewire lewat @entangle. Dipakai
    seperti x-text-input: <x-rupiah-input wire:model="gaji_pokok" class="w-full" />
--}}
<input
    type="text"
    inputmode="numeric"
    autocomplete="off"
    x-data="{
        raw: @entangle($attributes->wire('model')),
        fmt(v) {
            v = String(v ?? '').replace(/[^0-9]/g, '');
            return v === '' ? '' : Number(v).toLocaleString('id-ID');
        },
        onInput(e) {
            const digits = e.target.value.replace(/[^0-9]/g, '');
            this.raw = digits;
            e.target.value = this.fmt(digits);
        },
    }"
    x-init="$el.value = fmt(raw)"
    x-effect="if (document.activeElement !== $el) $el.value = fmt(raw)"
    @input="onInput($event)"
    {{ $attributes->except('wire:model')->merge(['class' => 'border-gray-300 focus:border-orange-500 focus:ring-orange-500 rounded-md shadow-sm text-sm']) }}
/>
