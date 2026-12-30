<div class="space-y-6">
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
        <div>
            <div class="flex items-center gap-2">
                <h2 class="text-lg font-semibold text-slate-900">Dashboard Hasil Ujian</h2>
                <x-status-badge :type="$isManager ? 'primary' : 'info'" :label="$isManager ? 'Rekap Guru / Admin' : 'Hasil Siswa'" />
            </div>
            <p class="text-xs text-slate-500 mt-0.5">
                {{ $isManager ? 'Pantau capaian ujian, tingkat kelulusan KKM, dan jawaban esai yang menunggu koreksi.' : 'Lihat riwayat nilai kuis dan ujian Anda beserta status kelulusan KKM.' }}
            </p>
        </div>
        <a href="{{ route('exams.index') }}" class="rounded-xl border border-slate-200 bg-white px-4 py-2 text-xs font-semibold text-slate-700 hover:bg-slate-50">
            Lihat Jadwal Ujian
        </a>
    </div>

    <x-flash-banner />

    {{-- KPI Stats --}}
    <div class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-4 gap-4">
        <div class="rounded-2xl border border-slate-200/80 bg-white p-5 shadow-2xs">
            <div class="text-xs font-medium text-slate-500">Total Pengerjaan</div>
            <div class="mt-2 text-2xl font-semibold text-slate-900 tabular-nums">{{ $stats['total_attempts'] }}</div>
            <div class="mt-1 text-xs text-slate-400">Ujian &amp; kuis terkumpul</div>
        </div>
        <div class="rounded-2xl border border-slate-200/80 bg-white p-5 shadow-2xs">
            <div class="text-xs font-medium text-slate-500">Rata-rata Nilai</div>
            <div class="mt-2 text-2xl font-semibold text-aksentra-700 tabular-nums">{{ $stats['average_score'] }}</div>
            <div class="mt-1 text-xs text-slate-400">Skala 0 – 100</div>
        </div>
        <div class="rounded-2xl border border-slate-200/80 bg-white p-5 shadow-2xs">
            <div class="text-xs font-medium text-slate-500">Tingkat Ketuntasan</div>
            <div class="mt-2 text-2xl font-semibold text-emerald-600 tabular-nums">{{ $stats['pass_rate'] }}%</div>
            <div class="mt-1 text-xs text-slate-400">Memenuhi KKM ujian</div>
        </div>
        <div class="rounded-2xl border border-slate-200/80 bg-white p-5 shadow-2xs">
            <div class="text-xs font-medium text-slate-500">Menunggu Koreksi Esai</div>
            <div class="mt-2 text-2xl font-semibold text-amber-600 tabular-nums">{{ $stats['pending_essay'] }}</div>
            <div class="mt-1 text-xs text-slate-400">Perlu penilaian manual guru</div>
        </div>
    </div>

    {{-- Filters --}}
    <div class="rounded-2xl border border-slate-200/80 bg-white p-4 shadow-2xs">
        <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
            <select wire:model.live="examFilter" class="rounded-xl border border-slate-200 px-3 py-2 text-sm text-slate-700">
                <option value="">Semua Ujian / Kuis</option>
                @foreach ($exams as $ex) <option value="{{ $ex->id }}">{{ $ex->title }}</option> @endforeach
            </select>
            @if ($isManager)
                <select wire:model.live="classroomFilter" class="rounded-xl border border-slate-200 px-3 py-2 text-sm text-slate-700">
                    <option value="">Semua Kelas</option>
                    @foreach ($classrooms as $cls) <option value="{{ $cls->id }}">{{ $cls->name }}</option> @endforeach
                </select>
            @endif
            <select wire:model.live="statusFilter" class="rounded-xl border border-slate-200 px-3 py-2 text-sm text-slate-700">
                <option value="">Semua Status</option>
                <option value="graded">Selesai Dinilai</option>
                <option value="submitted">Menunggu Koreksi Esai</option>
            </select>
        </div>
    </div>

    {{-- Results Table --}}
    <div class="rounded-2xl border border-slate-200/80 bg-white shadow-2xs overflow-hidden">
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-slate-200 text-sm">
                <thead class="bg-slate-50/80 text-left text-xs font-semibold uppercase tracking-wider text-slate-500">
                    <tr>
                        @if ($isManager)
                            <th class="px-5 py-3.5">Siswa</th>
                        @endif
                        <th class="px-5 py-3.5">Ujian &amp; Mapel</th>
                        <th class="px-5 py-3.5">Skor PG / Esai</th>
                        <th class="px-5 py-3.5">Nilai Akhir</th>
                        <th class="px-5 py-3.5">Status</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse ($attempts as $attempt)
                        @php
                            $passed = (float) $attempt->percentage_score >= (float) ($attempt->exam?->passing_score ?? 75);
                        @endphp
                        <tr class="hover:bg-slate-50/60">
                            @if ($isManager)
                                <td class="px-5 py-3.5">
                                    <div class="font-semibold text-slate-900">{{ $attempt->student?->full_name }}</div>
                                    <div class="text-xs text-slate-500">NIS: {{ $attempt->student?->nis }}</div>
                                </td>
                            @endif
                            <td class="px-5 py-3.5">
                                <div class="font-semibold text-slate-900">{{ $attempt->exam?->title }}</div>
                                <div class="text-xs text-slate-500">{{ $attempt->exam?->subject?->name }} &middot; {{ $attempt->exam?->classroom?->name }}</div>
                            </td>
                            <td class="px-5 py-3.5 text-xs tabular-nums text-slate-600">
                                PG: <strong>{{ $attempt->auto_score }}</strong> &middot; Esai: <strong>{{ $attempt->manual_score }}</strong> (Maks {{ $attempt->max_possible_score }})
                            </td>
                            <td class="px-5 py-3.5 tabular-nums">
                                <span class="text-base font-bold {{ $passed ? 'text-emerald-600' : 'text-rose-600' }}">{{ $attempt->percentage_score }}</span>
                                <span class="text-xs text-slate-400">/ 100</span>
                            </td>
                            <td class="px-5 py-3.5 whitespace-nowrap">
                                @if ($attempt->status === 'submitted')
                                    <x-status-badge type="warning" label="Menunggu Koreksi Esai" />
                                @else
                                    <x-status-badge :type="$passed ? 'success' : 'danger'" :label="$passed ? 'Tuntas (KKM)' : 'Belum Tuntas'" />
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="{{ $isManager ? 5 : 4 }}" class="px-5 py-10 text-center text-sm text-slate-500">Belum ada hasil ujian yang tercatat.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="border-t border-slate-100 px-5 py-3">{{ $attempts->links() }}</div>
    </div>
</div>
