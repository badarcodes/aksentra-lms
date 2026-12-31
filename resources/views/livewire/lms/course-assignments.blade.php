<div class="space-y-5">
    <div class="flex items-center justify-between gap-3">
        <div>
            <h3 class="text-base font-semibold text-slate-900">Tugas &amp; Penilaian</h3>
            <p class="text-xs text-slate-500">
                {{ $canManage ? 'Buat tugas dengan batas waktu dan periksa hasil pengumpulan siswa.' : 'Lihat tenggat tugas, unggah hasil pengerjaan, dan pantau nilai dari guru.' }}
            </p>
        </div>

        @if ($canManage)
            <button type="button" wire:click="openCreate" class="rounded-xl bg-aksentra-900 px-4 py-2.5 text-xs font-semibold text-white hover:bg-aksentra-800 cursor-pointer">
                + Buat Tugas
            </button>
        @endif
    </div>

    <x-flash-banner />

    @forelse ($assignments as $assignment)
        @php
            $mySubmission = (! $canManage && $studentProfile)
                ? $assignment->submissions->firstWhere('student_id', $studentProfile->id)
                : null;
            $isPastDue = $assignment->isPastDue();
        @endphp

        <div class="rounded-2xl border border-slate-200/80 bg-white p-5 shadow-2xs space-y-4">
            <div class="flex flex-col sm:flex-row sm:items-start sm:justify-between gap-3">
                <div class="space-y-1.5">
                    <div class="flex flex-wrap items-center gap-2">
                        <x-status-badge :type="$isPastDue ? 'danger' : 'info'" :label="'Deadline: '.$assignment->due_at->format('d M Y, H:i')" />
                        <x-status-badge type="neutral" :label="'Skor Maks: '.$assignment->max_score" />
                        @if (! $canManage && $mySubmission)
                            @php
                                $subType = match($mySubmission->status) {
                                    'graded' => 'success',
                                    'late' => 'warning',
                                    default => 'primary',
                                };
                                $subLabel = match($mySubmission->status) {
                                    'graded' => "Dinilai: {$mySubmission->score}/{$assignment->max_score}",
                                    'late' => 'Dikumpulkan (Terlambat)',
                                    default => 'Sudah Dikumpulkan',
                                };
                            @endphp
                            <x-status-badge :type="$subType" :label="$subLabel" />
                        @elseif (! $canManage)
                            <x-status-badge type="warning" label="Belum Dikumpulkan" />
                        @endif
                    </div>

                    <h4 class="text-base font-semibold text-slate-900">{{ $assignment->title }}</h4>
                    @if ($assignment->description)
                        <p class="text-xs sm:text-sm text-slate-600">{{ $assignment->description }}</p>
                    @endif

                    @if ($assignment->attachment_path)
                        <div class="pt-1">
                            <a href="{{ route('lms.files.assignments.download', $assignment) }}" class="inline-flex items-center gap-1.5 rounded-lg border border-slate-200 bg-slate-50 px-3 py-1.5 text-xs font-medium text-slate-700 hover:bg-slate-100">
                                Unduh Lampiran Soal: {{ $assignment->attachment_name }}
                            </a>
                        </div>
                    @endif

                    @if ($mySubmission && $mySubmission->feedback)
                        <div class="mt-2 rounded-xl border border-emerald-200 bg-emerald-50/70 px-3.5 py-2 text-xs text-emerald-900">
                            <strong>Umpan Balik Guru:</strong> {{ $mySubmission->feedback }}
                        </div>
                    @endif
                </div>

                <div class="flex flex-wrap items-center gap-2 shrink-0">
                    @if ($canManage)
                        <button type="button" wire:click="openSubmissionsModal({{ $assignment->id }})" class="rounded-xl bg-aksentra-900 px-3.5 py-2 text-xs font-semibold text-white hover:bg-aksentra-800 cursor-pointer">
                            Periksa Pengumpulan ({{ $assignment->submissions_count }}/{{ $enrolledCount }})
                        </button>
                        <button type="button" wire:click="openEdit({{ $assignment->id }})" class="rounded-lg border border-slate-200 px-2.5 py-2 text-xs font-medium text-slate-600 hover:bg-slate-50 cursor-pointer">Edit</button>
                        <button type="button" x-on:click="window.aksentraConfirmDelete(async () => { await $wire.confirmDelete({{ $assignment->id }}); await $wire.deleteAssignment(); }, 'Hapus Tugas?', 'Tugas beserta seluruh pengumpulan siswa akan dihapus.')" class="rounded-lg border border-rose-200 px-2.5 py-2 text-xs font-medium text-rose-600 hover:bg-rose-50 cursor-pointer">Hapus</button>
                    @elseif ($studentProfile)
                        <button type="button" wire:click="openSubmitModal({{ $assignment->id }})" class="rounded-xl bg-aksentra-900 px-3.5 py-2 text-xs font-semibold text-white hover:bg-aksentra-800 cursor-pointer">
                            {{ $mySubmission ? 'Perbarui Pengumpulan' : 'Kumpulkan Tugas' }}
                        </button>
                    @endif
                </div>
            </div>

            {{-- Comments on Assignment --}}
            <div class="pt-3 border-t border-slate-100 space-y-2.5">
                <div class="text-[11px] font-semibold uppercase tracking-wider text-slate-400">
                    Komentar Tugas ({{ $assignment->comments->count() }})
                </div>
                @foreach ($assignment->comments as $comment)
                    <div class="rounded-xl bg-slate-50 px-3.5 py-2 text-xs">
                        <div class="flex items-center justify-between gap-2">
                            <span class="font-semibold text-slate-800">{{ $comment->author?->name }}</span>
                            <span class="text-[10px] text-slate-400">{{ $comment->created_at->diffForHumans() }}</span>
                        </div>
                        <p class="mt-0.5 text-slate-600">{{ $comment->body }}</p>
                    </div>
                @endforeach
                <form wire:submit="addComment({{ $assignment->id }})" class="flex gap-2">
                    <input type="text" wire:model="commentInputs.{{ $assignment->id }}" placeholder="Tulis komentar atau pertanyaan terkait tugas ini..." class="flex-1 rounded-xl border border-slate-200 px-3 py-1.5 text-xs">
                    <button type="submit" class="rounded-xl bg-slate-800 px-3.5 py-1.5 text-xs font-semibold text-white cursor-pointer">Kirim</button>
                </form>
            </div>
        </div>
    @empty
        <div class="rounded-2xl border border-dashed border-slate-300 bg-white p-10 text-center text-sm text-slate-500">
            Belum ada tugas pada kelas ini.
        </div>
    @endforelse

    {{-- Teacher Create / Edit Assignment Modal --}}
    <x-modal :show="$showFormModal" :title="$editingId ? 'Edit Tugas' : 'Buat Tugas Baru'" max-width="xl">
        <form wire:submit="saveAssignment" id="assignment-form" class="grid grid-cols-1 sm:grid-cols-2 gap-4">
            <div class="sm:col-span-2">
                <label class="block text-xs font-medium text-slate-700 mb-1">Judul Tugas *</label>
                <input type="text" wire:model="title" class="w-full rounded-xl border border-slate-200 px-3 py-2 text-sm">
                @error('title') <p class="mt-1 text-xs text-rose-600">{{ $message }}</p> @enderror
            </div>
            <div>
                <label class="block text-xs font-medium text-slate-700 mb-1">Batas Waktu (Deadline) *</label>
                <input type="datetime-local" wire:model="due_at" class="w-full rounded-xl border border-slate-200 px-3 py-2 text-sm">
                @error('due_at') <p class="mt-1 text-xs text-rose-600">{{ $message }}</p> @enderror
            </div>
            <div>
                <label class="block text-xs font-medium text-slate-700 mb-1">Skor Maksimal *</label>
                <input type="number" wire:model="max_score" class="w-full rounded-xl border border-slate-200 px-3 py-2 text-sm">
            </div>
            <div class="sm:col-span-2">
                <label class="block text-xs font-medium text-slate-700 mb-1">Instruksi Tugas</label>
                <textarea wire:model="description" rows="3" class="w-full rounded-xl border border-slate-200 px-3 py-2 text-sm"></textarea>
            </div>
            <div class="sm:col-span-2">
                <label class="block text-xs font-medium text-slate-700 mb-1">Lampiran Soal (Opsional, maks 10MB)</label>
                <input type="file" wire:model="attachment" class="w-full rounded-xl border border-slate-200 px-3 py-2 text-xs">
                @error('attachment') <p class="mt-1 text-xs text-rose-600">{{ $message }}</p> @enderror
            </div>
            <div class="flex items-center gap-4 sm:col-span-2">
                <label class="inline-flex items-center gap-2 text-xs text-slate-700 cursor-pointer">
                    <input type="checkbox" wire:model="allow_late_submission" class="rounded border-slate-300 text-aksentra-600">
                    <span>Izinkan pengumpulan terlambat</span>
                </label>
                <label class="inline-flex items-center gap-2 text-xs text-slate-700 cursor-pointer">
                    <input type="checkbox" wire:model="is_published" class="rounded border-slate-300 text-aksentra-600">
                    <span>Publikasikan</span>
                </label>
            </div>
        </form>
        <x-slot:footer>
            <button type="button" wire:click="closeModals" class="rounded-xl border border-slate-200 bg-white px-4 py-2 text-xs font-semibold text-slate-700 cursor-pointer">Batal</button>
            <button type="submit" form="assignment-form" class="rounded-xl bg-aksentra-900 px-4 py-2 text-xs font-semibold text-white cursor-pointer">Simpan Tugas</button>
        </x-slot:footer>
    </x-modal>

    {{-- Student Submit Assignment Modal --}}
    <x-modal :show="$showSubmitModal" title="Kumpulkan Tugas" subtitle="Unggah berkas jawaban (PDF, Word, PPT, Gambar, ZIP maks 10MB) atau tulis jawaban langsung." max-width="lg">
        <form wire:submit="submitAssignment" id="submit-form" class="space-y-4">
            <div>
                <label class="block text-xs font-medium text-slate-700 mb-1">Jawaban Teks / Catatan</label>
                <textarea wire:model="submission_text" rows="4" placeholder="Tulis jawaban atau keterangan tambahan..." class="w-full rounded-xl border border-slate-200 px-3 py-2 text-sm"></textarea>
                @error('submission_text') <p class="mt-1 text-xs text-rose-600">{{ $message }}</p> @enderror
            </div>
            <div>
                <label class="block text-xs font-medium text-slate-700 mb-1">Unggah Berkas Jawaban</label>
                <input type="file" wire:model="submission_file" class="w-full rounded-xl border border-slate-200 px-3 py-2 text-xs">
                <div wire:loading wire:target="submission_file" class="mt-1 text-xs text-aksentra-600">Mengunggah berkas...</div>
                @error('submission_file') <p class="mt-1 text-xs text-rose-600">{{ $message }}</p> @enderror
            </div>
        </form>
        <x-slot:footer>
            <button type="button" wire:click="closeModals" class="rounded-xl border border-slate-200 bg-white px-4 py-2 text-xs font-semibold text-slate-700 cursor-pointer">Batal</button>
            <button type="submit" form="submit-form" class="rounded-xl bg-aksentra-900 px-4 py-2 text-xs font-semibold text-white cursor-pointer">Kirim Pengumpulan</button>
        </x-slot:footer>
    </x-modal>

    {{-- Teacher Inspect & Grade Submissions Modal --}}
    <x-modal :show="$showSubmissionsModal && $inspectingAssignment" :title="'Pengumpulan Tugas: '.($inspectingAssignment?->title ?? '')" max-width="3xl">
        @if ($inspectingAssignment)
            <div class="space-y-4">
                @forelse ($inspectingAssignment->submissions as $sub)
                    <div class="rounded-xl border border-slate-200 p-4 space-y-3">
                        <div class="flex flex-wrap items-center justify-between gap-2">
                            <div>
                                <div class="text-sm font-semibold text-slate-900">{{ $sub->student?->full_name }} <span class="text-xs font-normal text-slate-500">({{ $sub->student?->nis }})</span></div>
                                <div class="text-xs text-slate-500">Dikumpulkan: {{ $sub->submitted_at?->format('d M Y H:i') }} @if($sub->is_late) &middot; <span class="text-rose-600 font-medium">Terlambat</span> @endif</div>
                            </div>
                            <x-status-badge :type="$sub->status === 'graded' ? 'success' : 'primary'" :label="$sub->status === 'graded' ? 'Sudah Dinilai' : 'Menunggu Nilai'" />
                        </div>

                        @if ($sub->submission_text)
                            <div class="rounded-lg bg-slate-50 p-3 text-xs text-slate-700">{{ $sub->submission_text }}</div>
                        @endif

                        @if ($sub->file_path)
                            <div>
                                <a href="{{ route('lms.files.submissions.download', $sub) }}" class="inline-flex items-center rounded-lg border border-aksentra-200 bg-aksentra-50 px-3 py-1.5 text-xs font-medium text-aksentra-700 hover:bg-aksentra-100">
                                    Unduh Berkas: {{ $sub->file_name }}
                                </a>
                            </div>
                        @endif

                        <div class="grid grid-cols-1 sm:grid-cols-12 gap-2 pt-2 border-t border-slate-100 items-start">
                            <div class="sm:col-span-3">
                                <input type="number" step="0.01" wire:model="gradeScores.{{ $sub->id }}" placeholder="Nilai (0-{{ $inspectingAssignment->max_score }})" class="w-full rounded-xl border border-slate-200 px-3 py-1.5 text-xs">
                                @error('gradeScores.'.$sub->id) <p class="mt-1 text-[11px] text-rose-600">{{ $message }}</p> @enderror
                            </div>
                            <div class="sm:col-span-6">
                                <input type="text" wire:model="gradeFeedbacks.{{ $sub->id }}" placeholder="Umpan balik untuk siswa..." class="w-full rounded-xl border border-slate-200 px-3 py-1.5 text-xs">
                            </div>
                            <div class="sm:col-span-3">
                                <button type="button" wire:click="gradeSubmission({{ $sub->id }})" class="w-full rounded-xl bg-aksentra-900 px-3 py-1.5 text-xs font-semibold text-white hover:bg-aksentra-800 cursor-pointer">
                                    Simpan Nilai
                                </button>
                            </div>
                        </div>
                    </div>
                @empty
                    <p class="text-center text-sm text-slate-500 py-6">Belum ada siswa yang mengumpulkan tugas ini.</p>
                @endforelse
            </div>
        @endif
        <x-slot:footer>
            <button type="button" wire:click="closeModals" class="rounded-xl bg-aksentra-900 px-4 py-2 text-xs font-semibold text-white cursor-pointer">Tutup</button>
        </x-slot:footer>
    </x-modal>

    <x-modal :show="$showDeleteModal" title="Hapus Tugas" max-width="md">
        <p class="text-sm text-slate-600">Apakah Anda yakin ingin menghapus tugas ini beserta seluruh pengumpulan siswa?</p>
        <x-slot:footer>
            <button type="button" wire:click="closeModals" class="rounded-xl border border-slate-200 bg-white px-4 py-2 text-xs font-semibold text-slate-700 cursor-pointer">Batal</button>
            <button type="button" wire:click="deleteAssignment" class="rounded-xl bg-rose-600 px-4 py-2 text-xs font-semibold text-white cursor-pointer">Hapus</button>
        </x-slot:footer>
    </x-modal>
</div>
