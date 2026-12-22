@props([
    'name',
    'show' => false,
    'maxWidth' => '2xl',
    'dismissible' => true,
])

@php
$maxWidth = [
    'sm' => 'sm:max-w-sm',
    'md' => 'sm:max-w-md',
    'lg' => 'sm:max-w-lg',
    'xl' => 'sm:max-w-xl',
    '2xl' => 'sm:max-w-2xl',
    '3xl' => 'sm:max-w-3xl',
    '4xl' => 'sm:max-w-4xl',
    '5xl' => 'sm:max-w-5xl',
    '6xl' => 'sm:max-w-6xl',
][$maxWidth] ?? 'sm:max-w-2xl';
@endphp

<div
    x-data="{
        show: @js($show),
        previousActive: null,
        focusables() {
            const root = this.$refs.dialog;
            if (!root) return [];
            const selector = 'a, button, input:not([type=\'hidden\']), textarea, select, details, [tabindex]:not([tabindex=\'-1\'])';
            return [...root.querySelectorAll(selector)].filter(el => ! el.hasAttribute('disabled') && el.offsetParent !== null);
        },
        firstFocusable() { return this.focusables()[0] },
        lastFocusable() { return this.focusables().slice(-1)[0] },
        nextFocusable() {
            const list = this.focusables();
            if (list.length === 0) return this.$refs.dialog;
            const idx = list.indexOf(document.activeElement);
            return list[(idx + 1) % list.length];
        },
        prevFocusable() {
            const list = this.focusables();
            if (list.length === 0) return this.$refs.dialog;
            const idx = list.indexOf(document.activeElement);
            return list[idx <= 0 ? list.length - 1 : idx - 1];
        },
    }"
    x-init="$watch('show', value => {
        if (value) {
            previousActive = document.activeElement;
            document.body.classList.add('overflow-hidden');
            {{ $attributes->has('focusable') ? 'setTimeout(() => firstFocusable()?.focus({ preventScroll: true }), 100)' : 'setTimeout(() => $refs.dialog?.focus({ preventScroll: true }), 50)' }}
        } else {
            document.body.classList.remove('overflow-hidden');
            if (previousActive && typeof previousActive.focus === 'function') {
                setTimeout(() => previousActive?.focus({ preventScroll: true }), 20);
            }
        }
    })"
    x-on:open-modal.window="($event.detail == '{{ $name }}' || (Array.isArray($event.detail) && $event.detail[0] == '{{ $name }}') || ($event.detail && $event.detail.name == '{{ $name }}')) ? show = true : null"
    x-on:close-modal.window="($event.detail == '{{ $name }}' || (Array.isArray($event.detail) && $event.detail[0] == '{{ $name }}') || ($event.detail && $event.detail.name == '{{ $name }}')) ? show = false : null"
    @if($dismissible)
    x-on:close.stop="show = false"
    x-on:close.window="if (show) show = false"
    x-on:keydown.escape.window="if (show) show = false"
    @endif
>
    <template x-teleport="body">
        <div
            x-show="show"
            x-ref="dialog"
            tabindex="-1"
            role="dialog"
            aria-modal="true"
            x-on:keydown.tab="if (show) { $event.preventDefault(); ($event.shiftKey ? prevFocusable() : nextFocusable())?.focus(); }"
            class="fixed inset-0 z-[150] overflow-hidden overscroll-contain focus:outline-none"
            style="display: {{ $show ? 'block' : 'none' }};"
        >
            <!-- Modal Backdrop (Lightweight, GPU-friendly overlay) -->
            <div
                x-show="show"
                class="fixed inset-0 bg-slate-900/50 transition-opacity overscroll-contain"
                @if($dismissible) x-on:click="show = false" @endif
                x-on:touchmove.prevent
                x-transition:enter="ease-out duration-150"
                x-transition:enter-start="opacity-0"
                x-transition:enter-end="opacity-100"
                x-transition:leave="ease-in duration-100"
                x-transition:leave-start="opacity-100"
                x-transition:leave-end="opacity-0"
            ></div>

            <!-- Centering & Viewport Boundary Wrapper -->
            <div class="fixed inset-0 z-10 flex items-center justify-center p-4 sm:p-6 text-center pointer-events-none overscroll-contain overflow-x-hidden">
                <!-- Modal Content Card with Internal Scroll -->
                <div
                    x-show="show"
                    class="relative w-full {{ $maxWidth }} max-h-[calc(100dvh-2rem)] sm:max-h-[calc(100dvh-3.5rem)] transform overflow-y-auto overflow-x-hidden overscroll-contain rounded-3xl bg-white text-left shadow-2xl border border-slate-200/80 transition-all pointer-events-auto"
                    x-transition:enter="ease-out duration-150"
                    x-transition:enter-start="opacity-0 scale-95 translate-y-1"
                    x-transition:enter-end="opacity-100 scale-100 translate-y-0"
                    x-transition:leave="ease-in duration-100"
                    x-transition:leave-start="opacity-100 scale-100 translate-y-0"
                    x-transition:leave-end="opacity-0 scale-95 translate-y-1"
                >
                    {{ $slot }}
                </div>
            </div>
        </div>
    </template>
</div>
