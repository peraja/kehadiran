@props([
    'id' => 'passphrase',
    'label' => 'Passphrase',
    'model' => 'passphrase',
    'placeholder' => 'Masukkan passphrase',
])

<div x-data="{ showPassphrase: false }">
    <label for="{{ $id }}" class="block text-sm font-bold text-slate-700 mb-1">{{ $label }}</label>
    <div class="relative">
        <x-text-input
            wire:model="{{ $model }}"
            id="{{ $id }}"
            x-bind:type="showPassphrase ? 'text' : 'password'"
            class="w-full text-base sm:text-sm py-2.5 pl-3.5 pr-12 bg-white border border-slate-300 rounded-xl text-slate-900 focus:ring-primary-500 focus:border-primary-500 shadow-sm transition-colors"
            placeholder="{{ $placeholder }}"
            required
            autofocus
        />
        <button
            type="button"
            @click="showPassphrase = !showPassphrase"
            class="absolute inset-y-0 right-0 min-w-[44px] flex items-center justify-center text-slate-400 hover:text-slate-600 focus:outline-none focus-visible:ring-2 focus-visible:ring-primary-500 rounded-xl cursor-pointer"
            :aria-label="showPassphrase ? 'Sembunyikan passphrase' : 'Lihat passphrase'"
            :aria-pressed="showPassphrase.toString()"
            :title="showPassphrase ? 'Sembunyikan Passphrase' : 'Lihat Passphrase'"
        >
            <svg aria-hidden="true" x-show="showPassphrase" x-cloak class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13.875 18.825A10.05 10.05 0 0112 19c-4.478 0-8.268-2.943-9.543-7a9.97 9.97 0 011.563-3.029m5.858.908a3 3 0 114.243 4.243M9.878 9.878l4.242 4.242M9.88 9.88l-3.29-3.29m7.532 7.532l3.29 3.29M3 3l18 18" />
            </svg>
            <svg aria-hidden="true" x-show="!showPassphrase" class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z" />
            </svg>
        </button>
    </div>
    @error($model) <span role="alert" class="text-xs text-rose-600 mt-1 block font-medium">{{ $message }}</span> @enderror
</div>
