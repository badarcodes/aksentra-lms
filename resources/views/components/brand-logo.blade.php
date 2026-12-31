@props([
    'variant' => 'dark', // dark (for light bg) | light (for dark bg)
    'showSubtitle' => false,
    'size' => 'md', // sm | md | lg
])

@php
    $school = \App\Models\SchoolProfile::current();
    $logoUrl = $school->logoUrl();

    $iconSizes = [
        'sm' => 'h-8 w-8',
        'md' => 'h-9 w-9',
        'lg' => 'h-11 w-11',
    ];

    $titleSizes = [
        'sm' => 'text-base',
        'md' => 'text-lg',
        'lg' => 'text-2xl',
    ];

    $iconClass = $iconSizes[$size] ?? $iconSizes['md'];
    $titleClass = $titleSizes[$size] ?? $titleSizes['md'];
    $isLight = $variant === 'light';
@endphp

<div {{ $attributes->merge(['class' => 'inline-flex items-center gap-3 select-none']) }}>
    <div class="{{ $iconClass }} shrink-0 rounded-xl flex items-center justify-center shadow-sm overflow-hidden {{ $logoUrl ? 'bg-white p-1 ring-1 ring-slate-200/70' : ($isLight ? 'bg-white/10 ring-1 ring-white/15' : 'bg-aksentra-900 ring-1 ring-slate-900/10') }}">
        @if ($logoUrl)
            <img src="{{ $logoUrl }}" alt="Logo {{ $school->school_name }}" class="h-full w-full object-contain">
        @else
            <svg viewBox="0 0 40 40" fill="none" class="h-full w-full p-1.5" aria-hidden="true">
                <path d="M20 6L32 31H26.4L23.9 25.4H16.1L13.6 31H8L20 6Z" fill="#FFFFFF"/>
                <path d="M20 14.8L17.7 20.6H22.3L20 14.8Z" fill="{{ $isLight ? '#1E293B' : '#0F172A' }}"/>
                <circle cx="20" cy="28.2" r="2.3" fill="#38BDF8"/>
            </svg>
        @endif
    </div>

    <div class="leading-tight min-w-0">
        <div class="{{ $titleClass }} font-semibold tracking-tight truncate {{ $isLight ? 'text-white' : 'text-slate-900' }}">
            {{ $school->short_name ?: 'AKSENTRA' }}
        </div>
        @if ($showSubtitle)
            <div class="text-[11px] font-medium tracking-wide truncate {{ $isLight ? 'text-slate-300' : 'text-slate-500' }}">
                {{ $school->school_name }}
            </div>
        @endif
    </div>
</div>
