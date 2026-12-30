<div class="space-y-5">
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
        <div>
            <h2 class="text-lg font-semibold text-slate-900">Pusat Laporan Terpadu</h2>
            <p class="text-xs text-slate-500">Laporan akademik, absensi, penilaian, dan aktivitas pembelajaran siap ekspor ke PDF dan Excel.</p>
        </div>
        <div class="flex flex-wrap items-center gap-2">
            <a href="{{ $pdfUrl }}" class="inline-flex items-center gap-1.5 rounded-xl bg-rose-600 px-4 py-2 text-xs font-semibold text-white hover:bg-rose-700 transition">
                Unduh PDF
            </a>
            <a href="{{ $excelUrl }}" class="inline-flex items-center gap-1.5 rounded-xl bg-emerald-600 px-4 py-2 text-xs font-semibold text-white hover:bg-emerald-700 transition">
                Unduh Excel (.xls)
            </a>
        </div>
    </div>

    {{-- Report Type Tabs --}}
    <div class="flex items-center gap-1 overflow-x-auto border-b border-slate-200">
        @foreach ([
            'academic' => 'Laporan Akademik',
            'attendance' => 'Laporan Absensi',
            'grading' => 'Laporan Penilaian',
            'learning' => 'Aktivitas Pembelajaran (LMS)',
        ] as $key => $label)
            <button
                type="button"
                wire:click="$set('activeReport', '{{ $key }}')"
                class="whitespace-nowrap px-4 py-2.5 text-xs font-semibold border-b-2 transition cursor-pointer {{ $activeReport === $key ? 'border-aksentra-600 text-aksentra-700' : 'border-transparent text-slate-500 hover:text-slate-800' }}"
            >
                {{ $label }}
            </button>
        @endforeach
    </div>

    {{-- Filters --}}
    <div class="rounded-2xl border border-slate-200/80 bg-white p-4 shadow-2xs">
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-3">
            <select wire:model.live="academic_year_id" class="rounded-xl border border-slate-200 px-3 py-2 text-sm">
                <option value="">Semua Tahun Ajaran</option>
                @foreach ($academicYears as $ay) <option value="{{ $ay->id }}">{{ $ay->name }}</option> @endforeach
            </select>
            <select wire:model.live="semester_id" class="rounded-xl border border-slate-200 px-3 py-2 text-sm">
                <option value="">Semua Semester</option>
                @foreach ($semesters as $sem) <option value="{{ $sem->id }}">{{ $sem->name }}</option> @endforeach
            </select>
            <select wire:model.live="classroom_id" class="rounded-xl border border-slate-200 px-3 py-2 text-sm">
                <option value="">Semua Kelas</option>
                @foreach ($classrooms as $cls) <option value="{{ $cls->id }}">{{ $cls->name }}</option> @endforeach
            </select>
            @if ($activeReport === 'attendance')
                <input type="date" wire:model.live="start_date" class="rounded-xl border border-slate-200 px-3 py-2 text-sm">
                <input type="date" wire:model.live="end_date" class="rounded-xl border border-slate-200 px-3 py-2 text-sm">
            @endif
        </div>
    </div>

    {{-- Report Preview Table --}}
    <div class="rounded-2xl border border-slate-200/80 bg-white shadow-2xs overflow-hidden">
        <div class="border-b border-slate-100 px-5 py-4 flex items-center justify-between">
            <div>
                <h3 class="text-sm font-semibold text-slate-900">{{ $report['title'] }}</h3>
                <p class="text-xs text-slate-500">{{ $report['subtitle'] }}</p>
            </div>
            <span class="rounded-full bg-slate-100 px-2.5 py-1 text-[11px] font-semibold text-slate-600">
                {{ count($report['rows']) }} baris
            </span>
        </div>

        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-slate-200 text-xs sm:text-sm">
                <thead class="bg-slate-50/80 text-left text-xs font-semibold uppercase tracking-wider text-slate-500">
                    <tr>
                        @foreach ($report['columns'] as $col)
                            <th class="px-4 py-3 whitespace-nowrap">{{ $col }}</th>
                        @endforeach
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 tabular-nums">
                    @forelse ($report['rows'] as $row)
                        <tr class="hover:bg-slate-50/60">
                            @foreach ($row as $cell)
                                <td class="px-4 py-3 text-slate-700 whitespace-nowrap">{{ $cell }}</td>
                            @endforeach
                        </tr>
                    @empty
                        <tr>
                            <td colspan="{{ count($report['columns']) }}" class="px-5 py-10 text-center text-sm text-slate-500">
                                Tidak ada data laporan untuk filter yang dipilih.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
