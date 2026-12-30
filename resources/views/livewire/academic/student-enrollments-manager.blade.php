<div class="space-y-5">
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
        <div>
            <h2 class="text-lg font-semibold text-slate-900">Pembagian Siswa ke Kelas</h2>
            <p class="text-xs text-slate-500">Atur penempatan siswa ke rombongan belajar per tahun ajaran dan semester dengan proteksi duplikasi &amp; kapasitas.</p>
        </div>
        <button type="button" wire:click="openCreate" class="rounded-xl bg-aksentra-900 px-4 py-2.5 text-xs font-semibold text-white hover:bg-aksentra-800 cursor-pointer">
            + Tempatkan Siswa
        </button>
    </div>

    <x-flash-banner />

    <div class="rounded-2xl border border-slate-200/80 bg-white p-4 shadow-2xs">
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-3">
            <input type="text" wire:model.live.debounce.300ms="search" placeholder="Cari NIS, siswa, atau kelas..." class="rounded-xl border border-slate-200 px-3.5 py-2 text-sm">
            <select wire:model.live="academicYearFilter" class="rounded-xl border border-slate-200 px-3 py-2 text-sm text-slate-700">
                <option value="">Semua Tahun Ajaran</option>
                @foreach ($academicYears as $ay) <option value="{{ $ay->id }}">{{ $ay->name }}</option> @endforeach
            </select>
            <select wire:model.live="semesterFilter" class="rounded-xl border border-slate-200 px-3 py-2 text-sm text-slate-700">
                <option value="">Semua Semester</option>
                @foreach ($semesters as $sem) <option value="{{ $sem->id }}">{{ $sem->name }}</option> @endforeach
            </select>
            <select wire:model.live="classroomFilter" class="rounded-xl border border-slate-200 px-3 py-2 text-sm text-slate-700">
                <option value="">Semua Kelas</option>
                @foreach ($classrooms as $cls) <option value="{{ $cls->id }}">{{ $cls->name }}</option> @endforeach
            </select>
            <div class="flex gap-2">
                <select wire:model.live="statusFilter" class="w-full rounded-xl border border-slate-200 px-3 py-2 text-sm text-slate-700">
                    <option value="">Semua Status</option>
                    <option value="aktif">Aktif</option>
                    <option value="pindah">Pindah</option>
                    <option value="lulus">Lulus</option>
                    <option value="keluar">Keluar</option>
                </select>
                @if ($search || $academicYearFilter || $semesterFilter || $classroomFilter || $statusFilter)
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
                        <th class="px-5 py-3.5">Siswa</th>
                        <th class="px-5 py-3.5">Kelas / Rombel</th>
                        <th class="px-5 py-3.5">Periode</th>
                        <th class="px-5 py-3.5">Status</th>
                        <th class="px-5 py-3.5 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse ($enrollments as $enr)
                        <tr class="hover:bg-slate-50/60">
                            <td class="px-5 py-3.5"><div class="font-semibold text-slate-900">{{ $enr->student?->full_name }}</div><div class="text-xs text-slate-500">NIS: {{ $enr->student?->nis }}</div></td>
                            <td class="px-5 py-3.5"><span class="font-medium text-slate-800">{{ $enr->classroom?->name }}</span> <span class="text-xs text-slate-400">({{ $enr->classroom?->grade_level }})</span></td>
                            <td class="px-5 py-3.5 text-xs text-slate-600"><div>{{ $enr->academicYear?->name }}</div><div>{{ $enr->semester?->name }}</div></td>
                            <td class="px-5 py-3.5"><x-status-badge :type="$enr->status === 'aktif' ? 'success' : 'warning'" :label="ucfirst($enr->status)" /></td>
                            <td class="px-5 py-3.5 text-right"><x-crud-actions :id="$enr->id" /></td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="px-5 py-10 text-center text-sm text-slate-500">Belum ada data pembagian kelas siswa.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="border-t border-slate-100 px-5 py-3">{{ $enrollments->links() }}</div>
    </div>

    <x-modal :show="$showFormModal" :title="$editingId ? 'Edit Penempatan Siswa' : 'Tempatkan Siswa ke Kelas'" max-width="xl">
        <form wire:submit="save" id="enrollment-form" class="grid grid-cols-1 sm:grid-cols-2 gap-4">
            <div class="sm:col-span-2">
                <label class="block text-xs font-medium text-slate-700 mb-1">Siswa *</label>
                <select wire:model="student_id" class="w-full rounded-xl border border-slate-200 px-3 py-2 text-sm">
                    <option value="">Pilih Siswa</option>
                    @foreach ($students as $s) <option value="{{ $s->id }}">{{ $s->nis }} — {{ $s->full_name }}</option> @endforeach
                </select>
                @error('student_id') <p class="mt-1 text-xs text-rose-600">{{ $message }}</p> @enderror
            </div>
            <div>
                <label class="block text-xs font-medium text-slate-700 mb-1">Tahun Ajaran *</label>
                <select wire:model="academic_year_id" class="w-full rounded-xl border border-slate-200 px-3 py-2 text-sm">
                    <option value="">Pilih Tahun Ajaran</option>
                    @foreach ($academicYears as $ay) <option value="{{ $ay->id }}">{{ $ay->name }}</option> @endforeach
                </select>
            </div>
            <div>
                <label class="block text-xs font-medium text-slate-700 mb-1">Semester *</label>
                <select wire:model="semester_id" class="w-full rounded-xl border border-slate-200 px-3 py-2 text-sm">
                    <option value="">Pilih Semester</option>
                    @foreach ($semesters as $sem) <option value="{{ $sem->id }}">{{ $sem->name }}</option> @endforeach
                </select>
            </div>
            <div>
                <label class="block text-xs font-medium text-slate-700 mb-1">Kelas / Rombel *</label>
                <select wire:model="classroom_id" class="w-full rounded-xl border border-slate-200 px-3 py-2 text-sm">
                    <option value="">Pilih Kelas</option>
                    @foreach ($classrooms as $cls) <option value="{{ $cls->id }}">{{ $cls->name }} ({{ $cls->academicYear?->name }})</option> @endforeach
                </select>
                @error('classroom_id') <p class="mt-1 text-xs text-rose-600">{{ $message }}</p> @enderror
            </div>
            <div>
                <label class="block text-xs font-medium text-slate-700 mb-1">Status *</label>
                <select wire:model="status" class="w-full rounded-xl border border-slate-200 px-3 py-2 text-sm">
                    <option value="aktif">Aktif</option>
                    <option value="pindah">Pindah</option>
                    <option value="lulus">Lulus</option>
                    <option value="keluar">Keluar</option>
                </select>
            </div>
            <div>
                <label class="block text-xs font-medium text-slate-700 mb-1">Tanggal Masuk Kelas</label>
                <input type="date" wire:model="enrolled_at" class="w-full rounded-xl border border-slate-200 px-3 py-2 text-sm">
            </div>
            <div class="sm:col-span-2">
                <label class="block text-xs font-medium text-slate-700 mb-1">Catatan</label>
                <textarea wire:model="notes" rows="2" class="w-full rounded-xl border border-slate-200 px-3 py-2 text-sm"></textarea>
            </div>
        </form>
        <x-slot:footer>
            <button type="button" wire:click="closeModals" class="rounded-xl border border-slate-200 bg-white px-4 py-2 text-xs font-semibold text-slate-700 cursor-pointer">Batal</button>
            <button type="submit" form="enrollment-form" class="rounded-xl bg-aksentra-900 px-4 py-2 text-xs font-semibold text-white cursor-pointer">Simpan</button>
        </x-slot:footer>
    </x-modal>

    <x-modal :show="$showDetailModal && $detailEnrollment" title="Detail Pembagian Kelas" max-width="lg">
        @if ($detailEnrollment)
            <div class="rounded-xl bg-slate-50 p-4 border border-slate-100 space-y-2 text-sm">
                <div><span class="text-xs text-slate-500 block">Siswa</span><strong>{{ $detailEnrollment->student?->full_name }}</strong> ({{ $detailEnrollment->student?->nis }})</div>
                <div><span class="text-xs text-slate-500 block">Kelas</span>{{ $detailEnrollment->classroom?->name }} &middot; Tingkat {{ $detailEnrollment->classroom?->grade_level }}</div>
                <div><span class="text-xs text-slate-500 block">Periode</span>{{ $detailEnrollment->academicYear?->name }} &middot; {{ $detailEnrollment->semester?->name }}</div>
                <div><span class="text-xs text-slate-500 block">Tanggal Masuk &amp; Status</span>{{ $detailEnrollment->enrolled_at?->format('d M Y') ?? '—' }} &middot; {{ ucfirst($detailEnrollment->status) }}</div>
                <div><span class="text-xs text-slate-500 block">Catatan</span>{{ $detailEnrollment->notes ?: '—' }}</div>
            </div>
        @endif
        <x-slot:footer>
            <button type="button" wire:click="closeModals" class="rounded-xl bg-aksentra-900 px-4 py-2 text-xs font-semibold text-white cursor-pointer">Tutup</button>
        </x-slot:footer>
    </x-modal>

    <x-modal :show="$showDeleteModal" title="Hapus Penempatan Siswa" max-width="md">
        <p class="text-sm text-slate-600">Apakah Anda yakin ingin menghapus penempatan siswa ini dari kelas?</p>
        <x-slot:footer>
            <button type="button" wire:click="closeModals" class="rounded-xl border border-slate-200 bg-white px-4 py-2 text-xs font-semibold text-slate-700 cursor-pointer">Batal</button>
            <button type="button" wire:click="delete" class="rounded-xl bg-rose-600 px-4 py-2 text-xs font-semibold text-white cursor-pointer">Hapus</button>
        </x-slot:footer>
    </x-modal>
</div>
