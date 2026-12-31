@php($school = \App\Models\SchoolProfile::current())
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ $title ?? trim($__env->yieldContent('title', 'Dashboard')) }} — {{ $school->school_name }} ({{ config('aksentra.name') }})</title>
    <link rel="icon" type="image/svg+xml" href="{{ asset('favicon.svg') }}">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @livewireStyles
</head>
<body class="min-h-screen bg-slate-50 text-slate-900 font-sans antialiased">
    <div
        x-data="{
            sidebarOpen: false,
            sidebarCollapsed: localStorage.getItem('aksentra_sidebar_collapsed') === 'true',
            toggleSidebar() {
                this.sidebarCollapsed = !this.sidebarCollapsed;
                localStorage.setItem('aksentra_sidebar_collapsed', this.sidebarCollapsed);
            }
        }"
        class="min-h-screen flex"
    >
        {{-- Mobile Sidebar Backdrop --}}
        <div
            x-show="sidebarOpen"
            x-cloak
            x-transition.opacity
            @click="sidebarOpen = false"
            class="fixed inset-0 z-30 bg-slate-900/50 backdrop-blur-xs lg:hidden"
            aria-hidden="true"
        ></div>

        {{-- Sidebar --}}
        <x-sidebar />

        {{-- Main Shell --}}
        <div
            class="flex-1 flex flex-col min-w-0 transition-all duration-200 ease-out"
            :class="sidebarCollapsed ? 'lg:pl-20' : 'lg:pl-64'"
        >
            <x-navbar :title="$title ?? $pageTitle ?? trim($__env->yieldContent('page-title', 'Dashboard'))" />

            <main class="flex-1 px-4 py-6 sm:px-6 lg:px-8 max-w-7xl w-full mx-auto">
                {{ $slot ?? '' }}
                @yield('content')
            </main>

            <footer class="border-t border-slate-200/80 bg-white/60 px-4 py-4 sm:px-6 lg:px-8">
                <div class="max-w-7xl mx-auto flex flex-col sm:flex-row items-center justify-between gap-2 text-xs text-slate-500">
                    <span>&copy; {{ date('Y') }} <strong class="font-semibold text-slate-700">{{ $school->school_name }}</strong> &middot; Jenjang {{ $school->level }} ({{ config('aksentra.name') }})</span>
                    <span>v{{ config('aksentra.version') }}</span>
                </div>
            </footer>
        </div>
    </div>

    @livewireScripts
</body>
</html>
