@props(['title' => 'Dashboard'])

@php
    $user = auth()->user();
    $primaryRole = $user?->primaryRole();
@endphp

<header class="sticky top-0 z-30 h-16 bg-white/90 backdrop-blur-md border-b border-slate-200/80 px-4 sm:px-6 lg:px-8 flex items-center justify-between gap-4">
    <div class="flex items-center gap-3 min-w-0">
        {{-- Mobile Sidebar Open Button --}}
        <button
            type="button"
            @click="sidebarOpen = true"
            class="lg:hidden inline-flex items-center justify-center rounded-lg p-2 text-slate-500 hover:bg-slate-100 hover:text-slate-700 transition cursor-pointer"
            aria-label="Buka menu navigasi"
        >
            <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke-width="1.75" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" d="M3.75 6.75h16.5M3.75 12h16.5m-16.5 5.25h16.5" />
            </svg>
        </button>

        {{-- Desktop 1-Click Sidebar Collapse / Expand Button --}}
        <button
            type="button"
            @click="toggleSidebar()"
            class="hidden lg:inline-flex items-center justify-center rounded-xl border border-slate-200/90 bg-white p-2 text-slate-500 hover:bg-slate-50 hover:text-slate-900 transition cursor-pointer"
            :title="sidebarCollapsed ? 'Perluas Sidebar' : 'Ciutkan Sidebar'"
            aria-label="Ciutkan atau perluas sidebar"
        >
            <svg
                class="h-4 w-4 transition-transform duration-200"
                :class="sidebarCollapsed ? 'rotate-180' : ''"
                fill="none"
                viewBox="0 0 24 24"
                stroke-width="1.75"
                stroke="currentColor"
            >
                <path stroke-linecap="round" stroke-linejoin="round" d="M3.75 5.25h16.5a1.5 1.5 0 0 1 1.5 1.5v10.5a1.5 1.5 0 0 1-1.5 1.5H3.75a1.5 1.5 0 0 1-1.5-1.5V6.75a1.5 1.5 0 0 1 1.5-1.5ZM9 5.25v13.5m6-9.75-3 3 3 3" />
            </svg>
        </button>

        <div class="min-w-0">
            <h1 class="text-base sm:text-lg font-semibold tracking-tight text-slate-900 truncate">
                {{ $title }}
            </h1>
        </div>
    </div>

    <div class="flex items-center gap-3">
        {{-- Academic Period Indicator --}}
        <div class="hidden sm:inline-flex items-center gap-2 rounded-full border border-slate-200 bg-slate-50 px-3 py-1 text-xs font-medium text-slate-600">
            <span class="h-1.5 w-1.5 rounded-full bg-emerald-500"></span>
            <span>TA {{ config('aksentra.academic_year') }} · {{ config('aksentra.semester') }}</span>
        </div>

        {{-- LMS Notification Bell --}}
        <livewire:lms.notification-bell />

        {{-- User Profile Menu --}}
        <div class="relative" x-data="{ open: false }" @click.outside="open = false">
            <button
                type="button"
                @click="open = !open"
                class="inline-flex items-center gap-2.5 rounded-xl border border-slate-200/90 bg-white px-2.5 py-1.5 text-left hover:bg-slate-50 transition cursor-pointer"
                aria-expanded="false"
            >
                <span class="h-8 w-8 rounded-lg bg-aksentra-900 text-white text-xs font-semibold flex items-center justify-center shrink-0">
                    {{ $user?->initials() }}
                </span>

                <div class="hidden md:block leading-tight pr-1">
                    <div class="text-xs font-semibold text-slate-800 max-w-[140px] truncate">
                        {{ $user?->name }}
                    </div>
                    <div class="text-[11px] text-slate-500 max-w-[140px] truncate">
                        {{ $primaryRole?->name ?? 'Pengguna' }}
                    </div>
                </div>

                <svg class="h-4 w-4 text-slate-400 hidden md:block" fill="none" viewBox="0 0 24 24" stroke-width="1.75" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" d="m19.5 8.25-7.5 7.5-7.5-7.5" />
                </svg>
            </button>

            <div
                x-show="open"
                x-cloak
                x-transition:enter="transition ease-out duration-120"
                x-transition:enter-start="opacity-0 scale-95"
                x-transition:enter-end="opacity-100 scale-100"
                x-transition:leave="transition ease-in duration-75"
                x-transition:leave-start="opacity-100 scale-100"
                x-transition:leave-end="opacity-0 scale-95"
                class="absolute right-0 mt-2 w-64 origin-top-right rounded-2xl bg-white p-2 shadow-lg ring-1 ring-slate-200 focus:outline-none"
            >
                <div class="px-3 py-2.5 border-b border-slate-100">
                    <div class="text-sm font-semibold text-slate-900 truncate">{{ $user?->name }}</div>
                    <div class="text-xs text-slate-500 truncate">{{ $user?->email }}</div>
                    @if ($primaryRole)
                        <div class="mt-2 inline-flex items-center rounded-md bg-aksentra-50 px-2 py-0.5 text-[11px] font-medium text-aksentra-700 ring-1 ring-aksentra-200/70">
                            {{ $primaryRole->name }}
                        </div>
                    @endif
                </div>

                <div class="pt-1.5 space-y-1">
                    <a
                        href="{{ route('account.password') }}"
                        class="w-full flex items-center gap-2.5 rounded-xl px-3 py-2 text-sm font-medium text-slate-700 hover:bg-slate-50 transition"
                    >
                        <svg class="h-4 w-4 text-slate-400" fill="none" viewBox="0 0 24 24" stroke-width="1.75" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M16.5 10.5V6.75a4.5 4.5 0 1 0-9 0v3.75m-.75 11.25h10.5a2.25 2.25 0 0 0 2.25-2.25v-6.75a2.25 2.25 0 0 0-2.25-2.25H6.75a2.25 2.25 0 0 0-2.25 2.25v6.75a2.25 2.25 0 0 0 2.25 2.25Z" />
                        </svg>
                        <span>Ganti Kata Sandi</span>
                    </a>
                    <form method="POST" action="{{ route('logout') }}" x-ref="logoutForm">
                        @csrf
                        <button
                            type="button"
                            @click="open = false; window.aksentraConfirmAction(() => $refs.logoutForm.submit(), { icon: 'question', title: 'Keluar dari Sistem?', text: 'Sesi Anda saat ini akan diakhiri.', confirmButtonText: 'Ya, Keluar', confirmButtonColor: '#e11d48' })"
                            class="w-full flex items-center gap-2.5 rounded-xl px-3 py-2 text-sm font-medium text-rose-600 hover:bg-rose-50 transition cursor-pointer"
                        >
                            <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke-width="1.75" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M15.75 9V5.25A2.25 2.25 0 0 0 13.5 3h-6a2.25 2.25 0 0 0-2.25 2.25v13.5A2.25 2.25 0 0 0 7.5 21h6a2.25 2.25 0 0 0 2.25-2.25V15m3 0 3-3m0 0-3-3m3 3H9" />
                            </svg>
                            <span>Keluar</span>
                        </button>
                    </form>
                </div>
            </div>
        </div>
    </div>
</header>
