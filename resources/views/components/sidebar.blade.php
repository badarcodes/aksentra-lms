@php
    $user = auth()->user();
    $navigation = config('aksentra.navigation', []);
    $school = \App\Models\SchoolProfile::current();
    $logoUrl = $school->logoUrl();
@endphp

<aside
    class="fixed inset-y-0 left-0 z-40 w-64 bg-aksentra-900 text-slate-200 flex flex-col border-r border-slate-800/80 transition-all duration-200 ease-out lg:translate-x-0"
    :class="[sidebarOpen ? 'translate-x-0' : '-translate-x-full', sidebarCollapsed ? 'lg:w-20' : 'lg:w-64']"
    aria-label="Navigasi Utama AKSENTRA"
>
    {{-- Brand Header --}}
    <div
        class="h-16 flex items-center border-b border-white/10 shrink-0 transition-all duration-200"
        :class="sidebarCollapsed ? 'lg:justify-center lg:px-2 px-5 justify-between' : 'px-5 justify-between'"
    >
        <a href="{{ route('dashboard') }}" class="focus:outline-none flex items-center gap-3 min-w-0" title="{{ $school->school_name }}">
            <div class="h-8 w-8 shrink-0 rounded-xl flex items-center justify-center shadow-sm overflow-hidden {{ $logoUrl ? 'bg-white p-1' : 'bg-white/10 ring-1 ring-white/15' }}">
                @if ($logoUrl)
                    <img src="{{ $logoUrl }}" alt="Logo {{ $school->school_name }}" class="h-full w-full object-contain">
                @else
                    <svg viewBox="0 0 40 40" fill="none" class="h-full w-full p-1.5" aria-hidden="true">
                        <path d="M20 6L32 31H26.4L23.9 25.4H16.1L13.6 31H8L20 6Z" fill="#FFFFFF"/>
                        <path d="M20 14.8L17.7 20.6H22.3L20 14.8Z" fill="#1E293B"/>
                        <circle cx="20" cy="28.2" r="2.3" fill="#38BDF8"/>
                    </svg>
                @endif
            </div>
            <div class="leading-tight truncate" x-show="!sidebarCollapsed" x-cloak>
                <div class="text-sm font-semibold tracking-tight text-white truncate">{{ $school->short_name ?: 'AKSENTRA' }}</div>
                <div class="text-[10px] font-medium tracking-wide text-slate-300 truncate">{{ $school->school_name }}</div>
            </div>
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

    {{-- Navigation Groups (No visible scrollbar) --}}
    <nav class="flex-1 overflow-y-auto no-scrollbar px-3 py-4 space-y-4">
        @foreach ($navigation as $sectionIndex => $section)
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
                    <div
                        x-show="!sidebarCollapsed"
                        x-cloak
                        class="px-3 mb-1.5 text-[10px] font-semibold uppercase tracking-wider text-slate-400/90 truncate"
                    >
                        {{ $section['group'] }}
                    </div>

                    @if ($sectionIndex > 0)
                        <div x-show="sidebarCollapsed" x-cloak class="mx-2 mb-2.5 h-px bg-white/10"></div>
                    @endif

                    <ul class="space-y-0.5">
                        @foreach ($visibleItems as $item)
                            @php
                                $isPlanned = (bool) ($item['planned'] ?? false);
                                $routePattern = ($item['route'] ?? '') === 'lms.courses.index' ? 'lms.courses.*' : ($item['route'] ?? '');
                                $isActive = ! $isPlanned && ! empty($item['route']) && request()->routeIs($routePattern);
                            @endphp

                            <li>
                                @if ($isPlanned || empty($item['route']))
                                    <div
                                        class="group flex items-center gap-3 rounded-xl px-3 py-1.5 text-sm text-slate-400/80 cursor-not-allowed select-none"
                                        :class="sidebarCollapsed ? 'lg:justify-center lg:px-2' : 'justify-between'"
                                        title="{{ $item['label'] }} (Tahap Berikut)"
                                    >
                                        <span class="flex items-center gap-3 min-w-0">
                                            <x-nav-icon :name="$item['icon']" class="h-4 w-4 shrink-0 text-slate-500" />
                                            <span class="truncate" x-show="!sidebarCollapsed" x-cloak>{{ $item['label'] }}</span>
                                        </span>
                                    </div>
                                @else
                                    <a
                                        href="{{ route($item['route']) }}"
                                        title="{{ $item['label'] }}"
                                        class="group flex items-center gap-3 rounded-xl px-3 py-1.5 text-[13px] font-medium transition {{ $isActive ? 'bg-aksentra-500 text-white shadow-sm' : 'text-slate-300 hover:bg-white/8 hover:text-white' }}"
                                        :class="sidebarCollapsed ? 'lg:justify-center lg:px-2' : ''"
                                    >
                                        <x-nav-icon :name="$item['icon']" class="h-4 w-4 shrink-0 {{ $isActive ? 'text-white' : 'text-slate-400 group-hover:text-white' }}" />
                                        <span class="truncate" x-show="!sidebarCollapsed" x-cloak>{{ $item['label'] }}</span>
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
    <div class="p-3 border-t border-white/10 shrink-0">
        <div x-show="!sidebarCollapsed" x-cloak class="rounded-xl bg-white/5 p-3 ring-1 ring-white/10">
            <div class="flex items-center justify-between text-[11px] font-medium text-slate-300">
                <span>Tahun Akademik</span>
                <span class="text-sky-300">{{ config('aksentra.semester') }}</span>
            </div>
            <div class="mt-0.5 text-sm font-semibold text-white">
                {{ config('aksentra.academic_year') }}
            </div>
            <div class="mt-1.5 flex items-center justify-between text-[11px] text-slate-400">
                <span>{{ config('aksentra.name') }}</span>
                <span>v{{ config('aksentra.version') }}</span>
            </div>
        </div>

        <div
            x-show="sidebarCollapsed"
            x-cloak
            class="hidden lg:flex items-center justify-center rounded-xl bg-white/5 py-2 text-[10px] font-semibold text-sky-300 ring-1 ring-white/10"
            title="TA {{ config('aksentra.academic_year') }} · {{ config('aksentra.semester') }}"
        >
            {{ substr(config('aksentra.academic_year'), 2, 2) }}/{{ substr(config('aksentra.academic_year'), 7, 2) }}
        </div>
    </div>
</aside>
