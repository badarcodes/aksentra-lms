<div class="space-y-5">
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
        <div>
            <h2 class="text-lg font-semibold text-slate-900">Penempatan Guru pada Mata Pelajaran &amp; Kelas</h2>
            <p class="text-xs text-slate-500">Hubungkan guru pengampu, mata pelajaran, kelas, dan kurikulum sebagai dasar kelas pembelajaran LMS.</p>
        </div>
        <button type="button" wire:click="openCreate" class="rounded-xl bg-aksentra-900 px-4 py-2.5 text-xs font-semibold text-white hover:bg-aksentra-800 cursor-pointer">
            + Tambah Penugasan Guru
        </button>
    </div>

    <x-flash-banner />

    <div class="rounded-2xl border border-slate-200/80 bg-white p-4 shadow-2xs">
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-3">
            <div class="lg:col-span-2">
                <input type="text" wire:model.live.debounce.300ms="search" placeholder="Cari nama guru, mata pelajaran, atau kelas..." class="w-full rounded-xl border border-slate-200 px-3.5 py-2 text-sm">
            </div>
            <select wire:model.live="academicYearFilter" class="rounded-xl border border-slate-200 px-3 py-2 text-sm text-slate-700">
                <option value="">Semua Tahun Ajaran</option>
                @foreach ($academicYears as $ay) <option value="{{ $ay->id }}">{{ $ay->name }}</option> @endforeach
            </select>
            <select wire:model.live="semesterFilter" class="rounded-xl border border-slate-200 px-3 py-2 text-sm text-slate-700">
                <option value="">Semua Semester</option>
                @foreach ($semesters as $sem) <option value="{{ $sem->id }}">{{ $sem->name }}</option> @endforeach
            </select>
            <div class="flex gap-2">
                <select wire:model.live="classroomFilter" class="w-full rounded-xl border border-slate-200 px-3 py-2 text-sm text-slate-700">
                    <option value="">Semua Kelas</option>
                    @foreach ($classrooms as $cls) <option value="{{ $cls->id }}">{{ $cls->name }}</option> @endforeach
                </select>
                @if ($search || $academicYearFilter || $semesterFilter || $classroomFilter)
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
                        <th class="px-5 py-3.5">Guru Pengampu</th>
                        <th class="px-5 py-3.5">Mata Pelajaran</th>
                        <th class="px-5 py-3.5">Kelas &amp; Beban</th>
                        <th class="px-5 py-3.5">Periode</th>
                        <th class="px-5 py-3.5">Status</th>
                        <th class="px-5 py-3.5 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse ($assignments as $item)
                        <tr class="hover:bg-slate-50/60">
                            <td class="px-5 py-3.5"><div class="font-semibold text-slate-900">{{ $item->teacher?->full_name }}</div><div class="text-xs text-slate-500">{{ $item->teacher?->employee_number }}</div></td>
                            <td class="px-5 py-3.5"><div class="font-medium text-slate-900">{{ $item->subject?->name }}</div><div class="text-xs text-slate-500">{{ $item->subject?->code }}</div></td>
                            <td class="px-5 py-3.5 text-xs"><div class="font-semibold text-slate-800">{{ $item->classroom?->name }}</div><div class="text-slate-500">{{ $item->hours_per_week }} JP/minggu</div></td>
                            <td class="px-5 py-3.5 text-xs text-slate-600"><div>{{ $item->academicYear?->name }}</div><div>{{ $item->semester?->name }}</div></td>
                            <td class="px-5 py-3.5"><x-status-badge :type="$item->is_active ? 'success' : 'neutral'" :label="$item->is_active ? 'Aktif' : 'Nonaktif'" /></td>
                            <td class="px-5 py-3.5 text-right"><x-crud-actions :id="$item->id" /></td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="px-5 py-10 text-center text-sm text-slate-500">Belum ada data penempatan guru.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="border-t border-slate-100 px-5 py-3">{{ $assignments->links() }}</div>
    </div>

    <x-modal :show="$showFormModal" :title="$editingId ? 'Edit Penugasan Guru' : 'Tambah Penugasan Guru'" max-width="xl">
        <form wire:submit="save" id="teaching-form" class="grid grid-cols-1 sm:grid-cols-2 gap-4">
            <div class="sm:col-span-2">
                <label class="block text-xs font-medium text-slate-700 mb-1">Guru Pengampu *</label>
                <select wire:model="staff_id" class="w-full rounded-xl border border-slate-200 px-3 py-2 text-sm">
                    <option value="">Pilih Guru</option>
                    @foreach ($teachers as $t) <option value="{{ $t->id }}">{{ $t->full_name }} ({{ $t->specialization ?: $t->position }})</option> @endforeach
                </select>
                @error('staff_id') <p class="mt-1 text-xs text-rose-600">{{ $message }}</p> @enderror
            </div>
            <div>
                <label class="block text-xs font-medium text-slate-700 mb-1">Mata Pelajaran *</label>
                <select wire:model="subject_id" class="w-full rounded-xl border border-slate-200 px-3 py-2 text-sm">
                    <option value="">Pilih Mapel</option>
                    @foreach ($subjects as $sub) <option value="{{ $sub->id }}">{{ $sub->code }} — {{ $sub->name }}</option> @endforeach
                </select>
                @error('subject_id') <p class="mt-1 text-xs text-rose-600">{{ $message }}</p> @enderror
            </div>
            <div>
                <label class="block text-xs font-medium text-slate-700 mb-1">Kelas *</label>
                <select wire:model="classroom_id" class="w-full rounded-xl border border-slate-200 px-3 py-2 text-sm">
                    <option value="">Pilih Kelas</option>
                    @foreach ($classrooms as $cls) <option value="{{ $cls->id }}">{{ $cls->name }} ({{ $cls->academicYear?->name }})</option> @endforeach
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
                <label class="block text-xs font-medium text-slate-700 mb-1">Kurikulum</label>
                <select wire:model="curriculum_id" class="w-full rounded-xl border border-slate-200 px-3 py-2 text-sm">
                    <option value="">Pilih Kurikulum</option>
                    @foreach ($curricula as $cur) <option value="{{ $cur->id }}">{{ $cur->name }}</option> @endforeach
                </select>
            </div>
            <div>
                <label class="block text-xs font-medium text-slate-700 mb-1">Jam Pelajaran / Minggu *</label>
                <input type="number" wire:model="hours_per_week" class="w-full rounded-xl border border-slate-200 px-3 py-2 text-sm">
            </div>
            <div class="sm:col-span-2">
                <label class="block text-xs font-medium text-slate-700 mb-1">Catatan</label>
                <textarea wire:model="notes" rows="2" class="w-full rounded-xl border border-slate-200 px-3 py-2 text-sm"></textarea>
            </div>
            <div class="sm:col-span-2">
                <label class="inline-flex items-center gap-2 text-sm text-slate-700 cursor-pointer">
                    <input type="checkbox" wire:model="is_active" class="rounded border-slate-300 text-aksentra-600">
                    <span>Penugasan Aktif</span>
                </label>
            </div>
        </form>
        <x-slot:footer>
            <button type="button" wire:click="closeModals" class="rounded-xl border border-slate-200 bg-white px-4 py-2 text-xs font-semibold text-slate-700 cursor-pointer">Batal</button>
            <button type="submit" form="teaching-form" class="rounded-xl bg-aksentra-900 px-4 py-2 text-xs font-semibold text-white cursor-pointer">Simpan</button>
        </x-slot:footer>
    </x-modal>

    <x-modal :show="$showDetailModal && $detailAssignment" title="Detail Penempatan Guru" max-width="lg">
        @if ($detailAssignment)
            <div class="rounded-xl bg-slate-50 p-4 border border-slate-100 space-y-2 text-sm">
                <div><span class="text-xs text-slate-500 block">Guru Pengampu</span><strong>{{ $detailAssignment->teacher?->full_name }}</strong></div>
                <div><span class="text-xs text-slate-500 block">Mata Pelajaran</span>{{ $detailAssignment->subject?->name }} ({{ $detailAssignment->subject?->code }})</div>
                <div><span class="text-xs text-slate-500 block">Kelas &amp; Beban</span>{{ $detailAssignment->classroom?->name }} &middot; {{ $detailAssignment->hours_per_week }} JP/minggu</div>
                <div><span class="text-xs text-slate-500 block">Kurikulum &amp; Periode</span>{{ $detailAssignment->curriculum?->name ?? '—' }} &middot; {{ $detailAssignment->academicYear?->name }} ({{ $detailAssignment->semester?->name }})</div>
                <div><span class="text-xs text-slate-500 block">Catatan</span>{{ $detailAssignment->notes ?: '—' }}</div>
            </div>
        @endif
        <x-slot:footer>
            <button type="button" wire:click="closeModals" class="rounded-xl bg-aksentra-900 px-4 py-2 text-xs font-semibold text-white cursor-pointer">Tutup</button>
        </x-slot:footer>
    </x-modal>

    <x-modal :show="$showDeleteModal" title="Hapus Penempatan Guru" max-width="md">
        <p class="text-sm text-slate-600">Apakah Anda yakin ingin menghapus penempatan guru ini?</p>
        <x-slot:footer>
            <button type="button" wire:click="closeModals" class="rounded-xl border border-slate-200 bg-white px-4 py-2 text-xs font-semibold text-slate-700 cursor-pointer">Batal</button>
            <button type="button" wire:click="delete" class="rounded-xl bg-rose-600 px-4 py-2 text-xs font-semibold text-white cursor-pointer">Hapus</button>
        </x-slot:footer>
    </x-modal>
</div>
