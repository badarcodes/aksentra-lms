@props([
    'show' => false,
    'title' => '',
    'subtitle' => null,
    'maxWidth' => '2xl',
    'closeAction' => 'closeModals',
])

@php
    $widths = [
        'md' => 'max-w-md',
        'lg' => 'max-w-lg',
        'xl' => 'max-w-xl',
        '2xl' => 'max-w-2xl',
        '3xl' => 'max-w-3xl',
        '4xl' => 'max-w-4xl',
    ];
    $widthClass = $widths[$maxWidth] ?? $widths['2xl'];
@endphp

@if ($show)
    <div class="fixed inset-0 z-50 overflow-y-auto" role="dialog" aria-modal="true">
        <div class="flex min-h-full items-center justify-center p-4">
            <div
                wire:click="{{ $closeAction }}"
                class="fixed inset-0 bg-slate-900/50 backdrop-blur-xs transition-opacity"
                aria-hidden="true"
            ></div>

            <div class="relative z-10 w-full {{ $widthClass }} rounded-2xl bg-white shadow-xl ring-1 ring-slate-200 overflow-hidden">
                <div class="flex items-start justify-between gap-4 border-b border-slate-100 px-6 py-4">
                    <div>
                        <h3 class="text-base font-semibold text-slate-900">{{ $title }}</h3>
                        @if ($subtitle)
                            <p class="mt-0.5 text-xs text-slate-500">{{ $subtitle }}</p>
                        @endif
                    </div>
                    <button
                        type="button"
                        wire:click="{{ $closeAction }}"
                        class="rounded-lg p-1.5 text-slate-400 hover:bg-slate-100 hover:text-slate-600 transition cursor-pointer"
                        aria-label="Tutup dialog"
                    >
                        <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M6 18 18 6M6 6l12 12" />
                        </svg>
                    </button>
                </div>

                <div class="max-h-[78vh] overflow-y-auto px-6 py-5">
                    {{ $slot }}
                </div>

                @isset($footer)
                    <div class="flex items-center justify-end gap-2.5 border-t border-slate-100 bg-slate-50/70 px-6 py-3.5">
                        {{ $footer }}
                    </div>
                @endisset
            </div>
        </div>
    </div>
@endif
