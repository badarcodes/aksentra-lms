@php($school = \App\Models\SchoolProfile::current())
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Masuk') — {{ $school->school_name }} ({{ config('aksentra.name') }})</title>
    <link rel="icon" type="image/svg+xml" href="{{ asset('favicon.svg') }}">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @livewireStyles
</head>
<body class="min-h-screen bg-slate-50 text-slate-900 font-sans antialiased">
    <div class="min-h-screen grid lg:grid-cols-12">
        {{-- Left Brand Showcase --}}
        <div class="hidden lg:flex lg:col-span-6 xl:col-span-7 relative overflow-hidden bg-aksentra-900 text-white p-12 flex-col justify-between">
            {{-- Subtle geometric grid background --}}
            <div class="pointer-events-none absolute inset-0 opacity-20"
                 style="background-image: radial-gradient(circle at 1px 1px, rgba(148, 163, 184, 0.35) 1px, transparent 0); background-size: 28px 28px;">
            </div>
            <div class="pointer-events-none absolute -top-24 -right-24 h-96 w-96 rounded-full bg-aksentra-500/20 blur-3xl"></div>
            <div class="pointer-events-none absolute -bottom-32 -left-24 h-96 w-96 rounded-full bg-sky-500/15 blur-3xl"></div>

            <div class="relative z-10">
                <x-brand-logo variant="light" size="lg" :show-subtitle="true" />
            </div>

            <div class="relative z-10 max-w-xl space-y-6">
                <div class="inline-flex items-center gap-2 rounded-full border border-white/15 bg-white/5 px-3.5 py-1 text-xs font-medium text-sky-300">
                    <span class="h-1.5 w-1.5 rounded-full bg-sky-400"></span>
                    Portal Akademik &amp; LMS Sekolah &middot; Jenjang {{ $school->level }}
                </div>

                <h1 class="text-4xl font-semibold tracking-tight leading-tight text-white">
                    {{ $school->school_name }}
                </h1>

                <p class="text-sm leading-relaxed text-slate-300">
                    {{ $school->tagline ?: 'Ekosistem manajemen akademik dan pembelajaran sekolah (SD, SMP, SMA/SMK) terpadu dalam satu platform AKSENTRA.' }}
                    @if ($school->fullAddress())
                        <span class="block mt-2 text-xs text-slate-400">{{ $school->fullAddress() }}</span>
                    @endif
                </p>

                <div class="grid grid-cols-3 gap-4 pt-4">
                    <div class="rounded-xl border border-white/10 bg-white/5 p-4 backdrop-blur-xs">
                        <div class="text-xs font-medium text-slate-400">Jenjang / NPSN</div>
                        <div class="mt-1 text-sm font-semibold text-white">{{ $school->level }} {{ $school->npsn ? '· '.$school->npsn : '' }}</div>
                    </div>
                    <div class="rounded-xl border border-white/10 bg-white/5 p-4 backdrop-blur-xs">
                        <div class="text-xs font-medium text-slate-400">Tahun Ajaran</div>
                        <div class="mt-1 text-sm font-semibold text-white">{{ config('aksentra.academic_year') }}</div>
                    </div>
                    <div class="rounded-xl border border-white/10 bg-white/5 p-4 backdrop-blur-xs">
                        <div class="text-xs font-medium text-slate-400">Akreditasi</div>
                        <div class="mt-1 text-sm font-semibold text-emerald-400">{{ $school->accreditation ?: 'Terakreditasi' }}</div>
                    </div>
                </div>
            </div>

            <div class="relative z-10 flex items-center justify-between text-xs text-slate-400 border-t border-white/10 pt-6">
                <span>&copy; {{ date('Y') }} {{ config('aksentra.name') }}. Seluruh hak cipta dilindungi.</span>
                <span>v{{ config('aksentra.version') }}</span>
            </div>
        </div>

        {{-- Right Auth Panel --}}
        <div class="lg:col-span-6 xl:col-span-5 flex flex-col justify-center px-6 py-10 sm:px-12 lg:px-14 bg-white">
            <div class="mx-auto w-full max-w-md">
                <div class="lg:hidden mb-8">
                    <x-brand-logo variant="dark" size="md" :show-subtitle="true" />
                </div>

                @yield('content')
            </div>
        </div>
    </div>

    @livewireScripts
</body>
</html>
