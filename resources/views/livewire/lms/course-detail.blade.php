<div class="space-y-6">
    {{-- Course Banner --}}
    <div class="rounded-2xl bg-aksentra-900 text-white p-6 shadow-sm">
        <div class="flex flex-col md:flex-row md:items-center md:justify-between gap-4">
            <div class="space-y-1.5">
                <div class="flex flex-wrap items-center gap-2 text-xs">
                    <a href="{{ route('lms.courses.index') }}" class="text-slate-300 hover:text-white transition">&larr; Semua Kelas</a>
                    <span class="text-white/30">/</span>
                    <span class="rounded-md bg-white/15 px-2 py-0.5 font-medium text-sky-200">{{ $course->code }}</span>
                    <span class="rounded-md bg-white/10 px-2 py-0.5 text-slate-200">{{ $canManage ? 'Tampilan Guru / Pengajar' : 'Tampilan Siswa' }}</span>
                </div>
                <h2 class="text-xl sm:text-2xl font-semibold tracking-tight">{{ $course->title }}</h2>
                <p class="text-xs sm:text-sm text-slate-300">
                    Pengajar: <strong class="text-white">{{ $course->teacher?->full_name }}</strong>
                    &middot; Kelas {{ $course->classroom?->name }}
                    &middot; {{ $course->academicYear?->name }} ({{ $course->semester?->name }})
                </p>
            </div>

            @if ($progress)
                <div class="shrink-0 w-full md:w-64 rounded-xl bg-white/10 p-3.5 ring-1 ring-white/15">
                    <div class="flex items-center justify-between text-xs mb-1.5">
                        <span class="text-slate-200">Progres Pembelajaran</span>
                        <span class="font-semibold text-sky-300">{{ $progress['percentage'] }}%</span>
                    </div>
                    <div class="h-2 w-full rounded-full bg-white/15 overflow-hidden">
                        <div class="h-full rounded-full bg-sky-400 transition-all" style="width: {{ $progress['percentage'] }}%"></div>
                    </div>
                    <div class="mt-1.5 text-[11px] text-slate-300">
                        {{ $progress['completed'] }} dari {{ $progress['total'] }} materi telah dipelajari
                    </div>
                </div>
            @endif
        </div>
    </div>

    {{-- Course Workspace Tabs --}}
    <div class="flex items-center gap-1 overflow-x-auto border-b border-slate-200">
        @foreach ([
            'materials' => 'Materi Pembelajaran',
            'assignments' => 'Tugas & Penilaian',
            'discussions' => 'Forum Diskusi',
            'progress' => $canManage ? 'Progres Siswa' : 'Progres Saya',
        ] as $key => $label)
            <button
                type="button"
                wire:click="setTab('{{ $key }}')"
                class="whitespace-nowrap px-4 py-2.5 text-xs sm:text-sm font-semibold border-b-2 transition cursor-pointer {{ $activeTab === $key ? 'border-aksentra-600 text-aksentra-700' : 'border-transparent text-slate-500 hover:text-slate-800' }}"
            >
                {{ $label }}
            </button>
        @endforeach
    </div>

    {{-- Active Tab Content --}}
    <div>
        @if ($activeTab === 'materials')
            <livewire:lms.course-materials :course="$course" :can-manage="$canManage" :key="'materials-'.$course->id" />
        @elseif ($activeTab === 'assignments')
            <livewire:lms.course-assignments :course="$course" :can-manage="$canManage" :key="'assignments-'.$course->id" />
        @elseif ($activeTab === 'discussions')
            <livewire:lms.course-discussions :course="$course" :can-manage="$canManage" :key="'discussions-'.$course->id" />
        @else
            <livewire:lms.course-progress :course="$course" :can-manage="$canManage" :key="'progress-'.$course->id" />
        @endif
    </div>
</div>
