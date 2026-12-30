@props(['type' => null])

@php
    $label = \App\Models\Meeting::typeLabel($type);
    $classes = match ($type) {
        'rapat_koordinasi', 'sosialisasi' => 'bg-sky-50 text-sky-700 border-sky-200',
        'bimbingan_teknis' => 'bg-emerald-50 text-emerald-700 border-emerald-200',
        'monev' => 'bg-amber-50 text-amber-700 border-amber-200',
        default => 'bg-slate-100 text-slate-600 border-slate-200',
    };
@endphp

@if($label)
<span {{ $attributes->merge(['class' => 'inline-flex items-center px-2 py-0.5 rounded-md text-[10px] font-bold tracking-wide border whitespace-nowrap ' . $classes]) }}>
    {{ $label }}
</span>
@endif
