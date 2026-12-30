<div class="space-y-5">
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
        <div>
            <h2 class="text-lg font-semibold text-slate-900">Riwayat Akademik Siswa</h2>
            <p class="text-xs text-slate-500">Catat rekam jejak akademik, rata-rata nilai, kehadiran, peringkat, dan status kenaikan/kelulusan siswa per semester.</p>
        </div>
        <button type="button" wire:click="openCreate" class="rounded-xl bg-aksentra-900 px-4 py-2.5 text-xs font-semibold text-white hover:bg-aksentra-800 cursor-pointer">
            + Tambah Riwayat Akademik
        </button>
    </div>

    <x-flash-banner />

    <div class="rounded-2xl border border-slate-200/80 bg-white p-4 shadow-2xs">
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-3">
            <div class="lg:col-span-2">
                <input type="text" wire:model.live.debounce.300ms="search" placeholder="Cari NIS, nama siswa, atau catatan wali kelas..." class="w-full rounded-xl border border-slate-200 px-3.5 py-2 text-sm">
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
                <select wire:model.live="statusFilter" class="w-full rounded-xl border border-slate-200 px-3 py-2 text-sm text-slate-700">
                    <option value="">Semua Status</option>
                    <option value="aktif">Aktif</option>
                    <option value="naik_kelas">Naik Kelas</option>
                    <option value="tinggal_kelas">Tinggal Kelas</option>
                    <option value="lulus">Lulus</option>
                    <option value="mutasi_masuk">Mutasi Masuk</option>
                    <option value="mutasi_keluar">Mutasi Keluar</option>
                </select>
                @if ($search || $academicYearFilter || $semesterFilter || $statusFilter)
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
                        <th class="px-5 py-3.5">Periode &amp; Kelas</th>
                        <th class="px-5 py-3.5">Nilai &amp; Kehadiran</th>
                        <th class="px-5 py-3.5">Status Akademik</th>
                        <th class="px-5 py-3.5 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse ($histories as $hist)
                        <tr class="hover:bg-slate-50/60">
                            <td class="px-5 py-3.5"><div class="font-semibold text-slate-900">{{ $hist->student?->full_name }}</div><div class="text-xs text-slate-500">NIS: {{ $hist->student?->nis }}</div></td>
                            <td class="px-5 py-3.5 text-xs text-slate-600">
                                <div class="font-medium text-slate-800">{{ $hist->classroom?->name ?? '—' }}</div>
                                <div>{{ $hist->academicYear?->name }} &middot; {{ $hist->semester?->name }}</div>
                            </td>
                            <td class="px-5 py-3.5 text-xs tabular-nums">
                                <div>Rata-rata: <strong>{{ $hist->average_score ?? '—' }}</strong> @if($hist->rank_in_class) &middot; Peringkat #{{ $hist->rank_in_class }} @endif</div>
                                <div class="text-slate-500">Kehadiran: {{ $hist->attendance_rate ? $hist->attendance_rate.'%' : '—' }}</div>
                            </td>
                            <td class="px-5 py-3.5">
                                @php
                                    $label = str_replace('_', ' ', ucfirst($hist->status));
                                    $type = match($hist->status) {
                                        'naik_kelas', 'lulus', 'aktif' => 'success',
                                        'tinggal_kelas', 'mutasi_keluar' => 'danger',
                                        default => 'info',
                                    };
                                @endphp
                                <x-status-badge :type="$type" :label="$label" />
                            </td>
                            <td class="px-5 py-3.5 text-right"><x-crud-actions :id="$hist->id" /></td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="px-5 py-10 text-center text-sm text-slate-500">Belum ada catatan riwayat akademik siswa.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="border-t border-slate-100 px-5 py-3">{{ $histories->links() }}</div>
    </div>

    <x-modal :show="$showFormModal" :title="$editingId ? 'Edit Riwayat Akademik' : 'Tambah Riwayat Akademik'" max-width="xl">
        <form wire:submit="save" id="history-form" class="grid grid-cols-1 sm:grid-cols-2 gap-4">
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
                <label class="block text-xs font-medium text-slate-700 mb-1">Kelas</label>
                <select wire:model="classroom_id" class="w-full rounded-xl border border-slate-200 px-3 py-2 text-sm">
                    <option value="">Pilih Kelas</option>
                    @foreach ($classrooms as $cls) <option value="{{ $cls->id }}">{{ $cls->name }} ({{ $cls->academicYear?->name }})</option> @endforeach
                </select>
            </div>
            <div>
                <label class="block text-xs font-medium text-slate-700 mb-1">Status Akademik *</label>
                <select wire:model="status" class="w-full rounded-xl border border-slate-200 px-3 py-2 text-sm">
                    <option value="aktif">Aktif</option>
                    <option value="naik_kelas">Naik Kelas</option>
                    <option value="tinggal_kelas">Tinggal Kelas</option>
                    <option value="lulus">Lulus</option>
                    <option value="mutasi_masuk">Mutasi Masuk</option>
                    <option value="mutasi_keluar">Mutasi Keluar</option>
                </select>
            </div>
            <div>
                <label class="block text-xs font-medium text-slate-700 mb-1">Rata-rata Nilai (0–100)</label>
                <input type="number" step="0.01" wire:model="average_score" class="w-full rounded-xl border border-slate-200 px-3 py-2 text-sm">
                @error('average_score') <p class="mt-1 text-xs text-rose-600">{{ $message }}</p> @enderror
            </div>
            <div>
                <label class="block text-xs font-medium text-slate-700 mb-1">Kehadiran (%)</label>
                <input type="number" step="0.01" wire:model="attendance_rate" class="w-full rounded-xl border border-slate-200 px-3 py-2 text-sm">
            </div>
            <div>
                <label class="block text-xs font-medium text-slate-700 mb-1">Peringkat di Kelas</label>
                <input type="number" wire:model="rank_in_class" class="w-full rounded-xl border border-slate-200 px-3 py-2 text-sm">
            </div>
            <div>
                <label class="block text-xs font-medium text-slate-700 mb-1">Tanggal Pencatatan</label>
                <input type="date" wire:model="recorded_at" class="w-full rounded-xl border border-slate-200 px-3 py-2 text-sm">
            </div>
            <div class="sm:col-span-2">
                <label class="block text-xs font-medium text-slate-700 mb-1">Catatan Wali Kelas</label>
                <textarea wire:model="homeroom_notes" rows="2" class="w-full rounded-xl border border-slate-200 px-3 py-2 text-sm"></textarea>
            </div>
        </form>
        <x-slot:footer>
            <button type="button" wire:click="closeModals" class="rounded-xl border border-slate-200 bg-white px-4 py-2 text-xs font-semibold text-slate-700 cursor-pointer">Batal</button>
            <button type="submit" form="history-form" class="rounded-xl bg-aksentra-900 px-4 py-2 text-xs font-semibold text-white cursor-pointer">Simpan</button>
        </x-slot:footer>
    </x-modal>

    <x-modal :show="$showDetailModal && $detailHistory" title="Detail Riwayat Akademik Siswa" max-width="lg">
        @if ($detailHistory)
            <div class="rounded-xl bg-slate-50 p-4 border border-slate-100 space-y-2 text-sm">
                <div><span class="text-xs text-slate-500 block">Siswa</span><strong>{{ $detailHistory->student?->full_name }}</strong> ({{ $detailHistory->student?->nis }})</div>
                <div><span class="text-xs text-slate-500 block">Periode &amp; Kelas</span>{{ $detailHistory->academicYear?->name }} &middot; {{ $detailHistory->semester?->name }} ({{ $detailHistory->classroom?->name ?? '—' }})</div>
                <div><span class="text-xs text-slate-500 block">Capaian</span>Nilai rata-rata: <strong>{{ $detailHistory->average_score ?? '—' }}</strong> &middot; Kehadiran: <strong>{{ $detailHistory->attendance_rate ? $detailHistory->attendance_rate.'%' : '—' }}</strong> &middot; Peringkat: <strong>{{ $detailHistory->rank_in_class ? '#'.$detailHistory->rank_in_class : '—' }}</strong></div>
                <div><span class="text-xs text-slate-500 block">Status</span>{{ str_replace('_', ' ', ucfirst($detailHistory->status)) }}</div>
                <div><span class="text-xs text-slate-500 block">Catatan Wali Kelas</span>{{ $detailHistory->homeroom_notes ?: '—' }}</div>
            </div>
        @endif
        <x-slot:footer>
            <button type="button" wire:click="closeModals" class="rounded-xl bg-aksentra-900 px-4 py-2 text-xs font-semibold text-white cursor-pointer">Tutup</button>
        </x-slot:footer>
    </x-modal>

    <x-modal :show="$showDeleteModal" title="Hapus Riwayat Akademik" max-width="md">
        <p class="text-sm text-slate-600">Apakah Anda yakin ingin menghapus catatan riwayat akademik ini?</p>
        <x-slot:footer>
            <button type="button" wire:click="closeModals" class="rounded-xl border border-slate-200 bg-white px-4 py-2 text-xs font-semibold text-slate-700 cursor-pointer">Batal</button>
            <button type="button" wire:click="delete" class="rounded-xl bg-rose-600 px-4 py-2 text-xs font-semibold text-white cursor-pointer">Hapus</button>
        </x-slot:footer>
    </x-modal>
</div>
