<div class="space-y-5">
    <div>
        <h2 class="text-lg font-semibold text-slate-900">Absensi &amp; Rekap Kehadiran</h2>
        <p class="text-xs text-slate-500">Catat absensi siswa harian, absensi pertemuan mata pelajaran, absensi guru, dan tinjau rekap kehadiran.</p>
    </div>

    <x-flash-banner />

    {{-- Tabs --}}
    <div class="flex items-center gap-1 overflow-x-auto border-b border-slate-200">
        @if ($canManage)
            <button type="button" wire:click="setTab('daily')" class="whitespace-nowrap px-4 py-2.5 text-xs font-semibold border-b-2 cursor-pointer {{ $activeTab === 'daily' ? 'border-aksentra-600 text-aksentra-700' : 'border-transparent text-slate-500' }}">Absensi Siswa Harian</button>
            <button type="button" wire:click="setTab('subject')" class="whitespace-nowrap px-4 py-2.5 text-xs font-semibold border-b-2 cursor-pointer {{ $activeTab === 'subject' ? 'border-aksentra-600 text-aksentra-700' : 'border-transparent text-slate-500' }}">Absensi Pertemuan Mapel</button>
            <button type="button" wire:click="setTab('teacher')" class="whitespace-nowrap px-4 py-2.5 text-xs font-semibold border-b-2 cursor-pointer {{ $activeTab === 'teacher' ? 'border-aksentra-600 text-aksentra-700' : 'border-transparent text-slate-500' }}">Absensi Guru</button>
        @endif
        <button type="button" wire:click="setTab('recap')" class="whitespace-nowrap px-4 py-2.5 text-xs font-semibold border-b-2 cursor-pointer {{ $activeTab === 'recap' ? 'border-aksentra-600 text-aksentra-700' : 'border-transparent text-slate-500' }}">Rekap &amp; Laporan Absensi</button>
    </div>

    {{-- Tab 1 & 2: Daily / Subject Student Attendance --}}
    @if ($canManage && in_array($activeTab, ['daily', 'subject'], true))
        <div class="rounded-2xl border border-slate-200/80 bg-white p-4 shadow-2xs">
            <div class="grid grid-cols-1 sm:grid-cols-4 gap-3">
                <div>
                    <label class="block text-[11px] font-medium text-slate-500 mb-1">Kelas</label>
                    <select wire:model.live="classroom_id" class="w-full rounded-xl border border-slate-200 px-3 py-2 text-sm">
                        @foreach ($classrooms as $cls) <option value="{{ $cls->id }}">{{ $cls->name }}</option> @endforeach
                    </select>
                </div>
                <div>
                    <label class="block text-[11px] font-medium text-slate-500 mb-1">Tanggal</label>
                    <input type="date" wire:model.live="attendance_date" class="w-full rounded-xl border border-slate-200 px-3 py-2 text-sm">
                </div>
                @if ($activeTab === 'subject')
                    <div>
                        <label class="block text-[11px] font-medium text-slate-500 mb-1">Mata Pelajaran</label>
                        <select wire:model.live="subject_id" class="w-full rounded-xl border border-slate-200 px-3 py-2 text-sm">
                            @foreach ($subjects as $sub) <option value="{{ $sub->id }}">{{ $sub->name }}</option> @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="block text-[11px] font-medium text-slate-500 mb-1">Pertemuan Ke-</label>
                        <input type="number" wire:model.live="meeting_number" min="1" max="99" class="w-full rounded-xl border border-slate-200 px-3 py-2 text-sm">
                    </div>
                @endif
            </div>
        </div>

        <form wire:submit="saveStudentAttendance" class="rounded-2xl border border-slate-200/80 bg-white shadow-2xs overflow-hidden">
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-slate-200 text-sm">
                    <thead class="bg-slate-50/80 text-left text-xs font-semibold uppercase tracking-wider text-slate-500">
                        <tr>
                            <th class="px-5 py-3">Siswa</th>
                            <th class="px-5 py-3">Status Kehadiran</th>
                            <th class="px-5 py-3">Keterangan</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse ($students as $student)
                            <tr>
                                <td class="px-5 py-3">
                                    <div class="font-semibold text-slate-900">{{ $student->full_name }}</div>
                                    <div class="text-xs text-slate-500">NIS: {{ $student->nis }}</div>
                                </td>
                                <td class="px-5 py-3">
                                    <div class="flex flex-wrap gap-2">
                                        @foreach (['hadir' => 'Hadir', 'sakit' => 'Sakit', 'izin' => 'Izin', 'alfa' => 'Alfa'] as $val => $lbl)
                                            <label class="inline-flex items-center gap-1.5 rounded-lg border px-2.5 py-1 text-xs cursor-pointer {{ ($studentStatuses[$student->id] ?? 'hadir') === $val ? 'border-aksentra-600 bg-aksentra-50 text-aksentra-800 font-semibold' : 'border-slate-200 text-slate-600' }}">
                                                <input type="radio" wire:model="studentStatuses.{{ $student->id }}" value="{{ $val }}" class="sr-only">
                                                <span>{{ $lbl }}</span>
                                            </label>
                                        @endforeach
                                    </div>
                                </td>
                                <td class="px-5 py-3">
                                    <input type="text" wire:model="studentNotes.{{ $student->id }}" placeholder="Catatan opsional..." class="w-full rounded-xl border border-slate-200 px-3 py-1.5 text-xs">
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="3" class="px-5 py-8 text-center text-sm text-slate-500">Belum ada siswa aktif pada kelas ini.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            @if ($students->isNotEmpty())
                <div class="border-t border-slate-100 bg-slate-50/70 px-5 py-3 flex justify-end">
                    <button type="submit" class="rounded-xl bg-aksentra-900 px-5 py-2 text-xs font-semibold text-white hover:bg-aksentra-800 cursor-pointer">
                        Simpan Absensi Siswa
                    </button>
                </div>
            @endif
        </form>

    {{-- Tab 3: Teacher Attendance --}}
    @elseif ($canManage && $activeTab === 'teacher')
        <div class="rounded-2xl border border-slate-200/80 bg-white p-4 shadow-2xs flex items-center gap-3">
            <label class="text-xs font-medium text-slate-600">Tanggal Absensi Guru:</label>
            <input type="date" wire:model.live="attendance_date" class="rounded-xl border border-slate-200 px-3 py-2 text-sm">
        </div>

        <form wire:submit="saveTeacherAttendance" class="rounded-2xl border border-slate-200/80 bg-white shadow-2xs overflow-hidden">
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-slate-200 text-sm">
                    <thead class="bg-slate-50/80 text-left text-xs font-semibold uppercase tracking-wider text-slate-500">
                        <tr>
                            <th class="px-5 py-3">Guru</th>
                            <th class="px-5 py-3">Status</th>
                            <th class="px-5 py-3">Jam Masuk</th>
                            <th class="px-5 py-3">Keterangan</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @foreach ($teachers as $teacher)
                            <tr>
                                <td class="px-5 py-3">
                                    <div class="font-semibold text-slate-900">{{ $teacher->full_name }}</div>
                                    <div class="text-xs text-slate-500">{{ $teacher->position ?: $teacher->employee_number }}</div>
                                </td>
                                <td class="px-5 py-3">
                                    <select wire:model="teacherStatuses.{{ $teacher->id }}" class="rounded-xl border border-slate-200 px-2.5 py-1.5 text-xs">
                                        <option value="hadir">Hadir</option>
                                        <option value="sakit">Sakit</option>
                                        <option value="izin">Izin</option>
                                        <option value="alfa">Alfa</option>
                                    </select>
                                </td>
                                <td class="px-5 py-3">
                                    <input type="time" wire:model="teacherCheckIns.{{ $teacher->id }}" class="rounded-xl border border-slate-200 px-2.5 py-1.5 text-xs">
                                </td>
                                <td class="px-5 py-3">
                                    <input type="text" wire:model="teacherNotes.{{ $teacher->id }}" placeholder="Catatan..." class="w-full rounded-xl border border-slate-200 px-3 py-1.5 text-xs">
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            <div class="border-t border-slate-100 bg-slate-50/70 px-5 py-3 flex justify-end">
                <button type="submit" class="rounded-xl bg-aksentra-900 px-5 py-2 text-xs font-semibold text-white hover:bg-aksentra-800 cursor-pointer">
                    Simpan Absensi Guru
                </button>
            </div>
        </form>

    {{-- Tab 4: Attendance Recap --}}
    @else
        <div class="rounded-2xl border border-slate-200/80 bg-white p-4 shadow-2xs">
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-3">
                @if (! $isStudentOnly)
                    <select wire:model.live="recapType" class="rounded-xl border border-slate-200 px-3 py-2 text-sm">
                        <option value="student">Rekap Absensi Siswa</option>
                        <option value="teacher">Rekap Absensi Guru</option>
                    </select>
                @endif
                <input type="text" wire:model.live.debounce.300ms="recapSearch" placeholder="Cari nama / NIS / NIP..." class="rounded-xl border border-slate-200 px-3 py-2 text-sm">
                @if (! $isStudentOnly && $recapType === 'student')
                    <select wire:model.live="recapClassroomId" class="rounded-xl border border-slate-200 px-3 py-2 text-sm">
                        <option value="">Semua Kelas</option>
                        @foreach ($classrooms as $cls) <option value="{{ $cls->id }}">{{ $cls->name }}</option> @endforeach
                    </select>
                @endif
                <input type="date" wire:model.live="recapStartDate" class="rounded-xl border border-slate-200 px-3 py-2 text-sm">
                <input type="date" wire:model.live="recapEndDate" class="rounded-xl border border-slate-200 px-3 py-2 text-sm">
            </div>
        </div>

        <div class="rounded-2xl border border-slate-200/80 bg-white shadow-2xs overflow-hidden">
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-slate-200 text-sm">
                    <thead class="bg-slate-50/80 text-left text-xs font-semibold uppercase tracking-wider text-slate-500">
                        <tr>
                            <th class="px-5 py-3.5">{{ ($recapType === 'teacher' && ! $isStudentOnly) ? 'Guru' : 'Siswa & Kelas' }}</th>
                            <th class="px-5 py-3.5 text-center">Hadir</th>
                            <th class="px-5 py-3.5 text-center">Sakit</th>
                            <th class="px-5 py-3.5 text-center">Izin</th>
                            <th class="px-5 py-3.5 text-center">Alfa</th>
                            <th class="px-5 py-3.5 text-right">Persentase Hadir</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 tabular-nums">
                        @if ($recapType === 'teacher' && ! $isStudentOnly)
                            @forelse ($teacherRecap as $row)
                                <tr>
                                    <td class="px-5 py-3.5"><div class="font-semibold text-slate-900">{{ $row['staff']?->full_name }}</div><div class="text-xs text-slate-500">{{ $row['staff']?->employee_number }}</div></td>
                                    <td class="px-5 py-3.5 text-center text-emerald-700 font-semibold">{{ $row['hadir'] }}</td>
                                    <td class="px-5 py-3.5 text-center text-amber-700">{{ $row['sakit'] }}</td>
                                    <td class="px-5 py-3.5 text-center text-sky-700">{{ $row['izin'] }}</td>
                                    <td class="px-5 py-3.5 text-center text-rose-700 font-semibold">{{ $row['alfa'] }}</td>
                                    <td class="px-5 py-3.5 text-right font-bold text-slate-900">{{ $row['rate'] }}%</td>
                                </tr>
                            @empty
                                <tr><td colspan="6" class="px-5 py-8 text-center text-sm text-slate-500">Belum ada data absensi guru pada periode ini.</td></tr>
                            @endforelse
                        @else
                            @forelse ($studentRecap as $row)
                                <tr>
                                    <td class="px-5 py-3.5"><div class="font-semibold text-slate-900">{{ $row['student']?->full_name }}</div><div class="text-xs text-slate-500">{{ $row['student']?->nis }} &middot; {{ $row['classroom']?->name }}</div></td>
                                    <td class="px-5 py-3.5 text-center text-emerald-700 font-semibold">{{ $row['hadir'] }}</td>
                                    <td class="px-5 py-3.5 text-center text-amber-700">{{ $row['sakit'] }}</td>
                                    <td class="px-5 py-3.5 text-center text-sky-700">{{ $row['izin'] }}</td>
                                    <td class="px-5 py-3.5 text-center text-rose-700 font-semibold">{{ $row['alfa'] }}</td>
                                    <td class="px-5 py-3.5 text-right font-bold text-slate-900">{{ $row['rate'] }}%</td>
                                </tr>
                            @empty
                                <tr><td colspan="6" class="px-5 py-8 text-center text-sm text-slate-500">Belum ada data absensi siswa pada periode ini.</td></tr>
                            @endforelse
                        @endif
                    </tbody>
                </table>
            </div>
        </div>
    @endif
</div>
