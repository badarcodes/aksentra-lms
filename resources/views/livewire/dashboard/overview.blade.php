<div class="space-y-6">
    {{-- Welcome Banner --}}
    <section class="relative overflow-hidden rounded-2xl bg-aksentra-900 text-white p-6 sm:p-7 shadow-sm">
        <div class="pointer-events-none absolute -right-16 -top-16 h-56 w-56 rounded-full bg-aksentra-500/25 blur-3xl"></div>
        <div class="pointer-events-none absolute -bottom-20 right-24 h-48 w-48 rounded-full bg-sky-400/15 blur-3xl"></div>

        <div class="relative z-10 flex flex-col md:flex-row md:items-center md:justify-between gap-4">
            <div class="space-y-1.5">
                @php
                    $personaBadge = match($dashboardPersona) {
                        'administrator' => 'Dashboard Administrator',
                        'principal' => 'Dashboard Kepala Sekolah',
                        'teacher' => 'Dashboard Guru / Pengajar',
                        'parent' => 'Dashboard Orang Tua / Wali',
                        default => 'Dashboard Siswa',
                    };
                @endphp
                <div class="inline-flex items-center gap-2 rounded-full bg-white/10 px-3 py-1 text-xs font-medium text-sky-200 ring-1 ring-white/15">
                    <span>{{ $personaBadge }}</span>
                    @if ($user?->identity_number)
                        <span class="text-white/40">&bull;</span>
                        <span>{{ $user->identity_number }}</span>
                    @endif
                </div>

                <h2 class="text-xl sm:text-2xl font-semibold tracking-tight">
                    Selamat datang, {{ $user?->name }}
                </h2>
                <p class="text-sm text-slate-300 max-w-2xl">
                    @if ($dashboardPersona === 'principal')
                        Ringkasan eksekutif kehadiran sekolah, capaian akademik, ujian, dan komunikasi AKSENTRA.
                    @elseif ($dashboardPersona === 'teacher')
                        Kelola kelas LMS, materi, tugas, ujian, koreksi esai, dan absensi pertemuan dari satu pusat kendali.
                    @elseif ($dashboardPersona === 'parent')
                        Pantau perkembangan belajar, kehadiran, nilai, dan rapor putra-putri Anda secara real-time.
                    @elseif ($dashboardPersona === 'student')
                        Lanjutkan materi pembelajaran, ikuti jadwal ujian, dan pantau kehadiran serta nilai akademik Anda.
                    @else
                        Kendali penuh master data akademik, LMS, ujian, absensi, komunikasi, dan hak akses RBAC AKSENTRA.
                    @endif
                </p>
            </div>

            <div class="shrink-0 rounded-xl border border-white/10 bg-white/5 px-4 py-3 text-left md:text-right backdrop-blur-xs">
                <div class="text-[11px] uppercase tracking-wider text-slate-400">Periode Aktif</div>
                <div class="mt-0.5 text-sm font-semibold text-white">
                    TA {{ $activeYear?->name ?? config('aksentra.academic_year') }} &middot; {{ $activeSemester ? ucfirst($activeSemester->type) : config('aksentra.semester') }}
                </div>
                <div class="mt-1 text-xs text-emerald-300">
                    {{ $stats['total_courses'] }} Kelas Online Aktif
                </div>
            </div>
        </div>
    </section>

    {{-- Persona-Specific KPI Cards --}}
    @if ($dashboardPersona === 'principal')
        <section class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-4 gap-4">
            <div class="rounded-2xl border border-slate-200/80 bg-white p-5 shadow-2xs">
                <span class="text-xs font-medium text-slate-500">Total Siswa &amp; Guru</span>
                <div class="mt-2 text-2xl font-semibold text-slate-900 tabular-nums">{{ $stats['active_students'] }} <span class="text-sm font-normal text-slate-400">siswa</span></div>
                <p class="mt-1 text-xs text-slate-500">{{ $stats['total_teachers'] }} guru &middot; {{ $stats['total_classrooms'] }} kelas aktif</p>
            </div>
            <a href="{{ route('attendance.index') }}" class="rounded-2xl border border-slate-200/80 bg-white p-5 shadow-2xs hover:border-aksentra-200 block">
                <span class="text-xs font-medium text-slate-500">Kehadiran Hari Ini</span>
                <div class="mt-2 text-2xl font-semibold text-emerald-600 tabular-nums">{{ $stats['student_attendance_rate_today'] }}%</div>
                <p class="mt-1 text-xs text-slate-500">Kehadiran guru: {{ $stats['teacher_attendance_rate_today'] }}%</p>
            </a>
            <a href="{{ route('exams.results') }}" class="rounded-2xl border border-slate-200/80 bg-white p-5 shadow-2xs hover:border-aksentra-200 block">
                <span class="text-xs font-medium text-slate-500">Rata-rata Ujian Sekolah</span>
                <div class="mt-2 text-2xl font-semibold text-aksentra-700 tabular-nums">{{ $stats['avg_exam_score'] }}</div>
                <p class="mt-1 text-xs text-slate-500">{{ $stats['pending_essay_count'] }} esai menunggu koreksi</p>
            </a>
            <a href="{{ route('reports.center') }}" class="rounded-2xl border border-slate-200/80 bg-white p-5 shadow-2xs hover:border-aksentra-200 block">
                <span class="text-xs font-medium text-slate-500">Ketuntasan KKM &amp; Rapor</span>
                <div class="mt-2 text-2xl font-semibold text-slate-900 tabular-nums">{{ $principalAnalytics['pass_rate'] ?? 100 }}%</div>
                <p class="mt-1 text-xs text-aksentra-600">{{ $stats['published_reports'] }} rapor &middot; Ekspor PDF/Excel &rarr;</p>
            </a>
        </section>

        {{-- Executive Academic Analytics per Class (Principal) --}}
        <section class="rounded-2xl border border-slate-200/80 bg-white p-6 shadow-2xs space-y-4">
            <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2 border-b border-slate-100 pb-3">
                <div>
                    <h3 class="text-base font-semibold text-slate-900">Statistik Akademik per Rombongan Belajar</h3>
                    <p class="text-xs text-slate-500">Perbandingan okupansi kelas, tingkat kehadiran, dan rata-rata nilai akhir seluruh kelas aktif.</p>
                </div>
                <div class="flex gap-2">
                    <a href="{{ route('reports.center') }}" class="rounded-xl bg-aksentra-900 px-3.5 py-2 text-xs font-semibold text-white hover:bg-aksentra-800">Pusat Laporan (PDF/Excel)</a>
                    <a href="{{ route('admin.activity-logs') }}" class="rounded-xl border border-slate-200 px-3.5 py-2 text-xs font-semibold text-slate-700 hover:bg-slate-50">Log Aktivitas</a>
                </div>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                @foreach ($principalAnalytics['class_stats'] ?? [] as $cls)
                    <div class="rounded-xl border border-slate-200/80 bg-slate-50/50 p-4 space-y-2.5">
                        <div class="flex items-center justify-between">
                            <span class="font-semibold text-slate-900">{{ $cls['name'] }}</span>
                            <span class="text-xs text-slate-500">{{ $cls['students'] }}/{{ $cls['capacity'] }} siswa</span>
                        </div>
                        <div class="space-y-1">
                            <div class="flex justify-between text-[11px]"><span class="text-slate-500">Kehadiran</span><span class="font-semibold text-emerald-700">{{ $cls['attendance_rate'] }}%</span></div>
                            <div class="h-1.5 w-full rounded-full bg-slate-200 overflow-hidden"><div class="h-full bg-emerald-500" style="width: {{ min(100, $cls['attendance_rate']) }}%"></div></div>
                        </div>
                        <div class="flex items-center justify-between text-xs pt-1 border-t border-slate-200/70">
                            <span class="text-slate-500">Rata-rata Nilai</span>
                            <span class="font-bold text-aksentra-700 tabular-nums">{{ $cls['avg_grade'] > 0 ? $cls['avg_grade'] : '—' }}</span>
                        </div>
                    </div>
                @endforeach
            </div>
        </section>

    @elseif ($dashboardPersona === 'teacher')
        <section class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-4 gap-4">
            <a href="{{ route('lms.courses.index') }}" class="rounded-2xl border border-slate-200/80 bg-white p-5 shadow-2xs hover:border-aksentra-200 block">
                <span class="text-xs font-medium text-slate-500">Kelas Online Diampu</span>
                <div class="mt-2 text-2xl font-semibold text-slate-900 tabular-nums">{{ $teacherData['my_courses'] ?? 0 }}</div>
                <p class="mt-1 text-xs text-aksentra-600">Kelola materi &amp; diskusi &rarr;</p>
            </a>
            <a href="{{ route('exams.index') }}" class="rounded-2xl border border-slate-200/80 bg-white p-5 shadow-2xs hover:border-aksentra-200 block">
                <span class="text-xs font-medium text-slate-500">Ujian / Kuis Aktif</span>
                <div class="mt-2 text-2xl font-semibold text-aksentra-700 tabular-nums">{{ $teacherData['upcoming_exams'] ?? 0 }}</div>
                <p class="mt-1 text-xs text-slate-500">{{ $stats['pending_essay_count'] }} esai perlu dikoreksi</p>
            </a>
            <a href="{{ route('grading.index') }}" class="rounded-2xl border border-slate-200/80 bg-white p-5 shadow-2xs hover:border-aksentra-200 block">
                <span class="text-xs font-medium text-slate-500">Tugas Menunggu Nilai</span>
                <div class="mt-2 text-2xl font-semibold text-amber-600 tabular-nums">{{ $teacherData['pending_submissions'] ?? 0 }}</div>
                <p class="mt-1 text-xs text-slate-500">Pengolahan nilai akhir &rarr;</p>
            </a>
            <a href="{{ route('attendance.index') }}" class="rounded-2xl border border-slate-200/80 bg-white p-5 shadow-2xs hover:border-aksentra-200 block">
                <span class="text-xs font-medium text-slate-500">Absensi Pertemuan</span>
                <div class="mt-2 text-2xl font-semibold text-emerald-600 tabular-nums">{{ $stats['student_attendance_rate_today'] }}%</div>
                <p class="mt-1 text-xs text-slate-500">Catat kehadiran siswa &rarr;</p>
            </a>
        </section>

    @elseif ($dashboardPersona === 'student')
        <section class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-4 gap-4">
            <a href="{{ route('lms.courses.index') }}" class="rounded-2xl border border-slate-200/80 bg-white p-5 shadow-2xs hover:border-aksentra-200 block">
                <span class="text-xs font-medium text-slate-500">Kelas Online (LMS)</span>
                <div class="mt-2 text-2xl font-semibold text-slate-900">Buka LMS</div>
                <p class="mt-1 text-xs text-aksentra-600">Pelajari materi &amp; kumpulkan tugas &rarr;</p>
            </a>
            <a href="{{ route('attendance.index') }}" class="rounded-2xl border border-slate-200/80 bg-white p-5 shadow-2xs hover:border-aksentra-200 block">
                <span class="text-xs font-medium text-slate-500">Kehadiran Saya</span>
                <div class="mt-2 text-2xl font-semibold text-emerald-600 tabular-nums">{{ $studentData['attendance_rate'] ?? 100 }}%</div>
                <p class="mt-1 text-xs text-slate-500">Lihat rekap absensi &rarr;</p>
            </a>
            <a href="{{ route('exams.index') }}" class="rounded-2xl border border-slate-200/80 bg-white p-5 shadow-2xs hover:border-aksentra-200 block">
                <span class="text-xs font-medium text-slate-500">Ujian Dikerjakan</span>
                <div class="mt-2 text-2xl font-semibold text-aksentra-700 tabular-nums">{{ $studentData['exams_taken'] ?? 0 }}</div>
                <p class="mt-1 text-xs text-slate-500">Jadwal &amp; hasil ujian &rarr;</p>
            </a>
            <a href="{{ route('reports.index') }}" class="rounded-2xl border border-slate-200/80 bg-white p-5 shadow-2xs hover:border-aksentra-200 block">
                <span class="text-xs font-medium text-slate-500">Rata-rata Nilai</span>
                <div class="mt-2 text-2xl font-semibold text-slate-900 tabular-nums">{{ ($studentData['avg_grade'] ?? 0) > 0 ? $studentData['avg_grade'] : '—' }}</div>
                <p class="mt-1 text-xs text-slate-500">Unduh rapor PDF &rarr;</p>
            </a>
        </section>

    @elseif ($dashboardPersona === 'parent')
        @php $primaryChild = $parentData['primary_child'] ?? null; @endphp
        <section class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-4 gap-4">
            <a href="{{ route('parent.portal') }}" class="rounded-2xl border border-slate-200/80 bg-white p-5 shadow-2xs hover:border-aksentra-200 block">
                <span class="text-xs font-medium text-slate-500">Anak Terhubung</span>
                <div class="mt-2 text-lg font-semibold text-slate-900 truncate">{{ $primaryChild?->full_name ?? 'Belum terhubung' }}</div>
                <p class="mt-1 text-xs text-aksentra-600">Buka Portal Orang Tua &rarr;</p>
            </a>
            <div class="rounded-2xl border border-slate-200/80 bg-white p-5 shadow-2xs">
                <span class="text-xs font-medium text-slate-500">Kehadiran Anak</span>
                <div class="mt-2 text-2xl font-semibold text-emerald-600 tabular-nums">{{ $parentData['child_attendance_rate'] ?? 100 }}%</div>
                <p class="mt-1 text-xs text-slate-500">Rekap hadir harian &amp; mapel</p>
            </div>
            <div class="rounded-2xl border border-slate-200/80 bg-white p-5 shadow-2xs">
                <span class="text-xs font-medium text-slate-500">Rata-rata Nilai Anak</span>
                <div class="mt-2 text-2xl font-semibold text-aksentra-700 tabular-nums">{{ ($parentData['child_avg_grade'] ?? 0) > 0 ? $parentData['child_avg_grade'] : '—' }}</div>
                <p class="mt-1 text-xs text-slate-500">Nilai akhir semester aktif</p>
            </div>
            <a href="{{ route('parent.portal') }}" class="rounded-2xl border border-slate-200/80 bg-white p-5 shadow-2xs hover:border-aksentra-200 block">
                <span class="text-xs font-medium text-slate-500">Rapor Tersedia</span>
                <div class="mt-2 text-2xl font-semibold text-slate-900 tabular-nums">{{ $parentData['child_reports_count'] ?? 0 }}</div>
                <p class="mt-1 text-xs text-slate-500">Unduh rapor PDF anak &rarr;</p>
            </a>
        </section>

    @else
        {{-- Administrator KPI Cards --}}
        <section class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-4 gap-4">
            <a href="{{ route('academic.students') }}" class="rounded-2xl border border-slate-200/80 bg-white p-5 shadow-2xs hover:border-aksentra-200 transition block">
                <div class="flex items-center justify-between">
                    <span class="text-xs font-medium text-slate-500">Total Siswa</span>
                    <span class="h-9 w-9 rounded-xl bg-aksentra-50 text-aksentra-600 flex items-center justify-center"><x-nav-icon name="academic-cap" class="h-4 w-4" /></span>
                </div>
                <div class="mt-3 text-2xl font-semibold tracking-tight text-slate-900 tabular-nums">{{ $stats['total_students'] }}</div>
                <p class="mt-1 text-xs text-slate-500"><span class="font-medium text-emerald-600">{{ $stats['active_students'] }} aktif</span> &middot; Hadir {{ $stats['student_attendance_rate_today'] }}%</p>
            </a>

            <a href="{{ route('academic.staff') }}" class="rounded-2xl border border-slate-200/80 bg-white p-5 shadow-2xs hover:border-aksentra-200 transition block">
                <div class="flex items-center justify-between">
                    <span class="text-xs font-medium text-slate-500">Guru &amp; Tendik</span>
                    <span class="h-9 w-9 rounded-xl bg-sky-50 text-sky-600 flex items-center justify-center"><x-nav-icon name="briefcase" class="h-4 w-4" /></span>
                </div>
                <div class="mt-3 text-2xl font-semibold tracking-tight text-slate-900 tabular-nums">{{ $stats['total_staff'] }}</div>
                <p class="mt-1 text-xs text-slate-500">{{ $stats['total_teachers'] }} guru &middot; Hadir {{ $stats['teacher_attendance_rate_today'] }}%</p>
            </a>

            <a href="{{ route('academic.classrooms') }}" class="rounded-2xl border border-slate-200/80 bg-white p-5 shadow-2xs hover:border-aksentra-200 transition block">
                <div class="flex items-center justify-between">
                    <span class="text-xs font-medium text-slate-500">Kelas &amp; Mapel</span>
                    <span class="h-9 w-9 rounded-xl bg-teal-50 text-teal-600 flex items-center justify-center"><x-nav-icon name="building" class="h-4 w-4" /></span>
                </div>
                <div class="mt-3 text-2xl font-semibold tracking-tight text-slate-900 tabular-nums">{{ $stats['total_classrooms'] }}</div>
                <p class="mt-1 text-xs text-slate-500">{{ $stats['total_subjects'] }} mapel &middot; {{ $stats['total_courses'] }} kelas LMS</p>
            </a>

            <div class="rounded-2xl border border-slate-200/80 bg-white p-5 shadow-2xs">
                <div class="flex items-center justify-between">
                    <span class="text-xs font-medium text-slate-500">RBAC &amp; Akun Sistem</span>
                    <span class="h-9 w-9 rounded-xl bg-emerald-50 text-emerald-600 flex items-center justify-center"><x-nav-icon name="shield" class="h-4 w-4" /></span>
                </div>
                <div class="mt-3 text-2xl font-semibold tracking-tight text-slate-900 tabular-nums">{{ $stats['total_users'] }}</div>
                <p class="mt-1 text-xs text-slate-500">{{ $stats['total_roles'] }} role &middot; {{ $stats['total_permissions'] }} permission</p>
            </div>
        </section>
    @endif

    {{-- Shared Announcements & Calendar Strip --}}
    <section class="grid grid-cols-1 lg:grid-cols-12 gap-6">
        <div class="lg:col-span-7 rounded-2xl border border-slate-200/80 bg-white p-6 shadow-2xs space-y-4">
            <div class="flex items-center justify-between border-b border-slate-100 pb-3">
                <h3 class="text-base font-semibold text-slate-900">Pengumuman Terbaru</h3>
                <a href="{{ route('announcements.index') }}" class="text-xs font-semibold text-aksentra-600 hover:underline">Lihat Semua &rarr;</a>
            </div>
            @forelse ($recentAnnouncements as $ann)
                <div class="rounded-xl border border-slate-200/70 p-3.5 space-y-1">
                    <div class="flex items-center gap-2">
                        <x-status-badge type="primary" :label="ucfirst($ann->category)" />
                        <span class="text-[11px] text-slate-400">{{ $ann->published_at?->diffForHumans() }}</span>
                    </div>
                    <div class="text-sm font-semibold text-slate-900">{{ $ann->title }}</div>
                    <p class="text-xs text-slate-600 line-clamp-2">{{ $ann->content }}</p>
                </div>
            @empty
                <p class="text-xs text-slate-400">Belum ada pengumuman sekolah.</p>
            @endforelse
        </div>

        <div class="lg:col-span-5 rounded-2xl border border-slate-200/80 bg-white p-6 shadow-2xs space-y-4">
            <div class="flex items-center justify-between border-b border-slate-100 pb-3">
                <h3 class="text-base font-semibold text-slate-900">Agenda Kalender Terdekat</h3>
                <a href="{{ route('calendar.index') }}" class="text-xs font-semibold text-aksentra-600 hover:underline">Buka Kalender &rarr;</a>
            </div>
            @forelse ($upcomingEvents as $ev)
                <div class="rounded-xl bg-slate-50 px-3.5 py-2.5 flex items-center justify-between gap-3 text-xs">
                    <div class="min-w-0">
                        <div class="font-semibold text-slate-900 truncate">{{ $ev->title }}</div>
                        <div class="text-slate-500">{{ $ev->start_date->format('d M Y') }} @if($ev->location) &middot; {{ $ev->location }} @endif</div>
                    </div>
                    <x-status-badge :type="$ev->category === 'libur' ? 'danger' : ($ev->category === 'ujian' ? 'primary' : 'info')" :label="ucfirst($ev->category)" />
                </div>
            @empty
                <p class="text-xs text-slate-400">Belum ada agenda kalender mendatang.</p>
            @endforelse
        </div>
    </section>

    {{-- Administrator-only RBAC Inspector --}}
    @if ($dashboardPersona === 'administrator')
        <section class="rounded-2xl border border-slate-200/80 bg-white p-6 shadow-2xs">
            <div class="pb-4 border-b border-slate-100">
                <h3 class="text-base font-semibold text-slate-900">Struktur Role &amp; Permission AKSENTRA</h3>
                <p class="text-xs text-slate-500">Pilih peran untuk meninjau cakupan izin sistem.</p>
            </div>
            <div class="mt-4 grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-6 gap-2.5">
                @foreach ($roles as $role)
                    @php $isSelected = $selectedRole && $selectedRole->id === $role->id; @endphp
                    <button type="button" wire:click="selectRole({{ $role->id }})" class="text-left rounded-xl border p-3 transition cursor-pointer {{ $isSelected ? 'border-aksentra-500 bg-aksentra-50/70' : 'border-slate-200 bg-white hover:bg-slate-50' }}">
                        <div class="text-xs font-semibold text-slate-800 truncate">{{ $role->name }}</div>
                        <div class="mt-1 text-[11px] text-slate-500">{{ $role->users_count }} akun &middot; {{ $role->permissions_count }} izin</div>
                    </button>
                @endforeach
            </div>
            @if ($selectedRole)
                <div class="mt-4 flex flex-wrap gap-1.5">
                    @foreach ($selectedRole->permissions as $permission)
                        <span class="rounded-lg bg-slate-50 px-2.5 py-1 text-xs font-medium text-slate-700 border border-slate-200">{{ $permission->slug }}</span>
                    @endforeach
                </div>
            @endif
        </section>
    @endif
</div>
