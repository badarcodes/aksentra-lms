<div class="space-y-5">
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
        <div>
            <h2 class="text-lg font-semibold text-slate-900">Tahun Ajaran &amp; Semester</h2>
            <p class="text-xs text-slate-500">Kelola periode tahun ajaran dan semester aktif sebagai acuan seluruh aktivitas akademik &amp; LMS.</p>
        </div>
        <div class="flex gap-2">
            @if ($activeTab === 'years')
                <button type="button" wire:click="openCreateYear" class="rounded-xl bg-aksentra-900 px-4 py-2.5 text-xs font-semibold text-white hover:bg-aksentra-800 cursor-pointer">+ Tambah Tahun Ajaran</button>
            @else
                <button type="button" wire:click="openCreateSemester" class="rounded-xl bg-aksentra-900 px-4 py-2.5 text-xs font-semibold text-white hover:bg-aksentra-800 cursor-pointer">+ Tambah Semester</button>
            @endif
        </div>
    </div>

    <x-flash-banner />

    {{-- Tabs --}}
    <div class="flex items-center gap-2 border-b border-slate-200">
        <button type="button" wire:click="switchTab('years')" class="px-4 py-2.5 text-xs font-semibold border-b-2 transition cursor-pointer {{ $activeTab === 'years' ? 'border-aksentra-600 text-aksentra-700' : 'border-transparent text-slate-500 hover:text-slate-700' }}">
            Tahun Ajaran
        </button>
        <button type="button" wire:click="switchTab('semesters')" class="px-4 py-2.5 text-xs font-semibold border-b-2 transition cursor-pointer {{ $activeTab === 'semesters' ? 'border-aksentra-600 text-aksentra-700' : 'border-transparent text-slate-500 hover:text-slate-700' }}">
            Semester
        </button>
    </div>

    {{-- Filters --}}
    <div class="rounded-2xl border border-slate-200/80 bg-white p-4 shadow-2xs">
        <div class="grid grid-cols-1 sm:grid-cols-4 gap-3">
            <div class="sm:col-span-2">
                <input type="text" wire:model.live.debounce.300ms="search" placeholder="{{ $activeTab === 'years' ? 'Cari kode atau tahun ajaran...' : 'Cari nama semester...' }}" class="w-full rounded-xl border border-slate-200 px-3.5 py-2 text-sm">
            </div>
            @if ($activeTab === 'semesters')
                <select wire:model.live="yearFilter" class="rounded-xl border border-slate-200 px-3 py-2 text-sm text-slate-700">
                    <option value="">Semua Tahun Ajaran</option>
                    @foreach ($allYears as $y)
                        <option value="{{ $y->id }}">{{ $y->name }}</option>
                    @endforeach
                </select>
            @endif
            <select wire:model.live="statusFilter" class="rounded-xl border border-slate-200 px-3 py-2 text-sm text-slate-700">
                <option value="">Semua Status</option>
                <option value="1">Aktif</option>
                <option value="0">Nonaktif</option>
            </select>
        </div>
    </div>

    {{-- Table --}}
    @if ($activeTab === 'years')
        <div class="rounded-2xl border border-slate-200/80 bg-white shadow-2xs overflow-hidden">
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-slate-200 text-sm">
                    <thead class="bg-slate-50/80 text-left text-xs font-semibold uppercase tracking-wider text-slate-500">
                        <tr>
                            <th class="px-5 py-3.5">Kode &amp; Tahun Ajaran</th>
                            <th class="px-5 py-3.5">Periode</th>
                            <th class="px-5 py-3.5">Semester / Kelas</th>
                            <th class="px-5 py-3.5">Status</th>
                            <th class="px-5 py-3.5 text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse ($academicYears as $ay)
                            <tr class="hover:bg-slate-50/60">
                                <td class="px-5 py-3.5"><div class="font-semibold text-slate-900">{{ $ay->name }}</div><div class="text-xs text-slate-500">{{ $ay->code }}</div></td>
                                <td class="px-5 py-3.5 text-xs text-slate-700">{{ $ay->start_date->format('d M Y') }} – {{ $ay->end_date->format('d M Y') }}</td>
                                <td class="px-5 py-3.5 text-xs text-slate-600">{{ $ay->semesters_count }} semester &middot; {{ $ay->classrooms_count }} kelas</td>
                                <td class="px-5 py-3.5"><x-status-badge :type="$ay->is_active ? 'success' : 'neutral'" :label="$ay->is_active ? 'Aktif' : 'Nonaktif'" /></td>
                                <td class="px-5 py-3.5 text-right"><x-crud-actions :id="$ay->id" view-method="showYearDetail" edit-method="openEditYear" delete-method="confirmDeleteYear" /></td>
                            </tr>
                        @empty
                            <tr><td colspan="5" class="px-5 py-10 text-center text-sm text-slate-500">Belum ada data tahun ajaran.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            <div class="border-t border-slate-100 px-5 py-3">{{ $academicYears->links() }}</div>
        </div>
    @else
        <div class="rounded-2xl border border-slate-200/80 bg-white shadow-2xs overflow-hidden">
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-slate-200 text-sm">
                    <thead class="bg-slate-50/80 text-left text-xs font-semibold uppercase tracking-wider text-slate-500">
                        <tr>
                            <th class="px-5 py-3.5">Semester</th>
                            <th class="px-5 py-3.5">Tahun Ajaran</th>
                            <th class="px-5 py-3.5">Periode</th>
                            <th class="px-5 py-3.5">Status</th>
                            <th class="px-5 py-3.5 text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse ($semesters as $sem)
                            <tr class="hover:bg-slate-50/60">
                                <td class="px-5 py-3.5"><div class="font-semibold text-slate-900">{{ $sem->name }}</div><div class="text-xs text-slate-500 capitalize">Tipe: {{ $sem->type }}</div></td>
                                <td class="px-5 py-3.5 text-slate-700">{{ $sem->academicYear?->name }}</td>
                                <td class="px-5 py-3.5 text-xs text-slate-700">{{ $sem->start_date->format('d M Y') }} – {{ $sem->end_date->format('d M Y') }}</td>
                                <td class="px-5 py-3.5"><x-status-badge :type="$sem->is_active ? 'success' : 'neutral'" :label="$sem->is_active ? 'Aktif' : 'Nonaktif'" /></td>
                                <td class="px-5 py-3.5 text-right"><x-crud-actions :id="$sem->id" view-method="showSemesterDetail" edit-method="openEditSemester" delete-method="confirmDeleteSemester" /></td>
                            </tr>
                        @empty
                            <tr><td colspan="5" class="px-5 py-10 text-center text-sm text-slate-500">Belum ada data semester.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            <div class="border-t border-slate-100 px-5 py-3">{{ $semesters->links() }}</div>
        </div>
    @endif

    {{-- Year Form Modal --}}
    <x-modal :show="$showYearModal" :title="$editingId ? 'Edit Tahun Ajaran' : 'Tambah Tahun Ajaran'" max-width="lg">
        <form wire:submit="saveYear" id="year-form" class="grid grid-cols-1 sm:grid-cols-2 gap-4">
            <div>
                <label class="block text-xs font-medium text-slate-700 mb-1">Kode *</label>
                <input type="text" wire:model="code" placeholder="TA-2026-2027" class="w-full rounded-xl border border-slate-200 px-3 py-2 text-sm">
                @error('code') <p class="mt-1 text-xs text-rose-600">{{ $message }}</p> @enderror
            </div>
            <div>
                <label class="block text-xs font-medium text-slate-700 mb-1">Nama Tahun Ajaran *</label>
                <input type="text" wire:model="name" placeholder="2026/2027" class="w-full rounded-xl border border-slate-200 px-3 py-2 text-sm">
                @error('name') <p class="mt-1 text-xs text-rose-600">{{ $message }}</p> @enderror
            </div>
            <div>
                <label class="block text-xs font-medium text-slate-700 mb-1">Tanggal Mulai *</label>
                <input type="date" wire:model="start_date" class="w-full rounded-xl border border-slate-200 px-3 py-2 text-sm">
                @error('start_date') <p class="mt-1 text-xs text-rose-600">{{ $message }}</p> @enderror
            </div>
            <div>
                <label class="block text-xs font-medium text-slate-700 mb-1">Tanggal Selesai *</label>
                <input type="date" wire:model="end_date" class="w-full rounded-xl border border-slate-200 px-3 py-2 text-sm">
                @error('end_date') <p class="mt-1 text-xs text-rose-600">{{ $message }}</p> @enderror
            </div>
            <div class="sm:col-span-2">
                <label class="block text-xs font-medium text-slate-700 mb-1">Keterangan</label>
                <textarea wire:model="description" rows="2" class="w-full rounded-xl border border-slate-200 px-3 py-2 text-sm"></textarea>
            </div>
            <div class="sm:col-span-2">
                <label class="inline-flex items-center gap-2 text-sm text-slate-700 cursor-pointer">
                    <input type="checkbox" wire:model="is_active" class="rounded border-slate-300 text-aksentra-600">
                    <span>Jadikan Tahun Ajaran Aktif</span>
                </label>
            </div>
        </form>
        <x-slot:footer>
            <button type="button" wire:click="closeModals" class="rounded-xl border border-slate-200 bg-white px-4 py-2 text-xs font-semibold text-slate-700 cursor-pointer">Batal</button>
            <button type="submit" form="year-form" class="rounded-xl bg-aksentra-900 px-4 py-2 text-xs font-semibold text-white cursor-pointer">Simpan</button>
        </x-slot:footer>
    </x-modal>

    {{-- Semester Form Modal --}}
    <x-modal :show="$showSemesterModal" :title="$editingId ? 'Edit Semester' : 'Tambah Semester'" max-width="lg">
        <form wire:submit="saveSemester" id="semester-form" class="grid grid-cols-1 sm:grid-cols-2 gap-4">
            <div class="sm:col-span-2">
                <label class="block text-xs font-medium text-slate-700 mb-1">Tahun Ajaran *</label>
                <select wire:model="semester_academic_year_id" class="w-full rounded-xl border border-slate-200 px-3 py-2 text-sm">
                    <option value="">Pilih Tahun Ajaran</option>
                    @foreach ($allYears as $y)
                        <option value="{{ $y->id }}">{{ $y->name }}</option>
                    @endforeach
                </select>
                @error('semester_academic_year_id') <p class="mt-1 text-xs text-rose-600">{{ $message }}</p> @enderror
            </div>
            <div>
                <label class="block text-xs font-medium text-slate-700 mb-1">Nama Semester *</label>
                <input type="text" wire:model="semester_name" placeholder="Semester Ganjil 2026/2027" class="w-full rounded-xl border border-slate-200 px-3 py-2 text-sm">
                @error('semester_name') <p class="mt-1 text-xs text-rose-600">{{ $message }}</p> @enderror
            </div>
            <div>
                <label class="block text-xs font-medium text-slate-700 mb-1">Jenis *</label>
                <select wire:model="semester_type" class="w-full rounded-xl border border-slate-200 px-3 py-2 text-sm">
                    <option value="ganjil">Ganjil</option>
                    <option value="genap">Genap</option>
                </select>
                @error('semester_type') <p class="mt-1 text-xs text-rose-600">{{ $message }}</p> @enderror
            </div>
            <div>
                <label class="block text-xs font-medium text-slate-700 mb-1">Tanggal Mulai *</label>
                <input type="date" wire:model="semester_start_date" class="w-full rounded-xl border border-slate-200 px-3 py-2 text-sm">
            </div>
            <div>
                <label class="block text-xs font-medium text-slate-700 mb-1">Tanggal Selesai *</label>
                <input type="date" wire:model="semester_end_date" class="w-full rounded-xl border border-slate-200 px-3 py-2 text-sm">
                @error('semester_end_date') <p class="mt-1 text-xs text-rose-600">{{ $message }}</p> @enderror
            </div>
            <div class="sm:col-span-2">
                <label class="inline-flex items-center gap-2 text-sm text-slate-700 cursor-pointer">
                    <input type="checkbox" wire:model="semester_is_active" class="rounded border-slate-300 text-aksentra-600">
                    <span>Jadikan Semester Aktif</span>
                </label>
            </div>
        </form>
        <x-slot:footer>
            <button type="button" wire:click="closeModals" class="rounded-xl border border-slate-200 bg-white px-4 py-2 text-xs font-semibold text-slate-700 cursor-pointer">Batal</button>
            <button type="submit" form="semester-form" class="rounded-xl bg-aksentra-900 px-4 py-2 text-xs font-semibold text-white cursor-pointer">Simpan</button>
        </x-slot:footer>
    </x-modal>

    {{-- Detail Modal --}}
    <x-modal :show="$showDetailModal && ($detailYear || $detailSemester)" title="Detail Periode Akademik" max-width="lg">
        @if ($detailYear)
            <div class="space-y-3 text-sm">
                <div class="rounded-xl bg-slate-50 p-4 border border-slate-100 space-y-1">
                    <div class="font-semibold text-slate-900">{{ $detailYear->name }} ({{ $detailYear->code }})</div>
                    <div class="text-xs text-slate-600">{{ $detailYear->start_date->format('d M Y') }} – {{ $detailYear->end_date->format('d M Y') }}</div>
                    <div class="text-xs text-slate-500">{{ $detailYear->description ?: '—' }}</div>
                </div>
                <div class="text-xs text-slate-600">Total {{ $detailYear->classrooms_count }} kelas &middot; {{ $detailYear->enrollments_count }} penempatan siswa.</div>
            </div>
        @elseif ($detailSemester)
            <div class="space-y-3 text-sm">
                <div class="rounded-xl bg-slate-50 p-4 border border-slate-100 space-y-1">
                    <div class="font-semibold text-slate-900">{{ $detailSemester->name }}</div>
                    <div class="text-xs text-slate-600">Tahun Ajaran: {{ $detailSemester->academicYear?->name }} &middot; Tipe: {{ ucfirst($detailSemester->type) }}</div>
                    <div class="text-xs text-slate-600">{{ $detailSemester->start_date->format('d M Y') }} – {{ $detailSemester->end_date->format('d M Y') }}</div>
                </div>
                <div class="text-xs text-slate-600">{{ $detailSemester->enrollments_count }} siswa terdaftar &middot; {{ $detailSemester->teaching_assignments_count }} penugasan mengajar.</div>
            </div>
        @endif
        <x-slot:footer>
            <button type="button" wire:click="closeModals" class="rounded-xl bg-aksentra-900 px-4 py-2 text-xs font-semibold text-white cursor-pointer">Tutup</button>
        </x-slot:footer>
    </x-modal>

    <x-modal :show="$showDeleteModal" title="Konfirmasi Hapus" max-width="md">
        <p class="text-sm text-slate-600">Apakah Anda yakin ingin menghapus periode ini?</p>
        <x-slot:footer>
            <button type="button" wire:click="closeModals" class="rounded-xl border border-slate-200 bg-white px-4 py-2 text-xs font-semibold text-slate-700 cursor-pointer">Batal</button>
            <button type="button" wire:click="delete" class="rounded-xl bg-rose-600 px-4 py-2 text-xs font-semibold text-white cursor-pointer">Hapus</button>
        </x-slot:footer>
    </x-modal>
</div>
