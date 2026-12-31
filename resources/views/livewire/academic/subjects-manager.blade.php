<div class="space-y-5">
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
        <div>
            <h2 class="text-lg font-semibold text-slate-900">Data Mata Pelajaran</h2>
            <p class="text-xs text-slate-500">Kelola daftar mata pelajaran, kelompok, tingkat, KKM, dan beban jam per minggu.</p>
        </div>
        <button type="button" wire:click="openCreate" class="inline-flex items-center justify-center rounded-xl bg-aksentra-900 px-4 py-2.5 text-xs font-semibold text-white hover:bg-aksentra-800 cursor-pointer">
            + Tambah Mata Pelajaran
        </button>
    </div>

    <x-flash-banner />

    <div class="rounded-2xl border border-slate-200/80 bg-white p-4 shadow-2xs">
        <div class="grid grid-cols-1 sm:grid-cols-4 gap-3">
            <div class="sm:col-span-2">
                <input type="text" wire:model.live.debounce.300ms="search" placeholder="Cari kode atau nama mata pelajaran..." class="w-full rounded-xl border border-slate-200 px-3.5 py-2 text-sm">
            </div>
            <select wire:model.live="categoryFilter" class="rounded-xl border border-slate-200 px-3 py-2 text-sm text-slate-700">
                <option value="">Semua Kelompok</option>
                <option value="Wajib">Wajib</option>
                <option value="Peminatan">Peminatan</option>
                <option value="Muatan Lokal">Muatan Lokal</option>
                <option value="Ekstrakurikuler">Ekstrakurikuler</option>
            </select>
            <div class="flex gap-2">
                <select wire:model.live="gradeFilter" class="w-full rounded-xl border border-slate-200 px-3 py-2 text-sm text-slate-700">
                    <option value="">Semua Tingkat</option>
                    @foreach (['I', 'II', 'III', 'IV', 'V', 'VI', 'VII', 'VIII', 'IX', 'X', 'XI', 'XII'] as $grade)
                        <option value="{{ $grade }}">Kelas {{ $grade }}</option>
                    @endforeach
                </select>
                @if ($search || $categoryFilter || $gradeFilter)
                    <button type="button" wire:click="resetFilters" class="rounded-xl border border-slate-200 px-3 py-2 text-xs font-medium text-slate-600 cursor-pointer">Reset</button>
                @endif
            </div>
        </div>
    </div>

    <div class="rounded-2xl border border-slate-200/80 bg-white shadow-2xs overflow-hidden">
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-slate-200 text-sm">
                <thead class="bg-slate-50/80 text-left text-xs font-semibold uppercase tracking-wider text-slate-500">
                    <tr>
                        <th class="px-5 py-3.5">Kode &amp; Nama Mapel</th>
                        <th class="px-5 py-3.5">Kelompok / Tingkat</th>
                        <th class="px-5 py-3.5">KKM &amp; JP</th>
                        <th class="px-5 py-3.5">Relasi</th>
                        <th class="px-5 py-3.5">Status</th>
                        <th class="px-5 py-3.5 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse ($subjects as $subject)
                        <tr class="hover:bg-slate-50/60 transition">
                            <td class="px-5 py-3.5">
                                <div class="font-semibold text-slate-900">{{ $subject->name }}</div>
                                <div class="text-xs text-slate-500">{{ $subject->code }}</div>
                            </td>
                            <td class="px-5 py-3.5">
                                <x-status-badge type="primary" :label="$subject->category" />
                                <span class="ml-1.5 text-xs text-slate-500">Tingkat {{ $subject->grade_level ?: 'Semua' }}</span>
                            </td>
                            <td class="px-5 py-3.5 tabular-nums text-xs text-slate-700">
                                KKM <strong>{{ $subject->minimum_passing_score }}</strong> &middot; {{ $subject->hours_per_week }} JP/mgg
                            </td>
                            <td class="px-5 py-3.5 text-xs text-slate-500">
                                {{ $subject->curricula_count }} kurikulum &middot; {{ $subject->teaching_assignments_count }} kelas
                            </td>
                            <td class="px-5 py-3.5">
                                <x-status-badge :type="$subject->is_active ? 'success' : 'neutral'" :label="$subject->is_active ? 'Aktif' : 'Nonaktif'" />
                            </td>
                            <td class="px-5 py-3.5 text-right"><x-crud-actions :id="$subject->id" /></td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="px-5 py-10 text-center text-sm text-slate-500">Belum ada data mata pelajaran.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="border-t border-slate-100 px-5 py-3">{{ $subjects->links() }}</div>
    </div>

    <x-modal :show="$showFormModal" :title="$editingId ? 'Edit Mata Pelajaran' : 'Tambah Mata Pelajaran'" max-width="xl">
        <form wire:submit="save" id="subject-form" class="grid grid-cols-1 sm:grid-cols-2 gap-4">
            <div>
                <label class="block text-xs font-medium text-slate-700 mb-1">Kode Mapel *</label>
                <input type="text" wire:model="code" placeholder="cth. MTK-10" class="w-full rounded-xl border border-slate-200 px-3 py-2 text-sm">
                @error('code') <p class="mt-1 text-xs text-rose-600">{{ $message }}</p> @enderror
            </div>
            <div>
                <label class="block text-xs font-medium text-slate-700 mb-1">Kelompok *</label>
                <select wire:model="category" class="w-full rounded-xl border border-slate-200 px-3 py-2 text-sm">
                    <option value="Wajib">Wajib</option>
                    <option value="Peminatan">Peminatan</option>
                    <option value="Muatan Lokal">Muatan Lokal</option>
                    <option value="Ekstrakurikuler">Ekstrakurikuler</option>
                </select>
            </div>
            <div class="sm:col-span-2">
                <label class="block text-xs font-medium text-slate-700 mb-1">Nama Mata Pelajaran *</label>
                <input type="text" wire:model="name" class="w-full rounded-xl border border-slate-200 px-3 py-2 text-sm">
                @error('name') <p class="mt-1 text-xs text-rose-600">{{ $message }}</p> @enderror
            </div>
            <div>
                <label class="block text-xs font-medium text-slate-700 mb-1">Tingkat</label>
                <input type="text" wire:model="grade_level" placeholder="X / XI / XII" class="w-full rounded-xl border border-slate-200 px-3 py-2 text-sm">
            </div>
            <div class="grid grid-cols-2 gap-2">
                <div>
                    <label class="block text-xs font-medium text-slate-700 mb-1">KKM *</label>
                    <input type="number" wire:model="minimum_passing_score" class="w-full rounded-xl border border-slate-200 px-3 py-2 text-sm">
                </div>
                <div>
                    <label class="block text-xs font-medium text-slate-700 mb-1">JP/Minggu *</label>
                    <input type="number" wire:model="hours_per_week" class="w-full rounded-xl border border-slate-200 px-3 py-2 text-sm">
                </div>
            </div>
            <div class="sm:col-span-2">
                <label class="block text-xs font-medium text-slate-700 mb-1">Deskripsi</label>
                <textarea wire:model="description" rows="2" class="w-full rounded-xl border border-slate-200 px-3 py-2 text-sm"></textarea>
            </div>
            <div class="sm:col-span-2">
                <label class="inline-flex items-center gap-2 text-sm text-slate-700 cursor-pointer">
                    <input type="checkbox" wire:model="is_active" class="rounded border-slate-300 text-aksentra-600">
                    <span>Mata Pelajaran Aktif</span>
                </label>
            </div>
        </form>
        <x-slot:footer>
            <button type="button" wire:click="closeModals" class="rounded-xl border border-slate-200 bg-white px-4 py-2 text-xs font-semibold text-slate-700 cursor-pointer">Batal</button>
            <button type="submit" form="subject-form" class="rounded-xl bg-aksentra-900 px-4 py-2 text-xs font-semibold text-white cursor-pointer">Simpan Data</button>
        </x-slot:footer>
    </x-modal>

    <x-modal :show="$showDetailModal && $detailSubject" title="Detail Mata Pelajaran" max-width="xl">
        @if ($detailSubject)
            <div class="space-y-4 text-sm">
                <div class="grid grid-cols-2 gap-3 rounded-xl bg-slate-50 p-4 border border-slate-100">
                    <div><span class="text-xs text-slate-500 block">Nama Mapel</span><span class="font-semibold">{{ $detailSubject->name }} ({{ $detailSubject->code }})</span></div>
                    <div><span class="text-xs text-slate-500 block">Kelompok / Tingkat</span><span>{{ $detailSubject->category }} &middot; Tingkat {{ $detailSubject->grade_level ?: 'Semua' }}</span></div>
                    <div><span class="text-xs text-slate-500 block">KKM / Jam Pelajaran</span><span>KKM {{ $detailSubject->minimum_passing_score }} &middot; {{ $detailSubject->hours_per_week }} JP/minggu</span></div>
                    <div><span class="text-xs text-slate-500 block">Deskripsi</span><span>{{ $detailSubject->description ?: '—' }}</span></div>
                </div>
                <div>
                    <h4 class="text-xs font-semibold uppercase tracking-wider text-slate-500 mb-2">Kurikulum Terkait</h4>
                    <div class="flex flex-wrap gap-1.5">
                        @forelse ($detailSubject->curricula as $cur)
                            <x-status-badge type="primary" :label="$cur->name" />
                        @empty
                            <span class="text-xs text-slate-400">Belum dikaitkan ke kurikulum.</span>
                        @endforelse
                    </div>
                </div>
            </div>
        @endif
        <x-slot:footer>
            <button type="button" wire:click="closeModals" class="rounded-xl bg-aksentra-900 px-4 py-2 text-xs font-semibold text-white cursor-pointer">Tutup</button>
        </x-slot:footer>
    </x-modal>

    <x-modal :show="$showDeleteModal" title="Hapus Mata Pelajaran" max-width="md">
        <p class="text-sm text-slate-600">Apakah Anda yakin ingin menghapus mata pelajaran ini?</p>
        <x-slot:footer>
            <button type="button" wire:click="closeModals" class="rounded-xl border border-slate-200 bg-white px-4 py-2 text-xs font-semibold text-slate-700 cursor-pointer">Batal</button>
            <button type="button" wire:click="delete" class="rounded-xl bg-rose-600 px-4 py-2 text-xs font-semibold text-white cursor-pointer">Hapus</button>
        </x-slot:footer>
    </x-modal>
</div>
