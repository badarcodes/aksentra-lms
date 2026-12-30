@php
    $user = auth()->user();
    $navigation = config('aksentra.navigation', []);
@endphp

<aside
    class="fixed inset-y-0 left-0 z-40 w-64 bg-aksentra-900 text-slate-200 flex flex-col border-r border-slate-800/80 transition-transform duration-200 ease-out lg:translate-x-0"
    :class="sidebarOpen ? 'translate-x-0' : '-translate-x-full'"
    aria-label="Navigasi Utama AKSENTRA"
>
    {{-- Brand Header --}}
    <div class="h-16 px-5 flex items-center justify-between border-b border-white/10 shrink-0">
        <a href="{{ route('dashboard') }}" class="focus:outline-none">
            <x-brand-logo variant="light" size="sm" :show-subtitle="true" />
        </a>

        <button
            type="button"
            @click="sidebarOpen = false"
            class="lg:hidden rounded-lg p-1.5 text-slate-400 hover:bg-white/10 hover:text-white transition"
            aria-label="Tutup menu navigasi"
        >
            <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke-width="1.75" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" d="M6 18 18 6M6 6l12 12" />
            </svg>
        </button>
    </div>

    {{-- Navigation Groups --}}
    <nav class="flex-1 overflow-y-auto px-3 py-5 space-y-6">
        @foreach ($navigation as $section)
            @php
                $visibleItems = collect($section['items'])->filter(function (array $item) use ($user): bool {
                    if (empty($item['permission'])) {
                        return true;
                    }

                    return $user && $user->hasPermission($item['permission']);
                });
            @endphp

            @if ($visibleItems->isNotEmpty())
                <div>
                    <div class="px-3 mb-2 text-[11px] font-semibold uppercase tracking-wider text-slate-400/90">
                        {{ $section['group'] }}
                    </div>

                    <ul class="space-y-1">
                        @foreach ($visibleItems as $item)
                            @php
                                $isPlanned = (bool) ($item['planned'] ?? false);
                                $routePattern = ($item['route'] ?? '') === 'lms.courses.index' ? 'lms.courses.*' : ($item['route'] ?? '');
                                $isActive = ! $isPlanned && ! empty($item['route']) && request()->routeIs($routePattern);
                            @endphp

                            <li>
                                @if ($isPlanned || empty($item['route']))
                                    <div
                                        class="group flex items-center justify-between gap-2.5 rounded-xl px-3 py-2 text-sm text-slate-400/80 cursor-not-allowed select-none"
                                        title="Modul direncanakan untuk tahap pengembangan berikutnya"
                                    >
                                        <span class="flex items-center gap-3 min-w-0">
                                            <x-nav-icon :name="$item['icon']" class="h-4 w-4 shrink-0 text-slate-500" />
                                            <span class="truncate">{{ $item['label'] }}</span>
                                        </span>
                                        <span class="shrink-0 rounded-md bg-white/5 px-1.5 py-0.5 text-[10px] font-medium text-slate-400 ring-1 ring-white/10">
                                            Tahap Berikut
                                        </span>
                                    </div>
                                @else
                                    <a
                                        href="{{ route($item['route']) }}"
                                        class="group flex items-center gap-3 rounded-xl px-3 py-2 text-sm font-medium transition {{ $isActive ? 'bg-aksentra-500 text-white shadow-sm' : 'text-slate-300 hover:bg-white/8 hover:text-white' }}"
                                    >
                                        <x-nav-icon :name="$item['icon']" class="h-4 w-4 shrink-0 {{ $isActive ? 'text-white' : 'text-slate-400 group-hover:text-white' }}" />
                                        <span class="truncate">{{ $item['label'] }}</span>
                                    </a>
                                @endif
                            </li>
                        @endforeach
                    </ul>
                </div>
            @endif
        @endforeach
    </nav>

    {{-- Sidebar Footer --}}
    <div class="p-4 border-t border-white/10 shrink-0">
        <div class="rounded-xl bg-white/5 p-3 ring-1 ring-white/10">
            <div class="flex items-center justify-between text-[11px] font-medium text-slate-300">
                <span>Tahun Akademik</span>
                <span class="text-sky-300">{{ config('aksentra.semester') }}</span>
            </div>
            <div class="mt-0.5 text-sm font-semibold text-white">
                {{ config('aksentra.academic_year') }}
            </div>
            <div class="mt-2 flex items-center justify-between text-[11px] text-slate-400">
                <span>{{ config('aksentra.name') }}</span>
                <span>v{{ config('aksentra.version') }}</span>
            </div>
        </div>
    </div>
</aside>
