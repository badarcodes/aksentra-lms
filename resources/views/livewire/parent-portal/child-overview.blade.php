<div class="space-y-6">
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
        <div>
            <h2 class="text-lg font-semibold text-slate-900">Portal Orang Tua</h2>
            <p class="text-xs text-slate-500">Pantau kehadiran, hasil ujian, nilai mata pelajaran, rapor PDF, dan riwayat aktivitas akademik putra-putri Anda.</p>
        </div>

        @if ($children->count() > 1)
            <div class="flex items-center gap-2">
                @foreach ($children as $item)
                    <button
                        type="button"
                        wire:click="selectChild({{ $item->id }})"
                        class="rounded-xl px-3.5 py-2 text-xs font-semibold transition cursor-pointer {{ $child?->id === $item->id ? 'bg-aksentra-900 text-white' : 'border border-slate-200 bg-white text-slate-700 hover:bg-slate-50' }}"
                    >
                        {{ $item->full_name }}
                    </button>
                @endforeach
            </div>
        @endif
    </div>

    @if (! $child)
        <div class="rounded-2xl border border-dashed border-slate-300 bg-white p-10 text-center text-sm text-slate-500">
            Akun Anda belum terhubung dengan data siswa mana pun. Silakan hubungi administrator sekolah.
        </div>
    @else
        @php $activeEnrollment = $child->enrollments->where('status', 'aktif')->first(); @endphp

        {{-- Child Profile Card --}}
        <div class="rounded-2xl bg-aksentra-900 text-white p-6 shadow-sm flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
            <div>
                <div class="text-xs text-sky-300 font-medium">Data Anak Terhubung</div>
                <h3 class="mt-0.5 text-xl font-semibold">{{ $child->full_name }}</h3>
                <p class="mt-1 text-xs text-slate-300">
                    NIS: {{ $child->nis }} &middot; NISN: {{ $child->nisn }}
                    @if ($activeEnrollment)
                        &middot; Kelas {{ $activeEnrollment->classroom?->name }} ({{ $activeEnrollment->academicYear?->name }})
                    @endif
                </p>
            </div>
            <div class="flex gap-3">
                <div class="rounded-xl bg-white/10 px-4 py-2.5 text-center ring-1 ring-white/15">
                    <div class="text-[10px] uppercase text-slate-300">Kehadiran</div>
                    <div class="text-lg font-bold text-emerald-300 tabular-nums">{{ $attendanceSummary['rate'] }}%</div>
                </div>
                <div class="rounded-xl bg-white/10 px-4 py-2.5 text-center ring-1 ring-white/15">
                    <div class="text-[10px] uppercase text-slate-300">Rata-rata Nilai</div>
                    <div class="text-lg font-bold text-sky-300 tabular-nums">{{ $finalGrades->isNotEmpty() ? number_format((float)$finalGrades->avg('final_score'), 2) : '—' }}</div>
                </div>
            </div>
        </div>

        {{-- Attendance Summary --}}
        <div class="grid grid-cols-2 sm:grid-cols-4 gap-4">
            <div class="rounded-2xl border border-slate-200/80 bg-white p-4 shadow-2xs"><div class="text-xs text-slate-500">Hadir</div><div class="mt-1 text-2xl font-semibold text-emerald-600 tabular-nums">{{ $attendanceSummary['hadir'] }}</div></div>
            <div class="rounded-2xl border border-slate-200/80 bg-white p-4 shadow-2xs"><div class="text-xs text-slate-500">Sakit</div><div class="mt-1 text-2xl font-semibold text-amber-600 tabular-nums">{{ $attendanceSummary['sakit'] }}</div></div>
            <div class="rounded-2xl border border-slate-200/80 bg-white p-4 shadow-2xs"><div class="text-xs text-slate-500">Izin</div><div class="mt-1 text-2xl font-semibold text-sky-600 tabular-nums">{{ $attendanceSummary['izin'] }}</div></div>
            <div class="rounded-2xl border border-slate-200/80 bg-white p-4 shadow-2xs"><div class="text-xs text-slate-500">Alfa</div><div class="mt-1 text-2xl font-semibold text-rose-600 tabular-nums">{{ $attendanceSummary['alfa'] }}</div></div>
        </div>

        <div class="grid grid-cols-1 lg:grid-cols-12 gap-6">
            {{-- Report Cards & Final Grades --}}
            <div class="lg:col-span-7 space-y-5">
                <div class="rounded-2xl border border-slate-200/80 bg-white p-5 shadow-2xs space-y-3">
                    <h4 class="text-sm font-semibold text-slate-900">Rapor Tersedia (Unduh PDF)</h4>
                    @forelse ($reportCards as $rc)
                        <div class="rounded-xl border border-slate-200/80 p-3.5 flex flex-wrap items-center justify-between gap-2 text-xs">
                            <div>
                                <div class="font-semibold text-slate-900">{{ $rc->academicYear?->name }} &middot; {{ $rc->semester?->name }}</div>
                                <div class="text-slate-500">Kelas {{ $rc->classroom?->name }} &middot; Rata-rata: <strong>{{ $rc->average_score }}</strong> @if($rc->rank_in_class) (#{{ $rc->rank_in_class }}) @endif</div>
                            </div>
                            <a href="{{ route('reports.pdf.download', $rc) }}" class="rounded-lg bg-aksentra-900 px-3 py-1.5 font-semibold text-white hover:bg-aksentra-800">
                                Unduh PDF
                            </a>
                        </div>
                    @empty
                        <p class="text-xs text-slate-400">Belum ada rapor yang dipublikasikan.</p>
                    @endforelse
                </div>

                <div class="rounded-2xl border border-slate-200/80 bg-white p-5 shadow-2xs space-y-3">
                    <h4 class="text-sm font-semibold text-slate-900">Hasil Ujian &amp; Nilai Mata Pelajaran</h4>
                    @forelse ($finalGrades as $fg)
                        <div class="rounded-xl bg-slate-50 px-3.5 py-2.5 flex items-center justify-between text-xs">
                            <div>
                                <div class="font-semibold text-slate-900">{{ $fg->subject?->name }}</div>
                                <div class="text-slate-500">Tugas {{ $fg->assignment_score }} &middot; Kuis {{ $fg->quiz_score }} &middot; UTS {{ $fg->midterm_score }} &middot; UAS {{ $fg->final_exam_score }}</div>
                            </div>
                            <x-status-badge :type="$fg->is_passed ? 'success' : 'danger'" :label="$fg->final_score.' ('.$fg->predicate.')'" />
                        </div>
                    @empty
                        <p class="text-xs text-slate-400">Belum ada nilai akhir mata pelajaran.</p>
                    @endforelse
                </div>
            </div>

            {{-- Academic Activity Timeline --}}
            <div class="lg:col-span-5 space-y-5">
                <div class="rounded-2xl border border-slate-200/80 bg-white p-5 shadow-2xs space-y-3">
                    <h4 class="text-sm font-semibold text-slate-900">Riwayat Aktivitas Akademik Siswa</h4>
                    <div class="space-y-2.5 text-xs">
                        @foreach ($recentAttendances as $att)
                            <div class="rounded-xl border border-slate-200/70 p-3 flex items-center justify-between gap-2">
                                <div>
                                    <div class="font-semibold text-slate-800">Absensi {{ $att->attendance_type === 'daily' ? 'Harian' : ($att->subject?->name ?? 'Mapel') }}</div>
                                    <div class="text-slate-500">{{ $att->attendance_date->format('d M Y') }} {{ $att->notes ? '· '.$att->notes : '' }}</div>
                                </div>
                                <x-status-badge :type="$att->status === 'hadir' ? 'success' : ($att->status === 'alfa' ? 'danger' : 'warning')" :label="ucfirst($att->status)" />
                            </div>
                        @endforeach

                        @foreach ($examAttempts as $ex)
                            <div class="rounded-xl border border-slate-200/70 p-3 flex items-center justify-between gap-2">
                                <div>
                                    <div class="font-semibold text-slate-800">Ujian: {{ $ex->exam?->title }}</div>
                                    <div class="text-slate-500">{{ $ex->submitted_at?->format('d M Y H:i') }}</div>
                                </div>
                                <x-status-badge type="primary" :label="'Nilai '.$ex->percentage_score" />
                            </div>
                        @endforeach

                        @foreach ($academicHistories as $hist)
                            <div class="rounded-xl border border-slate-200/70 p-3 flex items-center justify-between gap-2">
                                <div>
                                    <div class="font-semibold text-slate-800">Riwayat {{ $hist->academicYear?->name }} ({{ $hist->semester?->name }})</div>
                                    <div class="text-slate-500">Rata-rata: {{ $hist->average_score ?? '—' }} &middot; Kelas {{ $hist->classroom?->name }}</div>
                                </div>
                                <x-status-badge type="info" :label="str_replace('_', ' ', ucfirst($hist->status))" />
                            </div>
                        @endforeach
                    </div>
                </div>
            </div>
        </div>
    @endif
</div>
