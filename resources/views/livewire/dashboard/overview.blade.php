<div class="space-y-6">
    {{-- Welcome Banner --}}
    <section class="relative overflow-hidden rounded-2xl bg-aksentra-900 text-white p-6 sm:p-7 shadow-sm">
        <div class="pointer-events-none absolute -right-16 -top-16 h-56 w-56 rounded-full bg-aksentra-500/25 blur-3xl"></div>
        <div class="pointer-events-none absolute -bottom-20 right-24 h-48 w-48 rounded-full bg-sky-400/15 blur-3xl"></div>

        <div class="relative z-10 flex flex-col md:flex-row md:items-center md:justify-between gap-4">
            <div class="space-y-1.5">
                <div class="inline-flex items-center gap-2 rounded-full bg-white/10 px-3 py-1 text-xs font-medium text-sky-200 ring-1 ring-white/15">
                    <span>{{ $user?->primaryRole()?->name ?? 'Pengguna' }}</span>
                    @if ($user?->identity_number)
                        <span class="text-white/40">&bull;</span>
                        <span>{{ $user->identity_number }}</span>
                    @endif
                </div>

                <h2 class="text-xl sm:text-2xl font-semibold tracking-tight">
                    Selamat datang, {{ $user?->name }}
                </h2>
                <p class="text-sm text-slate-300 max-w-2xl">
                    Anda berada di dashboard fondasi <strong class="text-white font-medium">{{ config('aksentra.name') }}</strong>.
                    Autentikasi, struktur tata letak, dan sistem hak akses berbasis peran telah aktif dan siap digunakan untuk pengembangan modul akademik maupun LMS.
                </p>
            </div>

            <div class="shrink-0 rounded-xl border border-white/10 bg-white/5 px-4 py-3 text-left md:text-right backdrop-blur-xs">
                <div class="text-[11px] uppercase tracking-wider text-slate-400">Periode Aktif</div>
                <div class="mt-0.5 text-sm font-semibold text-white">
                    TA {{ $activeYear?->name ?? config('aksentra.academic_year') }} &middot; {{ $activeSemester ? ucfirst($activeSemester->type) : config('aksentra.semester') }}
                </div>
                <div class="mt-1 text-xs text-emerald-300">
                    {{ $stats['total_teaching_assignments'] }} Penugasan Mengajar Aktif
                </div>
            </div>
        </div>
    </section>

    {{-- Summary KPI Cards --}}
    <section class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-4 gap-4">
        <a href="{{ route('academic.students') }}" class="rounded-2xl border border-slate-200/80 bg-white p-5 shadow-2xs hover:border-aksentra-200 transition block">
            <div class="flex items-center justify-between">
                <span class="text-xs font-medium text-slate-500">Total Siswa</span>
                <span class="h-9 w-9 rounded-xl bg-aksentra-50 text-aksentra-600 flex items-center justify-center">
                    <x-nav-icon name="academic-cap" class="h-4 w-4" />
                </span>
            </div>
            <div class="mt-3 text-2xl font-semibold tracking-tight text-slate-900 tabular-nums">
                {{ $stats['total_students'] }}
            </div>
            <p class="mt-1 text-xs text-slate-500">
                <span class="font-medium text-emerald-600">{{ $stats['active_students'] }} siswa aktif</span> terdaftar
            </p>
        </a>

        <a href="{{ route('academic.staff') }}" class="rounded-2xl border border-slate-200/80 bg-white p-5 shadow-2xs hover:border-aksentra-200 transition block">
            <div class="flex items-center justify-between">
                <span class="text-xs font-medium text-slate-500">Guru &amp; Tendik</span>
                <span class="h-9 w-9 rounded-xl bg-sky-50 text-sky-600 flex items-center justify-center">
                    <x-nav-icon name="briefcase" class="h-4 w-4" />
                </span>
            </div>
            <div class="mt-3 text-2xl font-semibold tracking-tight text-slate-900 tabular-nums">
                {{ $stats['total_staff'] }}
            </div>
            <p class="mt-1 text-xs text-slate-500">
                {{ $stats['total_teachers'] }} guru &middot; {{ $stats['total_staff'] - $stats['total_teachers'] }} tenaga kependidikan
            </p>
        </a>

        <a href="{{ route('academic.classrooms') }}" class="rounded-2xl border border-slate-200/80 bg-white p-5 shadow-2xs hover:border-aksentra-200 transition block">
            <div class="flex items-center justify-between">
                <span class="text-xs font-medium text-slate-500">Kelas &amp; Rombel</span>
                <span class="h-9 w-9 rounded-xl bg-teal-50 text-teal-600 flex items-center justify-center">
                    <x-nav-icon name="building" class="h-4 w-4" />
                </span>
            </div>
            <div class="mt-3 text-2xl font-semibold tracking-tight text-slate-900 tabular-nums">
                {{ $stats['total_classrooms'] }}
            </div>
            <p class="mt-1 text-xs text-slate-500">
                {{ $stats['total_subjects'] }} mata pelajaran aktif
            </p>
        </a>

        <div class="rounded-2xl border border-slate-200/80 bg-white p-5 shadow-2xs">
            <div class="flex items-center justify-between">
                <span class="text-xs font-medium text-slate-500">RBAC &amp; Akun Sistem</span>
                <span class="h-9 w-9 rounded-xl bg-emerald-50 text-emerald-600 flex items-center justify-center">
                    <x-nav-icon name="shield" class="h-4 w-4" />
                </span>
            </div>
            <div class="mt-3 text-2xl font-semibold tracking-tight text-slate-900 tabular-nums">
                {{ $stats['total_users'] }}
            </div>
            <p class="mt-1 text-xs text-slate-500">
                {{ $stats['total_roles'] }} role &middot; {{ $stats['total_permissions'] }} permission
            </p>
        </div>
    </section>

    {{-- Two-Column Detail Area --}}
    <section class="grid grid-cols-1 lg:grid-cols-12 gap-6">
        {{-- RBAC Role & Permission Inspector --}}
        <div class="lg:col-span-7 rounded-2xl border border-slate-200/80 bg-white p-6 shadow-2xs">
            <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2 pb-4 border-b border-slate-100">
                <div>
                    <h3 class="text-base font-semibold text-slate-900">Struktur Role &amp; Permission</h3>
                    <p class="text-xs text-slate-500">Pilih peran untuk meninjau cakupan izin yang telah disiapkan.</p>
                </div>
                <span class="inline-flex items-center rounded-full bg-slate-100 px-2.5 py-1 text-[11px] font-medium text-slate-600">
                    Siap untuk modul berikutnya
                </span>
            </div>

            <div class="mt-4 grid grid-cols-2 sm:grid-cols-4 gap-2.5">
                @foreach ($roles as $role)
                    @php $isSelected = $selectedRole && $selectedRole->id === $role->id; @endphp
                    <button
                        type="button"
                        wire:click="selectRole({{ $role->id }})"
                        class="text-left rounded-xl border p-3 transition cursor-pointer {{ $isSelected ? 'border-aksentra-500 bg-aksentra-50/70 ring-1 ring-aksentra-500/20' : 'border-slate-200 bg-white hover:border-slate-300 hover:bg-slate-50' }}"
                    >
                        <div class="text-xs font-semibold {{ $isSelected ? 'text-aksentra-700' : 'text-slate-800' }} truncate">
                            {{ $role->name }}
                        </div>
                        <div class="mt-1 text-[11px] text-slate-500">
                            {{ $role->users_count }} akun &middot; {{ $role->permissions_count }} izin
                        </div>
                    </button>
                @endforeach
            </div>

            @if ($selectedRole)
                <div class="mt-5 rounded-xl bg-slate-50/80 border border-slate-200/70 p-4">
                    <div class="flex items-start justify-between gap-3">
                        <div>
                            <div class="text-sm font-semibold text-slate-900">{{ $selectedRole->name }}</div>
                            <p class="mt-0.5 text-xs text-slate-500">{{ $selectedRole->description }}</p>
                        </div>
                        <code class="shrink-0 rounded-md bg-white px-2 py-0.5 text-[11px] font-medium text-slate-600 border border-slate-200">
                            {{ $selectedRole->slug }}
                        </code>
                    </div>

                    <div class="mt-3.5 flex flex-wrap gap-1.5">
                        @forelse ($selectedRole->permissions as $permission)
                            <span class="inline-flex items-center rounded-lg bg-white px-2.5 py-1 text-xs font-medium text-slate-700 border border-slate-200/90">
                                {{ $permission->slug }}
                            </span>
                        @empty
                            <span class="text-xs text-slate-400">Belum ada izin ditetapkan.</span>
                        @endforelse
                    </div>
                </div>
            @endif
        </div>

        {{-- Right Column: Recent Accounts & Foundation Readiness --}}
        <div class="lg:col-span-5 space-y-6">
            {{-- Active Accounts Preview --}}
            <div class="rounded-2xl border border-slate-200/80 bg-white p-6 shadow-2xs">
                <div class="pb-3.5 border-b border-slate-100">
                    <h3 class="text-base font-semibold text-slate-900">Akun Terdaftar</h3>
                    <p class="text-xs text-slate-500">Ringkasan pengguna awal di database AKSENTRA.</p>
                </div>

                <ul class="mt-3 divide-y divide-slate-100">
                    @foreach ($recentUsers as $account)
                        <li class="py-2.5 flex items-center justify-between gap-3">
                            <div class="flex items-center gap-3 min-w-0">
                                <span class="h-8 w-8 rounded-lg bg-slate-100 text-slate-700 text-xs font-semibold flex items-center justify-center shrink-0">
                                    {{ $account->initials() }}
                                </span>
                                <div class="min-w-0">
                                    <div class="text-sm font-medium text-slate-800 truncate">{{ $account->name }}</div>
                                    <div class="text-xs text-slate-500 truncate">{{ $account->email }}</div>
                                </div>
                            </div>
                            <span class="shrink-0 rounded-md bg-slate-100 px-2 py-0.5 text-[11px] font-medium text-slate-600">
                                {{ $account->roles->first()?->name ?? '—' }}
                            </span>
                        </li>
                    @endforeach
                </ul>
            </div>

            {{-- Foundation Readiness Checklist --}}
            <div class="rounded-2xl border border-slate-200/80 bg-white p-6 shadow-2xs">
                <h3 class="text-base font-semibold text-slate-900">Kesiapan Fondasi</h3>
                <p class="mt-0.5 text-xs text-slate-500">Komponen inti yang sudah aktif pada tahap ini.</p>

                <ul class="mt-4 space-y-2.5 text-xs">
                    @foreach ([
                        'Autentikasi sesi & proteksi akun nonaktif',
                        'Layout utama responsif (Sidebar, Navbar, Konten)',
                        'Sistem Role & Permission + Middleware + Gate',
                        'Identitas visual AKSENTRA konsisten (Tailwind v4)',
                    ] as $item)
                        <li class="flex items-center gap-2.5 text-slate-700">
                            <span class="h-5 w-5 rounded-full bg-emerald-50 text-emerald-600 flex items-center justify-center shrink-0">
                                <svg class="h-3.5 w-3.5" fill="none" viewBox="0 0 24 24" stroke-width="2.25" stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="m4.5 12.75 6 6 9-13.5" />
                                </svg>
                            </span>
                            <span>{{ $item }}</span>
                        </li>
                    @endforeach
                </ul>
            </div>
        </div>
    </section>
</div>
