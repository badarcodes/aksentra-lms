<div class="space-y-5">
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
        <div>
            <h2 class="text-lg font-semibold text-slate-900">Data Kelas &amp; Rombongan Belajar</h2>
            <p class="text-xs text-slate-500">Kelola rombongan belajar per tahun ajaran, tingkat, kurikulum, ruang, dan kapasitas.</p>
        </div>
        <button type="button" wire:click="openCreate" class="inline-flex items-center justify-center rounded-xl bg-aksentra-900 px-4 py-2.5 text-xs font-semibold text-white hover:bg-aksentra-800 cursor-pointer">
            + Tambah Kelas
        </button>
    </div>

    <x-flash-banner />

    <div class="rounded-2xl border border-slate-200/80 bg-white p-4 shadow-2xs">
        <div class="grid grid-cols-1 sm:grid-cols-4 gap-3">
            <div class="sm:col-span-2">
                <input type="text" wire:model.live.debounce.300ms="search" placeholder="Cari kode, nama kelas, jurusan, atau ruang..." class="w-full rounded-xl border border-slate-200 px-3.5 py-2 text-sm">
            </div>
            <select wire:model.live="academicYearFilter" class="rounded-xl border border-slate-200 px-3 py-2 text-sm text-slate-700">
                <option value="">Semua Tahun Ajaran</option>
                @foreach ($academicYears as $ay)
                    <option value="{{ $ay->id }}">{{ $ay->name }}</option>
                @endforeach
            </select>
            <div class="flex gap-2">
                <select wire:model.live="gradeFilter" class="w-full rounded-xl border border-slate-200 px-3 py-2 text-sm text-slate-700">
                    <option value="">Semua Tingkat</option>
                    @foreach (['I', 'II', 'III', 'IV', 'V', 'VI', 'VII', 'VIII', 'IX', 'X', 'XI', 'XII'] as $grade)
                        <option value="{{ $grade }}">Kelas {{ $grade }}</option>
                    @endforeach
                </select>
                @if ($search || $academicYearFilter || $gradeFilter)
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
                        <th class="px-5 py-3.5">Kode &amp; Nama Kelas</th>
                        <th class="px-5 py-3.5">Tahun Ajaran</th>
                        <th class="px-5 py-3.5">Kurikulum</th>
                        <th class="px-5 py-3.5">Siswa / Kapasitas</th>
                        <th class="px-5 py-3.5">Status</th>
                        <th class="px-5 py-3.5 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse ($classrooms as $classroom)
                        <tr class="hover:bg-slate-50/60 transition">
                            <td class="px-5 py-3.5">
                                <div class="font-semibold text-slate-900">{{ $classroom->name }}</div>
                                <div class="text-xs text-slate-500">{{ $classroom->code }} &middot; Tingkat {{ $classroom->grade_level }} {{ $classroom->room_name ? '· '.$classroom->room_name : '' }}</div>
                            </td>
                            <td class="px-5 py-3.5 text-slate-700">{{ $classroom->academicYear?->name }}</td>
                            <td class="px-5 py-3.5 text-slate-700">{{ $classroom->curriculum?->name ?? '—' }}</td>
                            <td class="px-5 py-3.5 tabular-nums">
                                <span class="font-semibold text-slate-900">{{ $classroom->enrollments_count }}</span>
                                <span class="text-slate-400">/ {{ $classroom->capacity }}</span>
                            </td>
                            <td class="px-5 py-3.5">
                                <x-status-badge :type="$classroom->is_active ? 'success' : 'neutral'" :label="$classroom->is_active ? 'Aktif' : 'Nonaktif'" />
                            </td>
                            <td class="px-5 py-3.5 text-right"><x-crud-actions :id="$classroom->id" /></td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="px-5 py-10 text-center text-sm text-slate-500">Belum ada data kelas.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="border-t border-slate-100 px-5 py-3">{{ $classrooms->links() }}</div>
    </div>

    <x-modal :show="$showFormModal" :title="$editingId ? 'Edit Kelas' : 'Tambah Kelas Baru'" max-width="xl">
        <form wire:submit="save" id="classroom-form" class="grid grid-cols-1 sm:grid-cols-2 gap-4">
            <div>
                <label class="block text-xs font-medium text-slate-700 mb-1">Tahun Ajaran *</label>
                <select wire:model="academic_year_id" class="w-full rounded-xl border border-slate-200 px-3 py-2 text-sm">
                    <option value="">Pilih Tahun Ajaran</option>
                    @foreach ($academicYears as $ay)
                        <option value="{{ $ay->id }}">{{ $ay->name }}</option>
                    @endforeach
                </select>
                @error('academic_year_id') <p class="mt-1 text-xs text-rose-600">{{ $message }}</p> @enderror
            </div>
            <div>
                <label class="block text-xs font-medium text-slate-700 mb-1">Kurikulum</label>
                <select wire:model="curriculum_id" class="w-full rounded-xl border border-slate-200 px-3 py-2 text-sm">
                    <option value="">Pilih Kurikulum</option>
                    @foreach ($curricula as $cur)
                        <option value="{{ $cur->id }}">{{ $cur->name }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="block text-xs font-medium text-slate-700 mb-1">Kode Kelas *</label>
                <input type="text" wire:model="code" placeholder="cth. X-A-26" class="w-full rounded-xl border border-slate-200 px-3 py-2 text-sm">
                @error('code') <p class="mt-1 text-xs text-rose-600">{{ $message }}</p> @enderror
            </div>
            <div>
                <label class="block text-xs font-medium text-slate-700 mb-1">Nama Rombel / Kelas *</label>
                <input type="text" wire:model="name" placeholder="cth. X IPA 1" class="w-full rounded-xl border border-slate-200 px-3 py-2 text-sm">
                @error('name') <p class="mt-1 text-xs text-rose-600">{{ $message }}</p> @enderror
            </div>
            <div>
                <label class="block text-xs font-medium text-slate-700 mb-1">Tingkat *</label>
                <input type="text" wire:model="grade_level" placeholder="X / XI / XII" class="w-full rounded-xl border border-slate-200 px-3 py-2 text-sm">
            </div>
            <div>
                <label class="block text-xs font-medium text-slate-700 mb-1">Jurusan / Peminatan</label>
                <input type="text" wire:model="major" placeholder="IPA / IPS / Umum" class="w-full rounded-xl border border-slate-200 px-3 py-2 text-sm">
            </div>
            <div>
                <label class="block text-xs font-medium text-slate-700 mb-1">Ruang Kelas</label>
                <input type="text" wire:model="room_name" placeholder="Ruang 101" class="w-full rounded-xl border border-slate-200 px-3 py-2 text-sm">
            </div>
            <div>
                <label class="block text-xs font-medium text-slate-700 mb-1">Kapasitas *</label>
                <input type="number" wire:model="capacity" class="w-full rounded-xl border border-slate-200 px-3 py-2 text-sm">
            </div>
            <div class="sm:col-span-2">
                <label class="inline-flex items-center gap-2 text-sm text-slate-700 cursor-pointer">
                    <input type="checkbox" wire:model="is_active" class="rounded border-slate-300 text-aksentra-600">
                    <span>Kelas Aktif</span>
                </label>
            </div>
        </form>
        <x-slot:footer>
            <button type="button" wire:click="closeModals" class="rounded-xl border border-slate-200 bg-white px-4 py-2 text-xs font-semibold text-slate-700 cursor-pointer">Batal</button>
            <button type="submit" form="classroom-form" class="rounded-xl bg-aksentra-900 px-4 py-2 text-xs font-semibold text-white cursor-pointer">Simpan Data</button>
        </x-slot:footer>
    </x-modal>

    <x-modal :show="$showDetailModal && $detailClassroom" title="Detail Kelas &amp; Rombongan Belajar" max-width="2xl">
        @if ($detailClassroom)
            <div class="space-y-4 text-sm">
                <div class="grid grid-cols-2 gap-3 rounded-xl bg-slate-50 p-4 border border-slate-100">
                    <div><span class="text-xs text-slate-500 block">Nama Kelas</span><span class="font-semibold">{{ $detailClassroom->name }} ({{ $detailClassroom->code }})</span></div>
                    <div><span class="text-xs text-slate-500 block">Tahun Ajaran</span><span>{{ $detailClassroom->academicYear?->name }}</span></div>
                    <div><span class="text-xs text-slate-500 block">Tingkat / Jurusan</span><span>{{ $detailClassroom->grade_level }} / {{ $detailClassroom->major ?: 'Umum' }}</span></div>
                    <div><span class="text-xs text-slate-500 block">Kurikulum</span><span>{{ $detailClassroom->curriculum?->name ?? '—' }}</span></div>
                    <div><span class="text-xs text-slate-500 block">Ruang / Kapasitas</span><span>{{ $detailClassroom->room_name ?: '—' }} ({{ $detailClassroom->enrollments_count }} / {{ $detailClassroom->capacity }})</span></div>
                    <div><span class="text-xs text-slate-500 block">Wali Kelas</span><span>{{ $detailClassroom->homeroomAssignments->first()?->teacher?->full_name ?? 'Belum ditetapkan' }}</span></div>
                </div>
                <div>
                    <h4 class="text-xs font-semibold uppercase tracking-wider text-slate-500 mb-2">Siswa Terdaftar ({{ $detailClassroom->enrollments->count() }})</h4>
                    @forelse ($detailClassroom->enrollments as $enrollment)
                        <div class="rounded-lg border border-slate-200/70 px-3 py-2 mb-1.5 text-xs flex justify-between">
                            <span><strong>{{ $enrollment->student?->full_name }}</strong> ({{ $enrollment->student?->nis }})</span>
                            <x-status-badge type="success" :label="ucfirst($enrollment->status)" />
                        </div>
                    @empty
                        <p class="text-xs text-slate-400">Belum ada siswa pada kelas ini.</p>
                    @endforelse
                </div>
            </div>
        @endif
        <x-slot:footer>
            <button type="button" wire:click="closeModals" class="rounded-xl bg-aksentra-900 px-4 py-2 text-xs font-semibold text-white cursor-pointer">Tutup</button>
        </x-slot:footer>
    </x-modal>

    <x-modal :show="$showDeleteModal" title="Hapus Data Kelas" max-width="md">
        <p class="text-sm text-slate-600">Apakah Anda yakin ingin menghapus kelas ini?</p>
        <x-slot:footer>
            <button type="button" wire:click="closeModals" class="rounded-xl border border-slate-200 bg-white px-4 py-2 text-xs font-semibold text-slate-700 cursor-pointer">Batal</button>
            <button type="button" wire:click="delete" class="rounded-xl bg-rose-600 px-4 py-2 text-xs font-semibold text-white cursor-pointer">Hapus</button>
        </x-slot:footer>
    </x-modal>
</div>
