<button {{ $attributes->merge(['type' => 'submit', 'class' => 'min-h-11 sm:min-h-10 inline-flex items-center justify-center px-5 py-2.5 bg-primary-600 hover:bg-primary-700 active:scale-95 text-white rounded-xl font-bold text-sm transition-all shadow-sm gap-2 focus:outline-none focus-visible:ring-2 focus-visible:ring-offset-2 focus-visible:ring-primary-500 disabled:opacity-50 disabled:cursor-not-allowed']) }}>
    {{ $slot }}
</button>
