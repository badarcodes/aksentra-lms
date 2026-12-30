@props(['type' => 'neutral', 'label' => ''])

@php
    $styles = [
        'success' => 'bg-emerald-50 text-emerald-700 ring-emerald-200/80',
        'warning' => 'bg-amber-50 text-amber-700 ring-amber-200/80',
        'danger' => 'bg-rose-50 text-rose-700 ring-rose-200/80',
        'info' => 'bg-sky-50 text-sky-700 ring-sky-200/80',
        'primary' => 'bg-aksentra-50 text-aksentra-700 ring-aksentra-200/80',
        'neutral' => 'bg-slate-100 text-slate-600 ring-slate-200/80',
    ];
    $class = $styles[$type] ?? $styles['neutral'];
@endphp

<span {{ $attributes->merge(['class' => "inline-flex items-center rounded-md px-2 py-0.5 text-[11px] font-medium ring-1 {$class}"]) }}>
    {{ $label ?: $slot }}
</span>
