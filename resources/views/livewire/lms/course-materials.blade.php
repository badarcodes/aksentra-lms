<div class="space-y-5">
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
        <div class="flex flex-wrap items-center gap-2 flex-1">
            <input type="text" wire:model.live.debounce.300ms="search" placeholder="Cari materi, bab, atau pertemuan..." class="w-full sm:w-72 rounded-xl border border-slate-200 bg-white px-3.5 py-2 text-sm">
            <select wire:model.live="typeFilter" class="rounded-xl border border-slate-200 bg-white px-3 py-2 text-sm text-slate-700">
                <option value="">Semua Format</option>
                <option value="pdf">PDF</option>
                <option value="word">Word (DOC/DOCX)</option>
                <option value="powerpoint">PowerPoint (PPT/PPTX)</option>
                <option value="image">Gambar</option>
                <option value="video">Video</option>
                <option value="text">Teks / Ringkasan</option>
            </select>
        </div>

        @if ($canManage)
            <button type="button" wire:click="openCreate" class="rounded-xl bg-aksentra-900 px-4 py-2.5 text-xs font-semibold text-white hover:bg-aksentra-800 cursor-pointer shrink-0">
                + Tambah Materi
            </button>
        @endif
    </div>

    <x-flash-banner />

    @forelse ($groupedByChapter as $chapterHeading => $chapterMaterials)
        <div class="rounded-2xl border border-slate-200/80 bg-white shadow-2xs overflow-hidden">
            <div class="border-b border-slate-100 bg-slate-50/70 px-5 py-3.5 flex items-center justify-between">
                <h3 class="text-sm font-semibold text-slate-900">{{ $chapterHeading }}</h3>
                <span class="text-xs text-slate-500">{{ $chapterMaterials->count() }} materi</span>
            </div>

            <div class="divide-y divide-slate-100">
                @foreach ($chapterMaterials as $material)
                    @php
                        $isCompleted = in_array($material->id, $completedIds, true);
                        $typeLabel = match($material->content_type) {
                            'pdf' => 'PDF',
                            'word' => 'Word',
                            'powerpoint' => 'PowerPoint',
                            'image' => 'Gambar',
                            'video' => 'Video',
                            default => 'Teks',
                        };
                    @endphp
                    <div class="p-5 space-y-3">
                        <div class="flex flex-col sm:flex-row sm:items-start sm:justify-between gap-3">
                            <div class="space-y-1">
                                <div class="flex flex-wrap items-center gap-2">
                                    <span class="text-[11px] font-semibold uppercase tracking-wide text-aksentra-700">
                                        Pertemuan {{ $material->meeting_number }}@if($material->meeting_title): {{ $material->meeting_title }}@endif
                                    </span>
                                    <x-status-badge type="primary" :label="$typeLabel" />
                                    @if (! $material->is_published)
                                        <x-status-badge type="warning" label="Draft" />
                                    @endif
                                    @if (! $canManage && $studentProfile)
                                        <x-status-badge :type="$isCompleted ? 'success' : 'neutral'" :label="$isCompleted ? 'Sudah Dipelajari' : 'Belum Dipelajari'" />
                                    @endif
                                </div>

                                <h4 class="text-base font-semibold text-slate-900">{{ $material->title }}</h4>
                                @if ($material->description)
                                    <p class="text-xs sm:text-sm text-slate-600">{{ $material->description }}</p>
                                @endif

                                {{-- Attachments / Media --}}
                                <div class="pt-1 flex flex-wrap items-center gap-2">
                                    @if ($material->file_path)
                                        <a href="{{ route('lms.files.materials.download', $material) }}" class="inline-flex items-center gap-1.5 rounded-lg border border-slate-200 bg-slate-50 px-3 py-1.5 text-xs font-medium text-slate-700 hover:bg-slate-100">
                                            <span>Unduh {{ $material->file_name }}</span>
                                            @if ($material->file_size)
                                                <span class="text-slate-400">({{ $material->formattedFileSize() }})</span>
                                            @endif
                                        </a>
                                        @if (in_array($material->content_type, ['image', 'pdf', 'video'], true))
                                            <a href="{{ route('lms.files.materials.preview', $material) }}" target="_blank" class="inline-flex items-center rounded-lg border border-aksentra-200 bg-aksentra-50/60 px-3 py-1.5 text-xs font-medium text-aksentra-700 hover:bg-aksentra-100/60">
                                                Pratinjau
                                            </a>
                                        @endif
                                    @endif

                                    @if ($material->video_url)
                                        <a href="{{ $material->video_url }}" target="_blank" rel="noopener noreferrer" class="inline-flex items-center rounded-lg border border-sky-200 bg-sky-50 px-3 py-1.5 text-xs font-medium text-sky-700 hover:bg-sky-100">
                                            Buka Tautan Video &nearr;
                                        </a>
                                    @endif
                                </div>
                            </div>

                            <div class="flex items-center gap-2 shrink-0">
                                @if (! $canManage && $studentProfile)
                                    <button
                                        type="button"
                                        wire:click="toggleCompletion({{ $material->id }})"
                                        class="rounded-xl px-3 py-1.5 text-xs font-semibold transition cursor-pointer {{ $isCompleted ? 'border border-emerald-200 bg-emerald-50 text-emerald-700 hover:bg-emerald-100' : 'bg-aksentra-900 text-white hover:bg-aksentra-800' }}"
                                    >
                                        {{ $isCompleted ? '✓ Sudah Dipelajari' : 'Tandai Selesai' }}
                                    </button>
                                @endif

                                @if ($canManage)
                                    <button type="button" wire:click="openEdit({{ $material->id }})" class="rounded-lg border border-slate-200 px-2.5 py-1.5 text-xs font-medium text-slate-600 hover:bg-slate-50 cursor-pointer">Edit</button>
                                    <button type="button" x-on:click="window.aksentraConfirmDelete(async () => { await $wire.confirmDelete({{ $material->id }}); await $wire.delete(); }, 'Hapus Materi?', 'Materi beserta berkas lampirannya akan dihapus permanen.')" class="rounded-lg border border-rose-200 px-2.5 py-1.5 text-xs font-medium text-rose-600 hover:bg-rose-50 cursor-pointer">Hapus</button>
                                @endif
                            </div>
                        </div>

                        {{-- Comments on Material --}}
                        <div class="pt-3 border-t border-slate-100 space-y-2.5">
                            <div class="text-[11px] font-semibold uppercase tracking-wider text-slate-400">
                                Komentar Materi ({{ $material->comments->count() }})
                            </div>

                            @foreach ($material->comments as $comment)
                                <div class="rounded-xl bg-slate-50 px-3.5 py-2 text-xs">
                                    <div class="flex items-center justify-between gap-2">
                                        <span class="font-semibold text-slate-800">{{ $comment->author?->name }}</span>
                                        <span class="text-[10px] text-slate-400">{{ $comment->created_at->diffForHumans() }}</span>
                                    </div>
                                    <p class="mt-0.5 text-slate-600">{{ $comment->body }}</p>
                                </div>
                            @endforeach

                            <form wire:submit="addComment({{ $material->id }})" class="flex gap-2">
                                <input
                                    type="text"
                                    wire:model="commentInputs.{{ $material->id }}"
                                    placeholder="Tulis pertanyaan atau komentar pada materi ini..."
                                    class="flex-1 rounded-xl border border-slate-200 px-3 py-1.5 text-xs"
                                >
                                <button type="submit" class="rounded-xl bg-slate-800 px-3.5 py-1.5 text-xs font-semibold text-white hover:bg-slate-700 cursor-pointer">
                                    Kirim
                                </button>
                            </form>
                        </div>
                    </div>
                @endforeach
            </div>
        </div>
    @empty
        <div class="rounded-2xl border border-dashed border-slate-300 bg-white p-10 text-center text-sm text-slate-500">
            Belum ada materi pembelajaran pada kelas ini.
        </div>
    @endforelse

    {{-- Create / Edit Material Modal --}}
    <x-modal :show="$showFormModal" :title="$editingId ? 'Edit Materi Pembelajaran' : 'Tambah Materi Pembelajaran'" subtitle="Susun materi berdasarkan Bab dan Pertemuan. Mendukung PDF, Word, PowerPoint, Gambar, dan Video." max-width="2xl">
        <form wire:submit="save" id="material-form" class="grid grid-cols-1 sm:grid-cols-2 gap-4">
            <div>
                <label class="block text-xs font-medium text-slate-700 mb-1">Nomor Bab *</label>
                <input type="number" wire:model="chapter_number" min="1" class="w-full rounded-xl border border-slate-200 px-3 py-2 text-sm">
            </div>
            <div>
                <label class="block text-xs font-medium text-slate-700 mb-1">Judul Bab *</label>
                <input type="text" wire:model="chapter_title" placeholder="cth. Eksponen dan Logaritma" class="w-full rounded-xl border border-slate-200 px-3 py-2 text-sm">
                @error('chapter_title') <p class="mt-1 text-xs text-rose-600">{{ $message }}</p> @enderror
            </div>
            <div>
                <label class="block text-xs font-medium text-slate-700 mb-1">Pertemuan Ke- *</label>
                <input type="number" wire:model="meeting_number" min="1" class="w-full rounded-xl border border-slate-200 px-3 py-2 text-sm">
            </div>
            <div>
                <label class="block text-xs font-medium text-slate-700 mb-1">Topik Pertemuan</label>
                <input type="text" wire:model="meeting_title" placeholder="cth. Pengenalan Konsep" class="w-full rounded-xl border border-slate-200 px-3 py-2 text-sm">
            </div>
            <div class="sm:col-span-2">
                <label class="block text-xs font-medium text-slate-700 mb-1">Judul Materi *</label>
                <input type="text" wire:model="title" class="w-full rounded-xl border border-slate-200 px-3 py-2 text-sm">
                @error('title') <p class="mt-1 text-xs text-rose-600">{{ $message }}</p> @enderror
            </div>
            <div>
                <label class="block text-xs font-medium text-slate-700 mb-1">Format Materi *</label>
                <select wire:model.live="content_type" class="w-full rounded-xl border border-slate-200 px-3 py-2 text-sm">
                    <option value="pdf">Dokumen PDF (.pdf, maks 10MB)</option>
                    <option value="word">Dokumen Word (.doc/.docx, maks 10MB)</option>
                    <option value="powerpoint">Slide PowerPoint (.ppt/.pptx, maks 15MB)</option>
                    <option value="image">Gambar (.jpg/.png/.webp, maks 5MB)</option>
                    <option value="video">Video (.mp4/.webm/.mov, maks 25MB)</option>
                    <option value="text">Teks / Ringkasan</option>
                </select>
            </div>
            <div class="flex items-center pt-5">
                <label class="inline-flex items-center gap-2 text-sm text-slate-700 cursor-pointer">
                    <input type="checkbox" wire:model="is_published" class="rounded border-slate-300 text-aksentra-600">
                    <span>Publikasikan ke Siswa</span>
                </label>
            </div>
            <div class="sm:col-span-2">
                <label class="block text-xs font-medium text-slate-700 mb-1">Unggah Berkas Materi (Aman &amp; Tervalidasi)</label>
                <input type="file" wire:model="file" class="w-full rounded-xl border border-slate-200 px-3 py-2 text-xs">
                <div wire:loading wire:target="file" class="mt-1 text-xs text-aksentra-600">Mengunggah berkas...</div>
                @error('file') <p class="mt-1 text-xs text-rose-600">{{ $message }}</p> @enderror
            </div>
            @if ($content_type === 'video')
                <div class="sm:col-span-2">
                    <label class="block text-xs font-medium text-slate-700 mb-1">Atau Tautan Video (YouTube / Vimeo)</label>
                    <input type="url" wire:model="video_url" placeholder="https://www.youtube.com/watch?v=..." class="w-full rounded-xl border border-slate-200 px-3 py-2 text-sm">
                    @error('video_url') <p class="mt-1 text-xs text-rose-600">{{ $message }}</p> @enderror
                </div>
            @endif
            <div class="sm:col-span-2">
                <label class="block text-xs font-medium text-slate-700 mb-1">Deskripsi / Ringkasan Materi</label>
                <textarea wire:model="description" rows="3" class="w-full rounded-xl border border-slate-200 px-3 py-2 text-sm"></textarea>
            </div>
        </form>
        <x-slot:footer>
            <button type="button" wire:click="closeModals" class="rounded-xl border border-slate-200 bg-white px-4 py-2 text-xs font-semibold text-slate-700 cursor-pointer">Batal</button>
            <button type="submit" form="material-form" class="rounded-xl bg-aksentra-900 px-4 py-2 text-xs font-semibold text-white cursor-pointer">Simpan Materi</button>
        </x-slot:footer>
    </x-modal>

    <x-modal :show="$showDeleteModal" title="Hapus Materi Pembelajaran" max-width="md">
        <p class="text-sm text-slate-600">Apakah Anda yakin ingin menghapus materi ini beserta berkas lampirannya?</p>
        <x-slot:footer>
            <button type="button" wire:click="closeModals" class="rounded-xl border border-slate-200 bg-white px-4 py-2 text-xs font-semibold text-slate-700 cursor-pointer">Batal</button>
            <button type="button" wire:click="delete" class="rounded-xl bg-rose-600 px-4 py-2 text-xs font-semibold text-white cursor-pointer">Hapus</button>
        </x-slot:footer>
    </x-modal>
</div>
