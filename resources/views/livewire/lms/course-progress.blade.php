<div class="space-y-5">
    @if ($canManage)
        <div class="rounded-2xl border border-slate-200/80 bg-white shadow-2xs overflow-hidden">
            <div class="border-b border-slate-100 px-5 py-4">
                <h3 class="text-base font-semibold text-slate-900">Progres Pembelajaran Seluruh Siswa</h3>
                <p class="text-xs text-slate-500">Rekap ketuntasan materi dan pengumpulan tugas siswa pada kelas {{ $course->classroom?->name }}.</p>
            </div>
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-slate-200 text-sm">
                    <thead class="bg-slate-50/80 text-left text-xs font-semibold uppercase tracking-wider text-slate-500">
                        <tr>
                            <th class="px-5 py-3.5">Siswa</th>
                            <th class="px-5 py-3.5">Progres Materi</th>
                            <th class="px-5 py-3.5">Tugas Dikumpulkan</th>
                            <th class="px-5 py-3.5">Rata-rata Nilai</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse ($studentRows as $row)
                            <tr class="hover:bg-slate-50/60">
                                <td class="px-5 py-3.5">
                                    <div class="font-semibold text-slate-900">{{ $row['student']->full_name }}</div>
                                    <div class="text-xs text-slate-500">NIS: {{ $row['student']->nis }}</div>
                                </td>
                                <td class="px-5 py-3.5 w-64">
                                    <div class="flex items-center justify-between text-xs mb-1">
                                        <span>{{ $row['completed_materials'] }}/{{ $row['total_materials'] }} materi</span>
                                        <span class="font-semibold text-aksentra-700">{{ $row['percentage'] }}%</span>
                                    </div>
                                    <div class="h-2 w-full rounded-full bg-slate-100 overflow-hidden">
                                        <div class="h-full rounded-full bg-aksentra-600" style="width: {{ $row['percentage'] }}%"></div>
                                    </div>
                                </td>
                                <td class="px-5 py-3.5 text-xs tabular-nums text-slate-700">
                                    {{ $row['submitted_assignments'] }} / {{ $row['total_assignments'] }} tugas
                                </td>
                                <td class="px-5 py-3.5 text-xs font-semibold tabular-nums text-slate-900">
                                    {{ $row['average_score'] !== null ? number_format($row['average_score'], 2) : '—' }}
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="4" class="px-5 py-8 text-center text-sm text-slate-500">Belum ada siswa terdaftar di kelas ini.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    @else
        <div class="rounded-2xl border border-slate-200/80 bg-white p-6 shadow-2xs space-y-5">
            <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 pb-4 border-b border-slate-100">
                <div>
                    <h3 class="text-base font-semibold text-slate-900">Status Materi Pembelajaran Anda</h3>
                    <p class="text-xs text-slate-500">Daftar materi yang sudah dan belum Anda pelajari pada kelas ini.</p>
                </div>
                <div class="text-right">
                    <div class="text-xl font-semibold text-aksentra-700 tabular-nums">{{ $myProgress['percentage'] ?? 0 }}%</div>
                    <div class="text-xs text-slate-500">{{ $myProgress['completed'] ?? 0 }} / {{ $myProgress['total'] ?? 0 }} selesai</div>
                </div>
            </div>

            <div class="divide-y divide-slate-100">
                @forelse ($myMaterials as $material)
                    @php $done = in_array($material->id, $myCompletedIds, true); @endphp
                    <div class="py-3 flex items-center justify-between gap-3">
                        <div>
                            <div class="text-xs text-slate-400">Bab {{ $material->chapter_number }} &middot; Pertemuan {{ $material->meeting_number }}</div>
                            <div class="text-sm font-medium text-slate-900">{{ $material->title }}</div>
                        </div>
                        <x-status-badge :type="$done ? 'success' : 'warning'" :label="$done ? 'Sudah Dipelajari' : 'Belum Dipelajari'" />
                    </div>
                @empty
                    <p class="py-6 text-center text-sm text-slate-500">Belum ada materi yang dipublikasikan.</p>
                @endforelse
            </div>
        </div>
    @endif
</div>
