<div class="space-y-5">
    {{-- Page Header --}}
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
        <div>
            <h2 class="text-lg font-semibold text-slate-900">Data Siswa</h2>
            <p class="text-xs text-slate-500">Kelola NIS, NISN, identitas lengkap, kontak, alamat, dan informasi orang tua siswa.</p>
        </div>
        <button
            type="button"
            wire:click="openCreate"
            class="inline-flex items-center justify-center gap-2 rounded-xl bg-aksentra-900 px-4 py-2.5 text-xs font-semibold text-white shadow-xs hover:bg-aksentra-800 transition cursor-pointer"
        >
            <span>+ Tambah Siswa</span>
        </button>
    </div>

    <x-flash-banner />

    {{-- Filters --}}
    <div class="rounded-2xl border border-slate-200/80 bg-white p-4 shadow-2xs">
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-3">
            <div class="lg:col-span-2">
                <input
                    type="text"
                    wire:model.live.debounce.300ms="search"
                    placeholder="Cari NIS, NISN, nama siswa, atau orang tua..."
                    class="w-full rounded-xl border border-slate-200 px-3.5 py-2 text-sm text-slate-900 placeholder:text-slate-400 focus:border-aksentra-500 focus:outline-none focus:ring-2 focus:ring-aksentra-500/20"
                >
            </div>
            <select wire:model.live="statusFilter" class="rounded-xl border border-slate-200 px-3 py-2 text-sm text-slate-700 focus:border-aksentra-500 focus:outline-none">
                <option value="">Semua Status</option>
                <option value="aktif">Aktif</option>
                <option value="lulus">Lulus</option>
                <option value="mutasi">Mutasi</option>
                <option value="nonaktif">Nonaktif</option>
            </select>
            <select wire:model.live="genderFilter" class="rounded-xl border border-slate-200 px-3 py-2 text-sm text-slate-700 focus:border-aksentra-500 focus:outline-none">
                <option value="">Semua Gender</option>
                <option value="L">Laki-laki</option>
                <option value="P">Perempuan</option>
            </select>
            <div class="flex gap-2">
                <select wire:model.live="admissionYearFilter" class="w-full rounded-xl border border-slate-200 px-3 py-2 text-sm text-slate-700 focus:border-aksentra-500 focus:outline-none">
                    <option value="">Tahun Masuk</option>
                    @foreach ($admissionYears as $year)
                        <option value="{{ $year }}">{{ $year }}</option>
                    @endforeach
                </select>
                @if ($search || $statusFilter || $genderFilter || $admissionYearFilter)
                    <button type="button" wire:click="resetFilters" class="rounded-xl border border-slate-200 px-3 py-2 text-xs font-medium text-slate-600 hover:bg-slate-50 cursor-pointer">
                        Reset
                    </button>
                @endif
            </div>
        </div>
    </div>

    {{-- Table --}}
    <div class="rounded-2xl border border-slate-200/80 bg-white shadow-2xs overflow-hidden">
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-slate-200 text-sm">
                <thead class="bg-slate-50/80 text-left text-xs font-semibold uppercase tracking-wider text-slate-500">
                    <tr>
                        <th class="px-5 py-3.5">NIS / NISN</th>
                        <th class="px-5 py-3.5">Nama Siswa</th>
                        <th class="px-5 py-3.5">Kontak</th>
                        <th class="px-5 py-3.5">Orang Tua / Wali</th>
                        <th class="px-5 py-3.5">Status</th>
                        <th class="px-5 py-3.5 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 bg-white">
                    @forelse ($students as $student)
                        <tr class="hover:bg-slate-50/60 transition">
                            <td class="px-5 py-3.5 whitespace-nowrap">
                                <div class="font-semibold text-slate-900">{{ $student->nis }}</div>
                                <div class="text-xs text-slate-500">NISN: {{ $student->nisn }}</div>
                            </td>
                            <td class="px-5 py-3.5">
                                <div class="font-medium text-slate-900">{{ $student->full_name }}</div>
                                <div class="text-xs text-slate-500">
                                    {{ $student->gender === 'L' ? 'Laki-laki' : 'Perempuan' }}
                                    @if ($student->admission_year)
                                        &middot; Angkatan {{ $student->admission_year }}
                                    @endif
                                </div>
                            </td>
                            <td class="px-5 py-3.5">
                                <div class="text-slate-700">{{ $student->phone ?: '—' }}</div>
                                <div class="text-xs text-slate-500 truncate max-w-[200px]">{{ $student->email ?: '—' }}</div>
                            </td>
                            <td class="px-5 py-3.5">
                                <div class="text-slate-700">{{ $student->father_name ?: ($student->mother_name ?: ($student->guardian_name ?: '—')) }}</div>
                                <div class="text-xs text-slate-500">{{ $student->father_phone ?: ($student->mother_phone ?: ($student->guardian_phone ?: '—')) }}</div>
                            </td>
                            <td class="px-5 py-3.5 whitespace-nowrap">
                                @php
                                    $badgeType = match($student->status) {
                                        'aktif' => 'success',
                                        'lulus' => 'info',
                                        'mutasi' => 'warning',
                                        default => 'neutral',
                                    };
                                @endphp
                                <x-status-badge :type="$badgeType" :label="ucfirst($student->status)" />
                            </td>
                            <td class="px-5 py-3.5 whitespace-nowrap text-right">
                                <x-crud-actions :id="$student->id" />
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="px-5 py-10 text-center text-sm text-slate-500">
                                Belum ada data siswa yang sesuai dengan pencarian atau filter.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="border-t border-slate-100 px-5 py-3">
            {{ $students->links() }}
        </div>
    </div>

    {{-- Create / Edit Modal --}}
    <x-modal :show="$showFormModal" :title="$editingId ? 'Edit Data Siswa' : 'Tambah Siswa Baru'" subtitle="Lengkapi identitas siswa, kontak, alamat, dan informasi orang tua." max-width="3xl">
        <form wire:submit="save" id="student-form" class="space-y-5">
            <div>
                <h4 class="text-xs font-semibold uppercase tracking-wider text-aksentra-700 mb-3">Identitas Siswa</h4>
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-xs font-medium text-slate-700 mb-1">NIS *</label>
                        <input type="text" wire:model="nis" class="w-full rounded-xl border border-slate-200 px-3 py-2 text-sm">
                        @error('nis') <p class="mt-1 text-xs text-rose-600">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label class="block text-xs font-medium text-slate-700 mb-1">NISN *</label>
                        <input type="text" wire:model="nisn" class="w-full rounded-xl border border-slate-200 px-3 py-2 text-sm">
                        @error('nisn') <p class="mt-1 text-xs text-rose-600">{{ $message }}</p> @enderror
                    </div>
                    <div class="sm:col-span-2">
                        <label class="block text-xs font-medium text-slate-700 mb-1">Nama Lengkap *</label>
                        <input type="text" wire:model="full_name" class="w-full rounded-xl border border-slate-200 px-3 py-2 text-sm">
                        @error('full_name') <p class="mt-1 text-xs text-rose-600">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label class="block text-xs font-medium text-slate-700 mb-1">Jenis Kelamin *</label>
                        <select wire:model="gender" class="w-full rounded-xl border border-slate-200 px-3 py-2 text-sm">
                            <option value="L">Laki-laki</option>
                            <option value="P">Perempuan</option>
                        </select>
                    </div>
                    <div>
                        <label class="block text-xs font-medium text-slate-700 mb-1">Agama</label>
                        <input type="text" wire:model="religion" class="w-full rounded-xl border border-slate-200 px-3 py-2 text-sm">
                    </div>
                    <div>
                        <label class="block text-xs font-medium text-slate-700 mb-1">Tempat Lahir</label>
                        <input type="text" wire:model="birth_place" class="w-full rounded-xl border border-slate-200 px-3 py-2 text-sm">
                    </div>
                    <div>
                        <label class="block text-xs font-medium text-slate-700 mb-1">Tanggal Lahir</label>
                        <input type="date" wire:model="birth_date" class="w-full rounded-xl border border-slate-200 px-3 py-2 text-sm">
                    </div>
                    <div>
                        <label class="block text-xs font-medium text-slate-700 mb-1">Tahun Masuk</label>
                        <input type="number" wire:model="admission_year" class="w-full rounded-xl border border-slate-200 px-3 py-2 text-sm">
                        @error('admission_year') <p class="mt-1 text-xs text-rose-600">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label class="block text-xs font-medium text-slate-700 mb-1">Status *</label>
                        <select wire:model="status" class="w-full rounded-xl border border-slate-200 px-3 py-2 text-sm">
                            <option value="aktif">Aktif</option>
                            <option value="lulus">Lulus</option>
                            <option value="mutasi">Mutasi</option>
                            <option value="nonaktif">Nonaktif</option>
                        </select>
                    </div>
                </div>
            </div>

            <div class="pt-4 border-t border-slate-100">
                <h4 class="text-xs font-semibold uppercase tracking-wider text-aksentra-700 mb-3">Alamat &amp; Kontak</h4>
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-xs font-medium text-slate-700 mb-1">No. Telepon</label>
                        <input type="text" wire:model="phone" class="w-full rounded-xl border border-slate-200 px-3 py-2 text-sm">
                    </div>
                    <div>
                        <label class="block text-xs font-medium text-slate-700 mb-1">Email</label>
                        <input type="email" wire:model="email" class="w-full rounded-xl border border-slate-200 px-3 py-2 text-sm">
                        @error('email') <p class="mt-1 text-xs text-rose-600">{{ $message }}</p> @enderror
                    </div>
                    <div class="sm:col-span-2">
                        <label class="block text-xs font-medium text-slate-700 mb-1">Alamat Lengkap</label>
                        <textarea wire:model="address" rows="2" class="w-full rounded-xl border border-slate-200 px-3 py-2 text-sm"></textarea>
                    </div>
                    <div>
                        <label class="block text-xs font-medium text-slate-700 mb-1">Kota / Kabupaten</label>
                        <input type="text" wire:model="city" class="w-full rounded-xl border border-slate-200 px-3 py-2 text-sm">
                    </div>
                    <div>
                        <label class="block text-xs font-medium text-slate-700 mb-1">Kode Pos</label>
                        <input type="text" wire:model="postal_code" class="w-full rounded-xl border border-slate-200 px-3 py-2 text-sm">
                    </div>
                </div>
            </div>

            <div class="pt-4 border-t border-slate-100">
                <h4 class="text-xs font-semibold uppercase tracking-wider text-aksentra-700 mb-3">Informasi Orang Tua / Wali</h4>
                <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                    <div>
                        <label class="block text-xs font-medium text-slate-700 mb-1">Nama Ayah</label>
                        <input type="text" wire:model="father_name" class="w-full rounded-xl border border-slate-200 px-3 py-2 text-sm">
                    </div>
                    <div>
                        <label class="block text-xs font-medium text-slate-700 mb-1">Pekerjaan Ayah</label>
                        <input type="text" wire:model="father_occupation" class="w-full rounded-xl border border-slate-200 px-3 py-2 text-sm">
                    </div>
                    <div>
                        <label class="block text-xs font-medium text-slate-700 mb-1">Telepon Ayah</label>
                        <input type="text" wire:model="father_phone" class="w-full rounded-xl border border-slate-200 px-3 py-2 text-sm">
                    </div>
                    <div>
                        <label class="block text-xs font-medium text-slate-700 mb-1">Nama Ibu</label>
                        <input type="text" wire:model="mother_name" class="w-full rounded-xl border border-slate-200 px-3 py-2 text-sm">
                    </div>
                    <div>
                        <label class="block text-xs font-medium text-slate-700 mb-1">Pekerjaan Ibu</label>
                        <input type="text" wire:model="mother_occupation" class="w-full rounded-xl border border-slate-200 px-3 py-2 text-sm">
                    </div>
                    <div>
                        <label class="block text-xs font-medium text-slate-700 mb-1">Telepon Ibu</label>
                        <input type="text" wire:model="mother_phone" class="w-full rounded-xl border border-slate-200 px-3 py-2 text-sm">
                    </div>
                    <div>
                        <label class="block text-xs font-medium text-slate-700 mb-1">Nama Wali (Opsional)</label>
                        <input type="text" wire:model="guardian_name" class="w-full rounded-xl border border-slate-200 px-3 py-2 text-sm">
                    </div>
                    <div>
                        <label class="block text-xs font-medium text-slate-700 mb-1">Telepon Wali</label>
                        <input type="text" wire:model="guardian_phone" class="w-full rounded-xl border border-slate-200 px-3 py-2 text-sm">
                    </div>
                    <div class="sm:col-span-3">
                        <label class="block text-xs font-medium text-slate-700 mb-1">Alamat Orang Tua / Wali</label>
                        <textarea wire:model="parent_address" rows="2" class="w-full rounded-xl border border-slate-200 px-3 py-2 text-sm"></textarea>
                    </div>
                </div>
            </div>
        </form>
        <x-slot:footer>
            <button type="button" wire:click="closeModals" class="rounded-xl border border-slate-200 bg-white px-4 py-2 text-xs font-semibold text-slate-700 hover:bg-slate-50 cursor-pointer">Batal</button>
            <button type="submit" form="student-form" class="rounded-xl bg-aksentra-900 px-4 py-2 text-xs font-semibold text-white hover:bg-aksentra-800 cursor-pointer">Simpan Data</button>
        </x-slot:footer>
    </x-modal>

    {{-- Detail Modal --}}
    <x-modal :show="$showDetailModal && $detailStudent" title="Detail Data Siswa" max-width="2xl">
        @if ($detailStudent)
            <div class="space-y-5 text-sm">
                <div class="grid grid-cols-2 gap-3 rounded-xl bg-slate-50 p-4 border border-slate-100">
                    <div><span class="text-xs text-slate-500 block">Nama Lengkap</span><span class="font-semibold text-slate-900">{{ $detailStudent->full_name }}</span></div>
                    <div><span class="text-xs text-slate-500 block">NIS / NISN</span><span class="font-medium text-slate-800">{{ $detailStudent->nis }} / {{ $detailStudent->nisn }}</span></div>
                    <div><span class="text-xs text-slate-500 block">Tempat, Tanggal Lahir</span><span>{{ $detailStudent->birth_place ?: '—' }}, {{ $detailStudent->birth_date?->format('d M Y') ?? '—' }}</span></div>
                    <div><span class="text-xs text-slate-500 block">Gender / Agama</span><span>{{ $detailStudent->gender === 'L' ? 'Laki-laki' : 'Perempuan' }} &middot; {{ $detailStudent->religion ?: '—' }}</span></div>
                    <div><span class="text-xs text-slate-500 block">Kontak</span><span>{{ $detailStudent->phone ?: '—' }} &middot; {{ $detailStudent->email ?: '—' }}</span></div>
                    <div><span class="text-xs text-slate-500 block">Alamat</span><span>{{ $detailStudent->address ?: '—' }} {{ $detailStudent->city ? ', '.$detailStudent->city : '' }}</span></div>
                </div>

                <div>
                    <h4 class="text-xs font-semibold uppercase tracking-wider text-slate-500 mb-2">Informasi Orang Tua / Wali</h4>
                    <div class="grid grid-cols-2 gap-3 rounded-xl border border-slate-200/80 p-4">
                        <div><span class="text-xs text-slate-500 block">Ayah</span><span class="font-medium">{{ $detailStudent->father_name ?: '—' }}</span> ({{ $detailStudent->father_occupation ?: '—' }}) <div class="text-xs text-slate-500">{{ $detailStudent->father_phone ?: '—' }}</div></div>
                        <div><span class="text-xs text-slate-500 block">Ibu</span><span class="font-medium">{{ $detailStudent->mother_name ?: '—' }}</span> ({{ $detailStudent->mother_occupation ?: '—' }}) <div class="text-xs text-slate-500">{{ $detailStudent->mother_phone ?: '—' }}</div></div>
                        @if ($detailStudent->guardian_name)
                            <div class="col-span-2"><span class="text-xs text-slate-500 block">Wali</span><span class="font-medium">{{ $detailStudent->guardian_name }}</span> &middot; {{ $detailStudent->guardian_phone ?: '—' }}</div>
                        @endif
                    </div>
                </div>

                <div>
                    <h4 class="text-xs font-semibold uppercase tracking-wider text-slate-500 mb-2">Penempatan Kelas Terdaftar</h4>
                    @forelse ($detailStudent->enrollments as $enr)
                        <div class="flex items-center justify-between rounded-lg border border-slate-200/70 px-3 py-2 mb-1.5 text-xs">
                            <span><strong>{{ $enr->classroom?->name }}</strong> &middot; {{ $enr->academicYear?->name }} ({{ $enr->semester?->name }})</span>
                            <x-status-badge type="primary" :label="ucfirst($enr->status)" />
                        </div>
                    @empty
                        <p class="text-xs text-slate-400">Belum ditempatkan pada kelas.</p>
                    @endforelse
                </div>
            </div>
        @endif
        <x-slot:footer>
            <button type="button" wire:click="closeModals" class="rounded-xl bg-aksentra-900 px-4 py-2 text-xs font-semibold text-white cursor-pointer">Tutup</button>
        </x-slot:footer>
    </x-modal>

    {{-- Delete Confirmation Modal --}}
    <x-modal :show="$showDeleteModal" title="Hapus Data Siswa" max-width="md">
        <p class="text-sm text-slate-600">Apakah Anda yakin ingin menghapus data siswa ini? Tindakan ini tidak dapat dibatalkan.</p>
        <x-slot:footer>
            <button type="button" wire:click="closeModals" class="rounded-xl border border-slate-200 bg-white px-4 py-2 text-xs font-semibold text-slate-700 cursor-pointer">Batal</button>
            <button type="button" wire:click="delete" class="rounded-xl bg-rose-600 px-4 py-2 text-xs font-semibold text-white hover:bg-rose-700 cursor-pointer">Hapus</button>
        </x-slot:footer>
    </x-modal>
</div>
