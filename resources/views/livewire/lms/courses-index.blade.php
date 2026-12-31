<div class="space-y-6">
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
        <div>
            <div class="flex items-center gap-2">
                <h2 class="text-lg font-semibold text-slate-900">Kelas Online (LMS)</h2>
                <x-status-badge :type="$isManager ? 'primary' : 'info'" :label="$isManager ? 'Mode Pengajar / Admin' : 'Mode Siswa'" />
            </div>
            <p class="text-xs text-slate-500 mt-0.5">
                @if ($isManager)
                    Kelola kelas pembelajaran daring yang terhubung langsung dengan penempatan guru, kelas akademik, dan mata pelajaran.
                @else
                    Akses materi pembelajaran, kumpulkan tugas, ikuti diskusi, dan pantau progres belajar Anda.
                @endif
            </p>
        </div>

        @if ($isManager)
            <button type="button" wire:click="openCreate" class="rounded-xl bg-aksentra-900 px-4 py-2.5 text-xs font-semibold text-white hover:bg-aksentra-800 cursor-pointer">
                + Buat Kelas Online
            </button>
        @endif
    </div>

    <x-flash-banner />

    {{-- Search & Filter --}}
    <div class="rounded-2xl border border-slate-200/80 bg-white p-4 shadow-2xs">
        <div class="grid grid-cols-1 sm:grid-cols-4 gap-3">
            <div class="sm:col-span-2">
                <input type="text" wire:model.live.debounce.300ms="search" placeholder="Cari judul kelas, kode, mata pelajaran, atau rombel..." class="w-full rounded-xl border border-slate-200 px-3.5 py-2 text-sm">
            </div>
            <select wire:model.live="academicYearFilter" class="rounded-xl border border-slate-200 px-3 py-2 text-sm text-slate-700">
                <option value="">Semua Tahun Ajaran</option>
                @foreach ($academicYears as $ay) <option value="{{ $ay->id }}">{{ $ay->name }}</option> @endforeach
            </select>
            <select wire:model.live="semesterFilter" class="rounded-xl border border-slate-200 px-3 py-2 text-sm text-slate-700">
                <option value="">Semua Semester</option>
                @foreach ($semesters as $sem) <option value="{{ $sem->id }}">{{ $sem->name }}</option> @endforeach
            </select>
        </div>
    </div>

    {{-- Courses Grid --}}
    <div class="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-3 gap-5">
        @forelse ($courses as $course)
            @php
                $bannerClasses = match($course->cover_color) {
                    'sky' => 'from-sky-700 to-sky-900',
                    'teal' => 'from-teal-700 to-teal-900',
                    'slate' => 'from-slate-700 to-slate-900',
                    default => 'from-aksentra-700 to-aksentra-900',
                };
                $progress = (! $isManager && $studentProfile) ? $course->studentProgress($studentProfile) : null;
            @endphp

            <div class="rounded-2xl border border-slate-200/80 bg-white shadow-2xs overflow-hidden flex flex-col hover:border-aksentra-200 transition">
                <div class="bg-gradient-to-br {{ $bannerClasses }} p-5 text-white">
                    <div class="flex items-start justify-between gap-2">
                        <span class="rounded-md bg-white/15 px-2 py-0.5 text-[11px] font-medium ring-1 ring-white/20">
                            {{ $course->code }}
                        </span>
                        <span class="text-[11px] text-white/80">{{ $course->classroom?->name }}</span>
                    </div>
                    <h3 class="mt-3 text-base font-semibold leading-snug line-clamp-2">{{ $course->title }}</h3>
                    <div class="mt-2 text-xs text-white/80 truncate">
                        Pengajar: {{ $course->teacher?->full_name }}
                    </div>
                </div>

                <div class="p-5 flex-1 flex flex-col justify-between space-y-4">
                    <div class="space-y-3">
                        <p class="text-xs text-slate-500 line-clamp-2">{{ $course->description ?: 'Kelas pembelajaran daring AKSENTRA.' }}</p>

                        <div class="flex items-center gap-3 text-xs text-slate-600">
                            <span><strong>{{ $course->published_materials_count }}</strong> Materi</span>
                            <span>&middot;</span>
                            <span><strong>{{ $course->published_assignments_count }}</strong> Tugas</span>
                            <span>&middot;</span>
                            <span><strong>{{ $course->discussions_count }}</strong> Diskusi</span>
                        </div>

                        @if ($progress)
                            <div class="pt-1">
                                <div class="flex items-center justify-between text-[11px] mb-1">
                                    <span class="text-slate-500 font-medium">Progres Belajar</span>
                                    <span class="font-semibold text-aksentra-700">{{ $progress['percentage'] }}% ({{ $progress['completed'] }}/{{ $progress['total'] }})</span>
                                </div>
                                <div class="h-2 w-full rounded-full bg-slate-100 overflow-hidden">
                                    <div class="h-full rounded-full bg-aksentra-600 transition-all" style="width: {{ $progress['percentage'] }}%"></div>
                                </div>
                            </div>
                        @endif
                    </div>

                    <div class="pt-3 border-t border-slate-100 flex items-center justify-between gap-2">
                        <a href="{{ route('lms.courses.show', $course) }}" class="inline-flex items-center gap-1.5 rounded-xl bg-aksentra-900 px-3.5 py-2 text-xs font-semibold text-white hover:bg-aksentra-800 transition">
                            <span>Masuk Kelas</span>
                            <svg class="h-3.5 w-3.5" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M13.5 4.5 21 12m0 0-7.5 7.5M21 12H3" /></svg>
                        </a>

                        @if ($isManager)
                            <div class="flex items-center gap-1">
                                <button type="button" wire:click="openEdit({{ $course->id }})" class="rounded-lg p-1.5 text-slate-400 hover:bg-slate-100 hover:text-aksentra-600 cursor-pointer" title="Edit">
                                    <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke-width="1.75" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="m16.862 4.487 1.687-1.688a1.875 1.875 0 1 1 2.652 2.652L10.582 16.07a4.5 4.5 0 0 1-1.897 1.13L6 18l.8-2.685a4.5 4.5 0 0 1 1.13-1.897l8.932-8.931Z" /></svg>
                                </button>
                                <button type="button" x-on:click="window.aksentraConfirmDelete(async () => { await $wire.confirmDelete({{ $course->id }}); await $wire.delete(); }, 'Hapus Kelas Online?', 'Seluruh materi, tugas, dan diskusi di kelas ini akan ikut terhapus.')" class="rounded-lg p-1.5 text-slate-400 hover:bg-rose-50 hover:text-rose-600 cursor-pointer" title="Hapus">
                                    <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke-width="1.75" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="m14.74 9-.346 9m-4.788 0L9.26 9m9.968-3.21L18.16 19.673a2.25 2.25 0 0 1-2.244 2.077H8.084a2.25 2.25 0 0 1-2.244-2.077L4.772 5.79" /></svg>
                                </button>
                            </div>
                        @endif
                    </div>
                </div>
            </div>
        @empty
            <div class="col-span-full rounded-2xl border border-dashed border-slate-300 bg-white p-10 text-center text-sm text-slate-500">
                Belum ada kelas online yang tersedia untuk akun Anda.
            </div>
        @endforelse
    </div>

    <div>{{ $courses->links() }}</div>

    {{-- Create / Edit Course Modal --}}
    <x-modal :show="$showFormModal" :title="$editingId ? 'Edit Kelas Online' : 'Buat Kelas Online Baru'" subtitle="Kelas online terhubung langsung dengan Penempatan Guru (Mapel & Kelas Akademik)." max-width="xl">
        <form wire:submit="save" id="course-form" class="space-y-4">
            <div>
                <label class="block text-xs font-medium text-slate-700 mb-1">Penempatan Guru (Mapel &amp; Kelas) *</label>
                <select wire:model.live="teaching_assignment_id" class="w-full rounded-xl border border-slate-200 px-3 py-2 text-sm">
                    <option value="">Pilih Penempatan Guru</option>
                    @foreach ($availableTeachingAssignments as $ta)
                        <option value="{{ $ta->id }}">{{ $ta->subject?->name }} — {{ $ta->classroom?->name }} ({{ $ta->teacher?->full_name }} · {{ $ta->semester?->name }})</option>
                    @endforeach
                </select>
                @error('teaching_assignment_id') <p class="mt-1 text-xs text-rose-600">{{ $message }}</p> @enderror
            </div>
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label class="block text-xs font-medium text-slate-700 mb-1">Kode Kelas Online *</label>
                    <input type="text" wire:model="code" class="w-full rounded-xl border border-slate-200 px-3 py-2 text-sm">
                    @error('code') <p class="mt-1 text-xs text-rose-600">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label class="block text-xs font-medium text-slate-700 mb-1">Tema Warna</label>
                    <select wire:model="cover_color" class="w-full rounded-xl border border-slate-200 px-3 py-2 text-sm">
                        <option value="indigo">Indigo (AKSENTRA)</option>
                        <option value="sky">Sky Blue</option>
                        <option value="teal">Teal</option>
                        <option value="slate">Slate Dark</option>
                    </select>
                </div>
            </div>
            <div>
                <label class="block text-xs font-medium text-slate-700 mb-1">Judul Kelas Online *</label>
                <input type="text" wire:model="title" class="w-full rounded-xl border border-slate-200 px-3 py-2 text-sm">
                @error('title') <p class="mt-1 text-xs text-rose-600">{{ $message }}</p> @enderror
            </div>
            <div>
                <label class="block text-xs font-medium text-slate-700 mb-1">Deskripsi</label>
                <textarea wire:model="description" rows="2" class="w-full rounded-xl border border-slate-200 px-3 py-2 text-sm"></textarea>
            </div>
        </form>
        <x-slot:footer>
            <button type="button" wire:click="closeModals" class="rounded-xl border border-slate-200 bg-white px-4 py-2 text-xs font-semibold text-slate-700 cursor-pointer">Batal</button>
            <button type="submit" form="course-form" class="rounded-xl bg-aksentra-900 px-4 py-2 text-xs font-semibold text-white cursor-pointer">Simpan Kelas</button>
        </x-slot:footer>
    </x-modal>

    <x-modal :show="$showDeleteModal" title="Hapus Kelas Online" max-width="md">
        <p class="text-sm text-slate-600">Menghapus kelas online juga akan menghapus seluruh materi, tugas, dan diskusi di dalamnya. Lanjutkan?</p>
        <x-slot:footer>
            <button type="button" wire:click="closeModals" class="rounded-xl border border-slate-200 bg-white px-4 py-2 text-xs font-semibold text-slate-700 cursor-pointer">Batal</button>
            <button type="button" wire:click="delete" class="rounded-xl bg-rose-600 px-4 py-2 text-xs font-semibold text-white cursor-pointer">Hapus</button>
        </x-slot:footer>
    </x-modal>
</div>
