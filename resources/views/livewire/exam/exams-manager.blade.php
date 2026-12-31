<div class="space-y-5">
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
        <div>
            <div class="flex items-center gap-2">
                <h2 class="text-lg font-semibold text-slate-900">Ujian &amp; Kuis</h2>
                <x-status-badge :type="$isManager ? 'primary' : 'info'" :label="$isManager ? 'Mode Pengajar' : 'Mode Siswa'" />
            </div>
            <p class="text-xs text-slate-500 mt-0.5">
                {{ $isManager ? 'Atur jadwal, durasi, pengacakan soal, serta periksa jawaban esai siswa.' : 'Ikuti kuis dan ujian terjadwal khusus untuk kelas Anda dengan penyimpanan otomatis.' }}
            </p>
        </div>

        @if ($isManager)
            <button type="button" wire:click="openCreate" class="rounded-xl bg-aksentra-900 px-4 py-2.5 text-xs font-semibold text-white hover:bg-aksentra-800 cursor-pointer">
                + Jadwalkan Ujian / Kuis
            </button>
        @endif
    </div>

    <x-flash-banner />

    <div class="rounded-2xl border border-slate-200/80 bg-white p-4 shadow-2xs">
        <div class="grid grid-cols-1 sm:grid-cols-4 gap-3">
            <div class="sm:col-span-2">
                <input type="text" wire:model.live.debounce.300ms="search" placeholder="Cari judul ujian atau kuis..." class="w-full rounded-xl border border-slate-200 px-3.5 py-2 text-sm">
            </div>
            <select wire:model.live="typeFilter" class="rounded-xl border border-slate-200 px-3 py-2 text-sm text-slate-700">
                <option value="">Semua Jenis</option>
                <option value="kuis">Kuis</option>
                <option value="uts">UTS</option>
                <option value="uas">UAS</option>
                <option value="ujian">Ujian Lainnya</option>
            </select>
            @if ($isManager)
                <select wire:model.live="classroomFilter" class="rounded-xl border border-slate-200 px-3 py-2 text-sm text-slate-700">
                    <option value="">Semua Kelas</option>
                    @foreach ($classrooms as $cls) <option value="{{ $cls->id }}">{{ $cls->name }}</option> @endforeach
                </select>
            @endif
        </div>
    </div>

    <div class="rounded-2xl border border-slate-200/80 bg-white shadow-2xs overflow-hidden">
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-slate-200 text-sm">
                <thead class="bg-slate-50/80 text-left text-xs font-semibold uppercase tracking-wider text-slate-500">
                    <tr>
                        <th class="px-5 py-3.5">Ujian / Kuis</th>
                        <th class="px-5 py-3.5">Kelas &amp; Mapel</th>
                        <th class="px-5 py-3.5">Jadwal &amp; Durasi</th>
                        <th class="px-5 py-3.5">Status</th>
                        <th class="px-5 py-3.5 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse ($exams as $exam)
                        @php
                            $scheduleState = $exam->scheduleStatus();
                            $myAttempt = (! $isManager && $studentProfile)
                                ? $exam->attempts->firstWhere('student_id', $studentProfile->id)
                                : null;
                        @endphp
                        <tr class="hover:bg-slate-50/60">
                            <td class="px-5 py-3.5">
                                <div class="flex items-center gap-2">
                                    <span class="font-semibold text-slate-900">{{ $exam->title }}</span>
                                    <x-status-badge type="primary" :label="strtoupper($exam->type)" />
                                </div>
                                <div class="text-xs text-slate-500">
                                    Acak Soal: {{ $exam->shuffle_questions ? 'Ya' : 'Tidak' }} &middot; Acak Opsi: {{ $exam->shuffle_options ? 'Ya' : 'Tidak' }} &middot; KKM {{ $exam->passing_score }}
                                </div>
                            </td>
                            <td class="px-5 py-3.5 text-xs">
                                <div class="font-semibold text-slate-800">{{ $exam->classroom?->name }}</div>
                                <div class="text-slate-500">{{ $exam->subject?->name }}</div>
                            </td>
                            <td class="px-5 py-3.5 text-xs text-slate-600">
                                <div>{{ $exam->start_at->format('d M Y H:i') }} – {{ $exam->end_at->format('d M Y H:i') }}</div>
                                <div class="font-medium text-slate-800">Durasi: {{ $exam->duration_minutes }} menit</div>
                            </td>
                            <td class="px-5 py-3.5 whitespace-nowrap">
                                @if (! $isManager && $myAttempt)
                                    @if ($myAttempt->status === 'graded')
                                        <x-status-badge type="success" :label="'Selesai · Nilai '.$myAttempt->percentage_score" />
                                    @elseif ($myAttempt->status === 'submitted')
                                        <x-status-badge type="info" label="Menunggu Koreksi Esai" />
                                    @else
                                        <x-status-badge type="warning" label="Sedang Dikerjakan" />
                                    @endif
                                @else
                                    @php
                                        $badgeType = match($scheduleState) {
                                            'ongoing' => 'success',
                                            'upcoming' => 'info',
                                            'closed' => 'neutral',
                                            default => 'warning',
                                        };
                                        $badgeLabel = match($scheduleState) {
                                            'ongoing' => 'Berlangsung',
                                            'upcoming' => 'Akan Datang',
                                            'closed' => 'Ditutup',
                                            default => 'Draft',
                                        };
                                    @endphp
                                    <x-status-badge :type="$badgeType" :label="$badgeLabel" />
                                @endif
                            </td>
                            <td class="px-5 py-3.5 text-right whitespace-nowrap">
                                @if ($isManager)
                                    <button type="button" wire:click="openGradingModal({{ $exam->id }})" class="rounded-lg bg-aksentra-50 px-2.5 py-1.5 text-xs font-semibold text-aksentra-700 hover:bg-aksentra-100 cursor-pointer mr-1">
                                        Koreksi ({{ $exam->attempts_count }})
                                    </button>
                                    <button type="button" wire:click="openEdit({{ $exam->id }})" class="rounded-lg border border-slate-200 px-2.5 py-1.5 text-xs text-slate-600 cursor-pointer">Edit</button>
                                    <button type="button" x-on:click="window.aksentraConfirmDelete(async () => { await $wire.confirmDelete({{ $exam->id }}); await $wire.delete(); }, 'Hapus Jadwal Ujian?', 'Data ujian beserta hasil pengerjaan akan dihapus.')" class="rounded-lg border border-rose-200 px-2.5 py-1.5 text-xs text-rose-600 cursor-pointer">Hapus</button>
                                @elseif ($studentProfile)
                                    @if ($myAttempt && in_array($myAttempt->status, ['submitted', 'graded'], true))
                                        <a href="{{ route('exams.results') }}" class="rounded-xl border border-slate-200 px-3 py-1.5 text-xs font-semibold text-slate-700 hover:bg-slate-50">Lihat Hasil</a>
                                    @elseif ($scheduleState === 'ongoing')
                                        <a href="{{ route('exams.take', $exam) }}" class="rounded-xl bg-aksentra-900 px-3.5 py-1.5 text-xs font-semibold text-white hover:bg-aksentra-800">
                                            {{ $myAttempt ? 'Lanjutkan Ujian' : 'Mulai Ujian' }}
                                        </a>
                                    @else
                                        <span class="text-xs text-slate-400">Di luar jadwal</span>
                                    @endif
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="px-5 py-10 text-center text-sm text-slate-500">Belum ada jadwal ujian atau kuis.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="border-t border-slate-100 px-5 py-3">{{ $exams->links() }}</div>
    </div>

    {{-- Create / Edit Exam Modal --}}
    <x-modal :show="$showFormModal" :title="$editingId ? 'Edit Jadwal Ujian' : 'Jadwalkan Ujian / Kuis'" max-width="2xl">
        <form wire:submit="save" id="exam-form" class="grid grid-cols-1 sm:grid-cols-2 gap-4">
            <div class="sm:col-span-2">
                <label class="block text-xs font-medium text-slate-700 mb-1">Judul Ujian / Kuis *</label>
                <input type="text" wire:model="title" class="w-full rounded-xl border border-slate-200 px-3 py-2 text-sm">
                @error('title') <p class="mt-1 text-xs text-rose-600">{{ $message }}</p> @enderror
            </div>
            <div>
                <label class="block text-xs font-medium text-slate-700 mb-1">Jenis *</label>
                <select wire:model="type" class="w-full rounded-xl border border-slate-200 px-3 py-2 text-sm">
                    <option value="kuis">Kuis</option>
                    <option value="uts">UTS</option>
                    <option value="uas">UAS</option>
                    <option value="ujian">Ujian Lainnya</option>
                </select>
            </div>
            <div>
                <label class="block text-xs font-medium text-slate-700 mb-1">Bank Soal *</label>
                <select wire:model.live="question_bank_id" class="w-full rounded-xl border border-slate-200 px-3 py-2 text-sm">
                    <option value="">Pilih Bank Soal</option>
                    @foreach ($questionBanks as $b) <option value="{{ $b->id }}">{{ $b->title }} ({{ $b->subject?->name }})</option> @endforeach
                </select>
                @error('question_bank_id') <p class="mt-1 text-xs text-rose-600">{{ $message }}</p> @enderror
            </div>
            <div>
                <label class="block text-xs font-medium text-slate-700 mb-1">Kelas Target *</label>
                <select wire:model="classroom_id" class="w-full rounded-xl border border-slate-200 px-3 py-2 text-sm">
                    <option value="">Pilih Kelas</option>
                    @foreach ($classrooms as $cls) <option value="{{ $cls->id }}">{{ $cls->name }} ({{ $cls->academicYear?->name }})</option> @endforeach
                </select>
                @error('classroom_id') <p class="mt-1 text-xs text-rose-600">{{ $message }}</p> @enderror
            </div>
            <div>
                <label class="block text-xs font-medium text-slate-700 mb-1">Mata Pelajaran *</label>
                <select wire:model="subject_id" class="w-full rounded-xl border border-slate-200 px-3 py-2 text-sm">
                    <option value="">Pilih Mata Pelajaran</option>
                    @foreach ($subjects as $sub) <option value="{{ $sub->id }}">{{ $sub->name }}</option> @endforeach
                </select>
            </div>
            <div>
                <label class="block text-xs font-medium text-slate-700 mb-1">Tahun Ajaran *</label>
                <select wire:model="academic_year_id" class="w-full rounded-xl border border-slate-200 px-3 py-2 text-sm">
                    @foreach ($academicYears as $ay) <option value="{{ $ay->id }}">{{ $ay->name }}</option> @endforeach
                </select>
            </div>
            <div>
                <label class="block text-xs font-medium text-slate-700 mb-1">Semester *</label>
                <select wire:model="semester_id" class="w-full rounded-xl border border-slate-200 px-3 py-2 text-sm">
                    @foreach ($semesters as $sem) <option value="{{ $sem->id }}">{{ $sem->name }}</option> @endforeach
                </select>
            </div>
            <div>
                <label class="block text-xs font-medium text-slate-700 mb-1">Waktu Mulai *</label>
                <input type="datetime-local" wire:model="start_at" class="w-full rounded-xl border border-slate-200 px-3 py-2 text-sm">
            </div>
            <div>
                <label class="block text-xs font-medium text-slate-700 mb-1">Waktu Selesai *</label>
                <input type="datetime-local" wire:model="end_at" class="w-full rounded-xl border border-slate-200 px-3 py-2 text-sm">
                @error('end_at') <p class="mt-1 text-xs text-rose-600">{{ $message }}</p> @enderror
            </div>
            <div>
                <label class="block text-xs font-medium text-slate-700 mb-1">Durasi (Menit) *</label>
                <input type="number" wire:model="duration_minutes" min="5" max="360" class="w-full rounded-xl border border-slate-200 px-3 py-2 text-sm">
            </div>
            <div>
                <label class="block text-xs font-medium text-slate-700 mb-1">Nilai Kelulusan (KKM) *</label>
                <input type="number" wire:model="passing_score" min="0" max="100" class="w-full rounded-xl border border-slate-200 px-3 py-2 text-sm">
            </div>
            <div class="sm:col-span-2 flex flex-wrap gap-4 pt-1">
                <label class="inline-flex items-center gap-2 text-xs text-slate-700 cursor-pointer"><input type="checkbox" wire:model="shuffle_questions" class="rounded border-slate-300"> Acak Urutan Soal</label>
                <label class="inline-flex items-center gap-2 text-xs text-slate-700 cursor-pointer"><input type="checkbox" wire:model="shuffle_options" class="rounded border-slate-300"> Acak Pilihan Jawaban</label>
                <label class="inline-flex items-center gap-2 text-xs text-slate-700 cursor-pointer"><input type="checkbox" wire:model="is_published" class="rounded border-slate-300"> Publikasikan</label>
            </div>
        </form>
        <x-slot:footer>
            <button type="button" wire:click="closeModals" class="rounded-xl border border-slate-200 bg-white px-4 py-2 text-xs font-semibold text-slate-700 cursor-pointer">Batal</button>
            <button type="submit" form="exam-form" class="rounded-xl bg-aksentra-900 px-4 py-2 text-xs font-semibold text-white cursor-pointer">Simpan Jadwal</button>
        </x-slot:footer>
    </x-modal>

    {{-- Teacher Essay Grading Modal --}}
    <x-modal :show="$showGradingModal && $gradingExam" :title="'Koreksi & Hasil Ujian: '.($gradingExam?->title ?? '')" subtitle="Pilihan ganda dinilai otomatis. Berikan skor manual untuk jawaban esai di bawah ini." max-width="4xl">
        @if ($gradingExam)
            <div class="space-y-4">
                @forelse ($gradingExam->attempts as $attempt)
                    <div class="rounded-xl border border-slate-200 p-4 space-y-3">
                        <div class="flex flex-wrap items-center justify-between gap-2 border-b border-slate-100 pb-2.5">
                            <div>
                                <div class="text-sm font-semibold text-slate-900">{{ $attempt->student?->full_name }} ({{ $attempt->student?->nis }})</div>
                                <div class="text-xs text-slate-500">PG Otomatis: {{ $attempt->auto_score }} &middot; Esai: {{ $attempt->manual_score }} &middot; Total: <strong>{{ $attempt->percentage_score }}%</strong></div>
                            </div>
                            <x-status-badge :type="$attempt->status === 'graded' ? 'success' : 'warning'" :label="ucfirst($attempt->status)" />
                        </div>

                        @php $essayAnswers = $attempt->answers->filter(fn($a) => $a->question?->type === 'essay'); @endphp
                        @forelse ($essayAnswers as $ans)
                            <div class="rounded-lg bg-slate-50 p-3 space-y-2 text-xs">
                                <div class="font-semibold text-slate-800">Esai (Maks {{ $ans->question->points }} poin): {{ $ans->question->question_text }}</div>
                                <div class="rounded-lg bg-white border border-slate-200 p-2.5 text-slate-700">{{ $ans->essay_answer ?: '(Tidak dijawab)' }}</div>
                                <div class="grid grid-cols-1 sm:grid-cols-12 gap-2">
                                    <div class="sm:col-span-3">
                                        <input type="number" step="0.5" wire:model="essayScores.{{ $ans->id }}" placeholder="Skor (0-{{ $ans->question->points }})" class="w-full rounded-lg border border-slate-200 bg-white px-2.5 py-1.5 text-xs">
                                        @error('essayScores.'.$ans->id) <p class="mt-1 text-[11px] text-rose-600">{{ $message }}</p> @enderror
                                    </div>
                                    <div class="sm:col-span-6">
                                        <input type="text" wire:model="essayFeedbacks.{{ $ans->id }}" placeholder="Catatan koreksi guru..." class="w-full rounded-lg border border-slate-200 bg-white px-2.5 py-1.5 text-xs">
                                    </div>
                                    <div class="sm:col-span-3">
                                        <button type="button" wire:click="saveEssayGrade({{ $ans->id }})" class="w-full rounded-lg bg-aksentra-900 px-3 py-1.5 text-xs font-semibold text-white cursor-pointer">Simpan Skor</button>
                                    </div>
                                </div>
                            </div>
                        @empty
                            <p class="text-xs text-slate-400">Tidak ada soal esai pada ujian ini (seluruh soal dinilai otomatis).</p>
                        @endforelse
                    </div>
                @empty
                    <p class="text-center text-sm text-slate-500 py-6">Belum ada siswa yang mengerjakan ujian ini.</p>
                @endforelse
            </div>
        @endif
        <x-slot:footer>
            <button type="button" wire:click="closeModals" class="rounded-xl bg-aksentra-900 px-4 py-2 text-xs font-semibold text-white cursor-pointer">Tutup</button>
        </x-slot:footer>
    </x-modal>

    <x-modal :show="$showDeleteModal" title="Hapus Jadwal Ujian" max-width="md">
        <p class="text-sm text-slate-600">Apakah Anda yakin ingin menghapus ujian ini?</p>
        <x-slot:footer>
            <button type="button" wire:click="closeModals" class="rounded-xl border border-slate-200 bg-white px-4 py-2 text-xs font-semibold text-slate-700 cursor-pointer">Batal</button>
            <button type="button" wire:click="delete" class="rounded-xl bg-rose-600 px-4 py-2 text-xs font-semibold text-white cursor-pointer">Hapus</button>
        </x-slot:footer>
    </x-modal>
</div>
