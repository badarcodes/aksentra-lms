<div class="space-y-5">
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
        <div>
            <h2 class="text-lg font-semibold text-slate-900">Bank Soal</h2>
            <p class="text-xs text-slate-500">Kelola bank soal berdasarkan mata pelajaran &amp; kategori, lengkap dengan soal pilihan ganda dan esai.</p>
        </div>
        <button type="button" wire:click="openCreateBank" class="rounded-xl bg-aksentra-900 px-4 py-2.5 text-xs font-semibold text-white hover:bg-aksentra-800 cursor-pointer">
            + Buat Bank Soal
        </button>
    </div>

    <x-flash-banner />

    <div class="rounded-2xl border border-slate-200/80 bg-white p-4 shadow-2xs">
        <div class="grid grid-cols-1 sm:grid-cols-4 gap-3">
            <div class="sm:col-span-2">
                <input type="text" wire:model.live.debounce.300ms="search" placeholder="Cari judul bank soal atau kategori..." class="w-full rounded-xl border border-slate-200 px-3.5 py-2 text-sm">
            </div>
            <select wire:model.live="subjectFilter" class="rounded-xl border border-slate-200 px-3 py-2 text-sm text-slate-700">
                <option value="">Semua Mata Pelajaran</option>
                @foreach ($subjects as $sub) <option value="{{ $sub->id }}">{{ $sub->name }}</option> @endforeach
            </select>
            <select wire:model.live="categoryFilter" class="rounded-xl border border-slate-200 px-3 py-2 text-sm text-slate-700">
                <option value="">Semua Kategori</option>
                @foreach (['Kuis', 'UTS', 'UAS', 'Latihan', 'HOTS'] as $cat)
                    <option value="{{ $cat }}">{{ $cat }}</option>
                @endforeach
            </select>
        </div>
    </div>

    <div class="rounded-2xl border border-slate-200/80 bg-white shadow-2xs overflow-hidden">
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-slate-200 text-sm">
                <thead class="bg-slate-50/80 text-left text-xs font-semibold uppercase tracking-wider text-slate-500">
                    <tr>
                        <th class="px-5 py-3.5">Bank Soal</th>
                        <th class="px-5 py-3.5">Mata Pelajaran</th>
                        <th class="px-5 py-3.5">Kategori / Tingkat</th>
                        <th class="px-5 py-3.5">Komposisi Soal</th>
                        <th class="px-5 py-3.5 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse ($banks as $bank)
                        <tr class="hover:bg-slate-50/60">
                            <td class="px-5 py-3.5">
                                <div class="font-semibold text-slate-900">{{ $bank->title }}</div>
                                <div class="text-xs text-slate-500 line-clamp-1">{{ $bank->description ?: '—' }}</div>
                            </td>
                            <td class="px-5 py-3.5 text-slate-700">{{ $bank->subject?->name }}</td>
                            <td class="px-5 py-3.5">
                                <x-status-badge type="primary" :label="$bank->category" />
                                @if ($bank->grade_level) <span class="ml-1 text-xs text-slate-500">Kls {{ $bank->grade_level }}</span> @endif
                            </td>
                            <td class="px-5 py-3.5 text-xs text-slate-600">
                                <strong>{{ $bank->questions_count }}</strong> soal ({{ $bank->mc_count }} PG &middot; {{ $bank->essay_count }} Esai)
                            </td>
                            <td class="px-5 py-3.5 text-right whitespace-nowrap">
                                <button type="button" wire:click="openQuestions({{ $bank->id }})" class="rounded-lg bg-aksentra-50 px-2.5 py-1.5 text-xs font-semibold text-aksentra-700 hover:bg-aksentra-100 cursor-pointer mr-1">
                                    Kelola Soal
                                </button>
                                <button type="button" wire:click="openEditBank({{ $bank->id }})" class="rounded-lg border border-slate-200 px-2.5 py-1.5 text-xs text-slate-600 hover:bg-slate-50 cursor-pointer">Edit</button>
                                <button type="button" x-on:click="window.aksentraConfirmDelete(async () => { await $wire.confirmDeleteBank({{ $bank->id }}); await $wire.deleteBank(); }, 'Hapus Bank Soal?', 'Seluruh butir soal dalam bank ini akan terhapus.')" class="rounded-lg border border-rose-200 px-2.5 py-1.5 text-xs text-rose-600 hover:bg-rose-50 cursor-pointer">Hapus</button>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="px-5 py-10 text-center text-sm text-slate-500">Belum ada bank soal.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="border-t border-slate-100 px-5 py-3">{{ $banks->links() }}</div>
    </div>

    {{-- Bank Create / Edit Modal --}}
    <x-modal :show="$showBankModal" :title="$editingBankId ? 'Edit Bank Soal' : 'Buat Bank Soal Baru'" max-width="xl">
        <form wire:submit="saveBank" id="bank-form" class="grid grid-cols-1 sm:grid-cols-2 gap-4">
            <div class="sm:col-span-2">
                <label class="block text-xs font-medium text-slate-700 mb-1">Judul Bank Soal *</label>
                <input type="text" wire:model="title" class="w-full rounded-xl border border-slate-200 px-3 py-2 text-sm">
                @error('title') <p class="mt-1 text-xs text-rose-600">{{ $message }}</p> @enderror
            </div>
            <div>
                <label class="block text-xs font-medium text-slate-700 mb-1">Mata Pelajaran *</label>
                <select wire:model="subject_id" class="w-full rounded-xl border border-slate-200 px-3 py-2 text-sm">
                    <option value="">Pilih Mata Pelajaran</option>
                    @foreach ($subjects as $sub) <option value="{{ $sub->id }}">{{ $sub->name }}</option> @endforeach
                </select>
                @error('subject_id') <p class="mt-1 text-xs text-rose-600">{{ $message }}</p> @enderror
            </div>
            <div>
                <label class="block text-xs font-medium text-slate-700 mb-1">Kategori *</label>
                <select wire:model="category" class="w-full rounded-xl border border-slate-200 px-3 py-2 text-sm">
                    @foreach (['Kuis', 'UTS', 'UAS', 'Latihan', 'HOTS'] as $cat) <option value="{{ $cat }}">{{ $cat }}</option> @endforeach
                </select>
            </div>
            <div>
                <label class="block text-xs font-medium text-slate-700 mb-1">Tingkat</label>
                <input type="text" wire:model="grade_level" placeholder="X / XI / XII" class="w-full rounded-xl border border-slate-200 px-3 py-2 text-sm">
            </div>
            <div class="flex items-center pt-5">
                <label class="inline-flex items-center gap-2 text-sm text-slate-700 cursor-pointer">
                    <input type="checkbox" wire:model="is_active" class="rounded border-slate-300 text-aksentra-600">
                    <span>Bank Soal Aktif</span>
                </label>
            </div>
            <div class="sm:col-span-2">
                <label class="block text-xs font-medium text-slate-700 mb-1">Deskripsi</label>
                <textarea wire:model="description" rows="2" class="w-full rounded-xl border border-slate-200 px-3 py-2 text-sm"></textarea>
            </div>
        </form>
        <x-slot:footer>
            <button type="button" wire:click="closeModals" class="rounded-xl border border-slate-200 bg-white px-4 py-2 text-xs font-semibold text-slate-700 cursor-pointer">Batal</button>
            <button type="submit" form="bank-form" class="rounded-xl bg-aksentra-900 px-4 py-2 text-xs font-semibold text-white cursor-pointer">Simpan Bank Soal</button>
        </x-slot:footer>
    </x-modal>

    {{-- Questions Manager Modal --}}
    <x-modal :show="$showQuestionsModal && $activeBank" :title="'Kelola Soal: '.($activeBank?->title ?? '')" subtitle="Tambah dan kelola butir soal Pilihan Ganda maupun Esai." max-width="4xl">
        @if ($activeBank)
            <div class="space-y-6">
                <form wire:submit="saveQuestion" class="rounded-xl border border-slate-200 bg-slate-50/70 p-4 space-y-3">
                    <div class="flex items-center justify-between">
                        <h4 class="text-xs font-semibold uppercase tracking-wider text-aksentra-700">
                            {{ $editingQuestionId ? 'Edit Butir Soal' : 'Tambah Butir Soal Baru' }}
                        </h4>
                        @if ($editingQuestionId)
                            <button type="button" wire:click="resetQuestionForm" class="text-xs text-slate-500 hover:underline cursor-pointer">Batal Edit</button>
                        @endif
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                        <div>
                            <label class="block text-xs font-medium text-slate-700 mb-1">Tipe Soal *</label>
                            <select wire:model.live="q_type" class="w-full rounded-xl border border-slate-200 bg-white px-3 py-2 text-xs">
                                <option value="multiple_choice">Pilihan Ganda</option>
                                <option value="essay">Esai / Uraian</option>
                            </select>
                        </div>
                        <div>
                            <label class="block text-xs font-medium text-slate-700 mb-1">Bobot Poin *</label>
                            <input type="number" wire:model="q_points" min="1" max="100" class="w-full rounded-xl border border-slate-200 bg-white px-3 py-2 text-xs">
                        </div>
                        <div>
                            <label class="block text-xs font-medium text-slate-700 mb-1">Kesulitan</label>
                            <select wire:model="q_difficulty" class="w-full rounded-xl border border-slate-200 bg-white px-3 py-2 text-xs">
                                <option value="easy">Mudah</option>
                                <option value="medium">Sedang</option>
                                <option value="hard">Sulit</option>
                            </select>
                        </div>
                    </div>

                    <div>
                        <label class="block text-xs font-medium text-slate-700 mb-1">Pertanyaan *</label>
                        <textarea wire:model="q_text" rows="2" class="w-full rounded-xl border border-slate-200 bg-white px-3 py-2 text-sm"></textarea>
                        @error('q_text') <p class="mt-1 text-xs text-rose-600">{{ $message }}</p> @enderror
                    </div>

                    @if ($q_type === 'multiple_choice')
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                            <div><label class="text-xs font-medium text-slate-700">Pilihan A *</label><input type="text" wire:model="option_a" class="mt-0.5 w-full rounded-xl border border-slate-200 bg-white px-3 py-1.5 text-xs"></div>
                            <div><label class="text-xs font-medium text-slate-700">Pilihan B *</label><input type="text" wire:model="option_b" class="mt-0.5 w-full rounded-xl border border-slate-200 bg-white px-3 py-1.5 text-xs"></div>
                            <div><label class="text-xs font-medium text-slate-700">Pilihan C *</label><input type="text" wire:model="option_c" class="mt-0.5 w-full rounded-xl border border-slate-200 bg-white px-3 py-1.5 text-xs"></div>
                            <div><label class="text-xs font-medium text-slate-700">Pilihan D *</label><input type="text" wire:model="option_d" class="mt-0.5 w-full rounded-xl border border-slate-200 bg-white px-3 py-1.5 text-xs"></div>
                            <div>
                                <label class="text-xs font-medium text-slate-700">Kunci Jawaban *</label>
                                <select wire:model="q_correct_option" class="mt-0.5 w-full rounded-xl border border-slate-200 bg-white px-3 py-1.5 text-xs">
                                    <option value="A">A</option><option value="B">B</option><option value="C">C</option><option value="D">D</option>
                                </select>
                            </div>
                        </div>
                    @endif

                    <div class="flex justify-end">
                        <button type="submit" class="rounded-xl bg-aksentra-900 px-4 py-2 text-xs font-semibold text-white cursor-pointer">
                            {{ $editingQuestionId ? 'Simpan Perubahan Soal' : '+ Tambah Soal' }}
                        </button>
                    </div>
                </form>

                {{-- Existing Questions List --}}
                <div class="space-y-2.5">
                    <h4 class="text-xs font-semibold uppercase tracking-wider text-slate-500">Daftar Butir Soal ({{ $activeBank->questions->count() }})</h4>
                    @forelse ($activeBank->questions as $idx => $q)
                        <div class="rounded-xl border border-slate-200 p-3.5 text-xs space-y-1.5">
                            <div class="flex items-start justify-between gap-2">
                                <div class="flex items-center gap-2">
                                    <span class="font-bold text-slate-700">#{{ $idx + 1 }}</span>
                                    <x-status-badge :type="$q->type === 'multiple_choice' ? 'primary' : 'info'" :label="$q->type === 'multiple_choice' ? 'Pilihan Ganda' : 'Esai'" />
                                    <span class="text-slate-500">{{ $q->points }} poin</span>
                                </div>
                                <div class="flex gap-1.5">
                                    <button type="button" wire:click="editQuestion({{ $q->id }})" class="text-aksentra-600 hover:underline cursor-pointer">Edit</button>
                                    <button type="button" x-on:click="window.aksentraConfirmDelete(() => $wire.deleteQuestion({{ $q->id }}), 'Hapus Butir Soal?')" class="text-rose-600 hover:underline cursor-pointer">Hapus</button>
                                </div>
                            </div>
                            <p class="text-sm text-slate-900">{{ $q->question_text }}</p>
                            @if ($q->type === 'multiple_choice' && $q->options)
                                <div class="grid grid-cols-2 gap-1 pt-1">
                                    @foreach ($q->options as $opt)
                                        <div class="rounded-lg px-2 py-1 {{ $opt['key'] === $q->correct_option ? 'bg-emerald-50 text-emerald-800 font-semibold' : 'bg-slate-50 text-slate-600' }}">
                                            {{ $opt['key'] }}. {{ $opt['text'] }}
                                        </div>
                                    @endforeach
                                </div>
                            @endif
                        </div>
                    @empty
                        <p class="text-xs text-slate-400">Belum ada soal di bank soal ini.</p>
                    @endforelse
                </div>
            </div>
        @endif
        <x-slot:footer>
            <button type="button" wire:click="closeModals" class="rounded-xl bg-aksentra-900 px-4 py-2 text-xs font-semibold text-white cursor-pointer">Tutup</button>
        </x-slot:footer>
    </x-modal>

    <x-modal :show="$showDeleteBankModal" title="Hapus Bank Soal" max-width="md">
        <p class="text-sm text-slate-600">Apakah Anda yakin ingin menghapus bank soal beserta seluruh butir soalnya?</p>
        <x-slot:footer>
            <button type="button" wire:click="closeModals" class="rounded-xl border border-slate-200 bg-white px-4 py-2 text-xs font-semibold text-slate-700 cursor-pointer">Batal</button>
            <button type="button" wire:click="deleteBank" class="rounded-xl bg-rose-600 px-4 py-2 text-xs font-semibold text-white cursor-pointer">Hapus</button>
        </x-slot:footer>
    </x-modal>
</div>
