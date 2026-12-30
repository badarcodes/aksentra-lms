<div class="space-y-5">
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
        <div>
            <h2 class="text-lg font-semibold text-slate-900">Penilaian &amp; Pengolahan Nilai Akhir</h2>
            <p class="text-xs text-slate-500">Rekap nilai tugas LMS, kuis, UTS, dan UAS berdasarkan bobot komponen untuk menghasilkan nilai akhir.</p>
        </div>
    </div>

    <x-flash-banner />

    <div class="flex items-center gap-2 border-b border-slate-200">
        <button type="button" wire:click="$set('activeTab', 'grades')" class="px-4 py-2.5 text-xs font-semibold border-b-2 cursor-pointer {{ $activeTab === 'grades' ? 'border-aksentra-600 text-aksentra-700' : 'border-transparent text-slate-500' }}">
            Rekap &amp; Nilai Akhir
        </button>
        <button type="button" wire:click="$set('activeTab', 'weights')" class="px-4 py-2.5 text-xs font-semibold border-b-2 cursor-pointer {{ $activeTab === 'weights' ? 'border-aksentra-600 text-aksentra-700' : 'border-transparent text-slate-500' }}">
            Komponen &amp; Bobot Penilaian
        </button>
    </div>

    @if ($activeTab === 'grades')
        <div class="rounded-2xl border border-slate-200/80 bg-white p-4 shadow-2xs space-y-3">
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-3">
                <select wire:model.live="academic_year_id" class="rounded-xl border border-slate-200 px-3 py-2 text-sm">
                    @foreach ($academicYears as $ay) <option value="{{ $ay->id }}">{{ $ay->name }}</option> @endforeach
                </select>
                <select wire:model.live="semester_id" class="rounded-xl border border-slate-200 px-3 py-2 text-sm">
                    @foreach ($semesters as $sem) <option value="{{ $sem->id }}">{{ $sem->name }}</option> @endforeach
                </select>
                <select wire:model.live="classroom_id" class="rounded-xl border border-slate-200 px-3 py-2 text-sm">
                    @foreach ($classrooms as $cls) <option value="{{ $cls->id }}">{{ $cls->name }}</option> @endforeach
                </select>
                <select wire:model.live="subject_id" class="rounded-xl border border-slate-200 px-3 py-2 text-sm">
                    @foreach ($subjects as $sub) <option value="{{ $sub->id }}">{{ $sub->name }}</option> @endforeach
                </select>
                <button type="button" wire:click="processGrades" class="rounded-xl bg-aksentra-900 px-4 py-2 text-xs font-semibold text-white hover:bg-aksentra-800 cursor-pointer">
                    Hitung &amp; Proses Nilai Akhir
                </button>
            </div>
        </div>

        <div class="rounded-2xl border border-slate-200/80 bg-white shadow-2xs overflow-hidden">
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-slate-200 text-sm">
                    <thead class="bg-slate-50/80 text-left text-xs font-semibold uppercase tracking-wider text-slate-500">
                        <tr>
                            <th class="px-5 py-3.5">Siswa</th>
                            <th class="px-5 py-3.5">Tugas</th>
                            <th class="px-5 py-3.5">Kuis</th>
                            <th class="px-5 py-3.5">UTS</th>
                            <th class="px-5 py-3.5">UAS</th>
                            <th class="px-5 py-3.5">Nilai Akhir</th>
                            <th class="px-5 py-3.5">Predikat / Status</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 tabular-nums">
                        @forelse ($grades as $g)
                            <tr class="hover:bg-slate-50/60">
                                <td class="px-5 py-3.5">
                                    <div class="font-semibold text-slate-900">{{ $g->student?->full_name }}</div>
                                    <div class="text-xs text-slate-500">{{ $g->student?->nis }} &middot; {{ $g->subject?->name }}</div>
                                </td>
                                <td class="px-5 py-3.5 text-slate-700">{{ $g->assignment_score }}</td>
                                <td class="px-5 py-3.5 text-slate-700">{{ $g->quiz_score }}</td>
                                <td class="px-5 py-3.5 text-slate-700">{{ $g->midterm_score }}</td>
                                <td class="px-5 py-3.5 text-slate-700">{{ $g->final_exam_score }}</td>
                                <td class="px-5 py-3.5 font-bold text-slate-900">{{ $g->final_score }}</td>
                                <td class="px-5 py-3.5">
                                    <x-status-badge :type="$g->is_passed ? 'success' : 'danger'" :label="$g->predicate.' · '.($g->is_passed ? 'Tuntas' : 'Belum Tuntas')" />
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="7" class="px-5 py-10 text-center text-sm text-slate-500">Belum ada nilai akhir diproses untuk filter ini. Klik "Hitung &amp; Proses Nilai Akhir".</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            <div class="border-t border-slate-100 px-5 py-3">{{ $grades->links() }}</div>
        </div>
    @else
        <div class="grid grid-cols-1 lg:grid-cols-12 gap-6">
            <form wire:submit="saveWeight" class="lg:col-span-5 rounded-2xl border border-slate-200/80 bg-white p-6 shadow-2xs space-y-4">
                <h3 class="text-base font-semibold text-slate-900">Atur Bobot Penilaian (Total = 100%)</h3>
                <div class="space-y-3">
                    <div>
                        <label class="block text-xs font-medium text-slate-700 mb-1">Mata Pelajaran (Kosongkan untuk Default Global)</label>
                        <select wire:model="weight_subject_id" class="w-full rounded-xl border border-slate-200 px-3 py-2 text-sm">
                            <option value="">Default Semua Mata Pelajaran</option>
                            @foreach ($subjects as $sub) <option value="{{ $sub->id }}">{{ $sub->name }}</option> @endforeach
                        </select>
                    </div>
                    <div class="grid grid-cols-2 gap-3">
                        <div>
                            <label class="block text-xs font-medium text-slate-700 mb-1">Bobot Tugas (%)</label>
                            <input type="number" wire:model.live="assignment_weight" class="w-full rounded-xl border border-slate-200 px-3 py-2 text-sm">
                        </div>
                        <div>
                            <label class="block text-xs font-medium text-slate-700 mb-1">Bobot Kuis (%)</label>
                            <input type="number" wire:model.live="quiz_weight" class="w-full rounded-xl border border-slate-200 px-3 py-2 text-sm">
                        </div>
                        <div>
                            <label class="block text-xs font-medium text-slate-700 mb-1">Bobot UTS (%)</label>
                            <input type="number" wire:model.live="midterm_weight" class="w-full rounded-xl border border-slate-200 px-3 py-2 text-sm">
                        </div>
                        <div>
                            <label class="block text-xs font-medium text-slate-700 mb-1">Bobot UAS (%)</label>
                            <input type="number" wire:model.live="final_exam_weight" class="w-full rounded-xl border border-slate-200 px-3 py-2 text-sm">
                        </div>
                    </div>
                    @php $totalWeight = (int)$assignment_weight + (int)$quiz_weight + (int)$midterm_weight + (int)$final_exam_weight; @endphp
                    <div class="text-xs font-semibold {{ $totalWeight === 100 ? 'text-emerald-600' : 'text-rose-600' }}">
                        Total Bobot: {{ $totalWeight }}%
                    </div>
                    @error('assignment_weight') <p class="text-xs text-rose-600">{{ $message }}</p> @enderror
                </div>
                <button type="submit" class="w-full rounded-xl bg-aksentra-900 px-4 py-2.5 text-xs font-semibold text-white hover:bg-aksentra-800 cursor-pointer">Simpan Bobot</button>
            </form>

            <div class="lg:col-span-7 rounded-2xl border border-slate-200/80 bg-white p-6 shadow-2xs">
                <h3 class="text-base font-semibold text-slate-900 mb-4">Daftar Bobot Terdaftar</h3>
                <div class="space-y-2.5">
                    @foreach ($weights as $w)
                        <div class="rounded-xl border border-slate-200/80 p-3.5 flex flex-wrap items-center justify-between gap-2 text-xs">
                            <div>
                                <div class="font-semibold text-slate-900">{{ $w->subject?->name ?? 'Default Global (Semua Mapel)' }}</div>
                                <div class="text-slate-500">{{ $w->academicYear?->name }} &middot; {{ $w->semester?->name }}</div>
                            </div>
                            <div class="flex gap-2 font-medium text-slate-700">
                                <span>Tugas {{ $w->assignment_weight }}%</span>
                                <span>Kuis {{ $w->quiz_weight }}%</span>
                                <span>UTS {{ $w->midterm_weight }}%</span>
                                <span>UAS {{ $w->final_exam_weight }}%</span>
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>
        </div>
    @endif
</div>
