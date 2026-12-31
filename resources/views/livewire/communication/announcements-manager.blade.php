<div class="space-y-5">
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
        <div>
            <h2 class="text-lg font-semibold text-slate-900">Pengumuman Sekolah</h2>
            <p class="text-xs text-slate-500">Informasi resmi akademik, ujian, kegiatan, dan pemberitahuan penting AKSENTRA.</p>
        </div>
        @if ($canManage)
            <button type="button" wire:click="openCreate" class="rounded-xl bg-aksentra-900 px-4 py-2.5 text-xs font-semibold text-white hover:bg-aksentra-800 cursor-pointer">
                + Buat Pengumuman
            </button>
        @endif
    </div>

    <x-flash-banner />

    <div class="rounded-2xl border border-slate-200/80 bg-white p-4 shadow-2xs">
        <div class="grid grid-cols-1 sm:grid-cols-4 gap-3">
            <div class="sm:col-span-2">
                <input type="text" wire:model.live.debounce.300ms="search" placeholder="Cari judul atau isi pengumuman..." class="w-full rounded-xl border border-slate-200 px-3.5 py-2 text-sm">
            </div>
            <select wire:model.live="categoryFilter" class="rounded-xl border border-slate-200 px-3 py-2 text-sm text-slate-700">
                <option value="">Semua Kategori</option>
                <option value="umum">Umum</option>
                <option value="akademik">Akademik</option>
                <option value="ujian">Ujian</option>
                <option value="kegiatan">Kegiatan</option>
                <option value="penting">Penting</option>
            </select>
            @if ($canManage)
                <select wire:model.live="audienceFilter" class="rounded-xl border border-slate-200 px-3 py-2 text-sm text-slate-700">
                    <option value="">Semua Target</option>
                    <option value="semua">Semua Pengguna</option>
                    <option value="guru">Guru</option>
                    <option value="siswa">Siswa</option>
                    <option value="orang_tua">Orang Tua</option>
                </select>
            @endif
        </div>
    </div>

    <div class="space-y-3.5">
        @forelse ($announcements as $ann)
            <div class="rounded-2xl border border-slate-200/80 bg-white p-5 shadow-2xs space-y-2.5">
                <div class="flex items-start justify-between gap-3">
                    <div class="flex flex-wrap items-center gap-2">
                        @if ($ann->is_pinned)
                            <x-status-badge type="danger" label="Disematkan" />
                        @endif
                        <x-status-badge type="primary" :label="ucfirst($ann->category)" />
                        <x-status-badge type="neutral" :label="'Target: '.str_replace('_', ' ', ucfirst($ann->target_audience))" />
                        <span class="text-xs text-slate-400">{{ $ann->published_at?->diffForHumans() }}</span>
                    </div>
                    @if ($canManage)
                        <div class="flex gap-2 text-xs shrink-0">
                            <button type="button" wire:click="openEdit({{ $ann->id }})" class="text-aksentra-600 hover:underline cursor-pointer">Edit</button>
                            <button type="button" x-on:click="window.aksentraConfirmDelete(async () => { await $wire.confirmDelete({{ $ann->id }}); await $wire.delete(); }, 'Hapus Pengumuman?')" class="text-rose-600 hover:underline cursor-pointer">Hapus</button>
                        </div>
                    @endif
                </div>
                <h3 class="text-base font-semibold text-slate-900">{{ $ann->title }}</h3>
                <p class="text-sm text-slate-600 leading-relaxed whitespace-pre-line">{{ $ann->content }}</p>
                <div class="text-xs text-slate-400 pt-1">Oleh: {{ $ann->author?->name }}</div>
            </div>
        @empty
            <div class="rounded-2xl border border-dashed border-slate-300 bg-white p-10 text-center text-sm text-slate-500">
                Belum ada pengumuman sekolah.
            </div>
        @endforelse
    </div>

    <div>{{ $announcements->links() }}</div>

    <x-modal :show="$showFormModal" :title="$editingId ? 'Edit Pengumuman' : 'Buat Pengumuman Sekolah'" max-width="xl">
        <form wire:submit="save" id="announcement-form" class="grid grid-cols-1 sm:grid-cols-2 gap-4">
            <div class="sm:col-span-2">
                <label class="block text-xs font-medium text-slate-700 mb-1">Judul Pengumuman *</label>
                <input type="text" wire:model="title" class="w-full rounded-xl border border-slate-200 px-3 py-2 text-sm">
                @error('title') <p class="mt-1 text-xs text-rose-600">{{ $message }}</p> @enderror
            </div>
            <div>
                <label class="block text-xs font-medium text-slate-700 mb-1">Kategori *</label>
                <select wire:model="category" class="w-full rounded-xl border border-slate-200 px-3 py-2 text-sm">
                    <option value="umum">Umum</option>
                    <option value="akademik">Akademik</option>
                    <option value="ujian">Ujian</option>
                    <option value="kegiatan">Kegiatan</option>
                    <option value="penting">Penting</option>
                </select>
            </div>
            <div>
                <label class="block text-xs font-medium text-slate-700 mb-1">Target Penerima *</label>
                <select wire:model="target_audience" class="w-full rounded-xl border border-slate-200 px-3 py-2 text-sm">
                    <option value="semua">Semua Pengguna</option>
                    <option value="guru">Khusus Guru</option>
                    <option value="siswa">Khusus Siswa</option>
                    <option value="orang_tua">Khusus Orang Tua</option>
                </select>
            </div>
            <div class="sm:col-span-2">
                <label class="block text-xs font-medium text-slate-700 mb-1">Isi Pengumuman *</label>
                <textarea wire:model="content" rows="4" class="w-full rounded-xl border border-slate-200 px-3 py-2 text-sm"></textarea>
                @error('content') <p class="mt-1 text-xs text-rose-600">{{ $message }}</p> @enderror
            </div>
            <div class="sm:col-span-2">
                <label class="inline-flex items-center gap-2 text-xs text-slate-700 cursor-pointer">
                    <input type="checkbox" wire:model="is_pinned" class="rounded border-slate-300 text-aksentra-600">
                    <span>Sematkan di bagian paling atas</span>
                </label>
            </div>
        </form>
        <x-slot:footer>
            <button type="button" wire:click="closeModals" class="rounded-xl border border-slate-200 bg-white px-4 py-2 text-xs font-semibold text-slate-700 cursor-pointer">Batal</button>
            <button type="submit" form="announcement-form" class="rounded-xl bg-aksentra-900 px-4 py-2 text-xs font-semibold text-white cursor-pointer">Publikasikan</button>
        </x-slot:footer>
    </x-modal>

    <x-modal :show="$showDeleteModal" title="Hapus Pengumuman" max-width="md">
        <p class="text-sm text-slate-600">Apakah Anda yakin ingin menghapus pengumuman ini?</p>
        <x-slot:footer>
            <button type="button" wire:click="closeModals" class="rounded-xl border border-slate-200 bg-white px-4 py-2 text-xs font-semibold text-slate-700 cursor-pointer">Batal</button>
            <button type="button" wire:click="delete" class="rounded-xl bg-rose-600 px-4 py-2 text-xs font-semibold text-white cursor-pointer">Hapus</button>
        </x-slot:footer>
    </x-modal>
</div>
