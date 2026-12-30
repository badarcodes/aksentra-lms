<div class="space-y-5">
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
        <div>
            <h2 class="text-lg font-semibold text-slate-900">Data Kurikulum</h2>
            <p class="text-xs text-slate-500">Kelola standar kurikulum dan pemetaan mata pelajaran yang berlaku di AKSENTRA.</p>
        </div>
        <button type="button" wire:click="openCreate" class="rounded-xl bg-aksentra-900 px-4 py-2.5 text-xs font-semibold text-white hover:bg-aksentra-800 cursor-pointer">
            + Tambah Kurikulum
        </button>
    </div>

    <x-flash-banner />

    <div class="rounded-2xl border border-slate-200/80 bg-white p-4 shadow-2xs">
        <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
            <div class="sm:col-span-2">
                <input type="text" wire:model.live.debounce.300ms="search" placeholder="Cari kode atau nama kurikulum..." class="w-full rounded-xl border border-slate-200 px-3.5 py-2 text-sm">
            </div>
            <select wire:model.live="statusFilter" class="rounded-xl border border-slate-200 px-3 py-2 text-sm text-slate-700">
                <option value="">Semua Status</option>
                <option value="1">Aktif</option>
                <option value="0">Nonaktif</option>
            </select>
        </div>
    </div>

    <div class="rounded-2xl border border-slate-200/80 bg-white shadow-2xs overflow-hidden">
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-slate-200 text-sm">
                <thead class="bg-slate-50/80 text-left text-xs font-semibold uppercase tracking-wider text-slate-500">
                    <tr>
                        <th class="px-5 py-3.5">Kode &amp; Nama Kurikulum</th>
                        <th class="px-5 py-3.5">Tahun Berlaku</th>
                        <th class="px-5 py-3.5">Pemetaan</th>
                        <th class="px-5 py-3.5">Status</th>
                        <th class="px-5 py-3.5 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse ($curricula as $cur)
                        <tr class="hover:bg-slate-50/60">
                            <td class="px-5 py-3.5"><div class="font-semibold text-slate-900">{{ $cur->name }}</div><div class="text-xs text-slate-500">{{ $cur->code }}</div></td>
                            <td class="px-5 py-3.5 tabular-nums text-slate-700">{{ $cur->implementation_year }}</td>
                            <td class="px-5 py-3.5 text-xs text-slate-600">{{ $cur->subjects_count }} mata pelajaran &middot; {{ $cur->classrooms_count }} kelas</td>
                            <td class="px-5 py-3.5"><x-status-badge :type="$cur->is_active ? 'success' : 'neutral'" :label="$cur->is_active ? 'Aktif' : 'Nonaktif'" /></td>
                            <td class="px-5 py-3.5 text-right"><x-crud-actions :id="$cur->id" /></td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="px-5 py-10 text-center text-sm text-slate-500">Belum ada data kurikulum.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="border-t border-slate-100 px-5 py-3">{{ $curricula->links() }}</div>
    </div>

    <x-modal :show="$showFormModal" :title="$editingId ? 'Edit Kurikulum' : 'Tambah Kurikulum'" max-width="2xl">
        <form wire:submit="save" id="curriculum-form" class="space-y-4">
            <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                <div>
                    <label class="block text-xs font-medium text-slate-700 mb-1">Kode *</label>
                    <input type="text" wire:model="code" placeholder="KM-2024" class="w-full rounded-xl border border-slate-200 px-3 py-2 text-sm">
                    @error('code') <p class="mt-1 text-xs text-rose-600">{{ $message }}</p> @enderror
                </div>
                <div class="sm:col-span-2">
                    <label class="block text-xs font-medium text-slate-700 mb-1">Nama Kurikulum *</label>
                    <input type="text" wire:model="name" placeholder="Kurikulum Merdeka" class="w-full rounded-xl border border-slate-200 px-3 py-2 text-sm">
                    @error('name') <p class="mt-1 text-xs text-rose-600">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label class="block text-xs font-medium text-slate-700 mb-1">Tahun Berlaku *</label>
                    <input type="number" wire:model="implementation_year" class="w-full rounded-xl border border-slate-200 px-3 py-2 text-sm">
                </div>
                <div class="sm:col-span-2 flex items-center pt-5">
                    <label class="inline-flex items-center gap-2 text-sm text-slate-700 cursor-pointer">
                        <input type="checkbox" wire:model="is_active" class="rounded border-slate-300 text-aksentra-600">
                        <span>Kurikulum Aktif</span>
                    </label>
                </div>
                <div class="sm:col-span-3">
                    <label class="block text-xs font-medium text-slate-700 mb-1">Deskripsi</label>
                    <textarea wire:model="description" rows="2" class="w-full rounded-xl border border-slate-200 px-3 py-2 text-sm"></textarea>
                </div>
            </div>

            <div class="pt-3 border-t border-slate-100">
                <label class="block text-xs font-semibold uppercase tracking-wider text-slate-600 mb-2">Mata Pelajaran dalam Kurikulum</label>
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-2 max-h-48 overflow-y-auto rounded-xl border border-slate-200 p-3 bg-slate-50/50">
                    @foreach ($allSubjects as $sub)
                        <label class="flex items-center gap-2 rounded-lg bg-white px-2.5 py-2 border border-slate-200/70 text-xs cursor-pointer">
                            <input type="checkbox" wire:model="selectedSubjects" value="{{ $sub->id }}" class="rounded border-slate-300 text-aksentra-600">
                            <span class="truncate"><strong>{{ $sub->code }}</strong> · {{ $sub->name }} ({{ $sub->grade_level ?: 'All' }})</span>
                        </label>
                    @endforeach
                </div>
            </div>
        </form>
        <x-slot:footer>
            <button type="button" wire:click="closeModals" class="rounded-xl border border-slate-200 bg-white px-4 py-2 text-xs font-semibold text-slate-700 cursor-pointer">Batal</button>
            <button type="submit" form="curriculum-form" class="rounded-xl bg-aksentra-900 px-4 py-2 text-xs font-semibold text-white cursor-pointer">Simpan Data</button>
        </x-slot:footer>
    </x-modal>

    <x-modal :show="$showDetailModal && $detailCurriculum" title="Detail Kurikulum" max-width="xl">
        @if ($detailCurriculum)
            <div class="space-y-4 text-sm">
                <div class="rounded-xl bg-slate-50 p-4 border border-slate-100">
                    <div class="font-semibold text-slate-900">{{ $detailCurriculum->name }} ({{ $detailCurriculum->code }})</div>
                    <div class="text-xs text-slate-500 mt-1">Berlaku sejak {{ $detailCurriculum->implementation_year }} &middot; {{ $detailCurriculum->description ?: '—' }}</div>
                </div>
                <div>
                    <h4 class="text-xs font-semibold uppercase tracking-wider text-slate-500 mb-2">Daftar Mata Pelajaran ({{ $detailCurriculum->subjects->count() }})</h4>
                    <div class="flex flex-wrap gap-1.5">
                        @forelse ($detailCurriculum->subjects as $sub)
                            <x-status-badge type="primary" :label="$sub->code.' · '.$sub->name" />
                        @empty
                            <span class="text-xs text-slate-400">Belum ada mata pelajaran terhubung.</span>
                        @endforelse
                    </div>
                </div>
            </div>
        @endif
        <x-slot:footer>
            <button type="button" wire:click="closeModals" class="rounded-xl bg-aksentra-900 px-4 py-2 text-xs font-semibold text-white cursor-pointer">Tutup</button>
        </x-slot:footer>
    </x-modal>

    <x-modal :show="$showDeleteModal" title="Hapus Kurikulum" max-width="md">
        <p class="text-sm text-slate-600">Apakah Anda yakin ingin menghapus kurikulum ini?</p>
        <x-slot:footer>
            <button type="button" wire:click="closeModals" class="rounded-xl border border-slate-200 bg-white px-4 py-2 text-xs font-semibold text-slate-700 cursor-pointer">Batal</button>
            <button type="button" wire:click="delete" class="rounded-xl bg-rose-600 px-4 py-2 text-xs font-semibold text-white cursor-pointer">Hapus</button>
        </x-slot:footer>
    </x-modal>
</div>
