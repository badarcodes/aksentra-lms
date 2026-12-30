<div class="space-y-5">
    {{-- Page Header --}}
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
        <div>
            <h2 class="text-lg font-semibold text-slate-900">Data Siswa</h2>
            <p class="text-xs text-slate-500">Kelola NIS, NISN, identitas lengkap, kontak, alamat, dan informasi orang tua siswa.</p>
        </div>
        <div class="flex flex-wrap items-center gap-2">
            @if ($isSuperAdmin && $missingAccountCount > 0)
                <button
                    type="button"
                    wire:click="provisionAllMissingAccounts"
                    class="inline-flex items-center justify-center gap-2 rounded-xl border border-aksentra-200 bg-aksentra-50 px-4 py-2.5 text-xs font-semibold text-aksentra-700 hover:bg-aksentra-100 transition cursor-pointer"
                >
                    <span>Buatkan Akun Semua Siswa ({{ $missingAccountCount }})</span>
                </button>
            @endif
            <button
                type="button"
                wire:click="openCreate"
                class="inline-flex items-center justify-center gap-2 rounded-xl bg-aksentra-900 px-4 py-2.5 text-xs font-semibold text-white shadow-xs hover:bg-aksentra-800 transition cursor-pointer"
            >
                <span>+ Tambah Siswa</span>
            </button>
        </div>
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
                        <th class="px-5 py-3.5">Akun Login</th>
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
                                @if ($student->user)
                                    <div class="flex items-center gap-1.5">
                                        <x-status-badge :type="$student->user->is_active ? 'success' : 'neutral'" :label="$student->user->is_active ? 'Aktif' : 'Nonaktif'" />
                                        <span class="text-xs font-medium text-slate-700">{{ $student->user->username }}</span>
                                    </div>
                                    <div class="text-[11px] text-slate-500 truncate max-w-[200px]">{{ $student->user->email }}</div>
                                    @if ($isSuperAdmin)
                                        <div class="mt-1 flex flex-wrap items-center gap-2 text-[11px]">
                                            <button type="button" wire:click="openAccountModal({{ $student->id }})" class="text-aksentra-600 font-medium hover:underline cursor-pointer">Kelola Akun</button>
                                            <span class="text-slate-300">&middot;</span>
                                            <button type="button" wire:click="resetToDefaultPassword({{ $student->id }})" class="text-slate-500 hover:text-slate-800 cursor-pointer">Reset 123456</button>
                                            <span class="text-slate-300">&middot;</span>
                                            <button type="button" wire:click="toggleStudentAccountActive({{ $student->id }})" class="text-slate-500 hover:text-slate-800 cursor-pointer">
                                                {{ $student->user->is_active ? 'Nonaktifkan' : 'Aktifkan' }}
                                            </button>
                                        </div>
                                    @endif
                                @else
                                    <x-status-badge type="warning" label="Belum Ada Akun" />
                                    @if ($isSuperAdmin)
                                        <div class="mt-1">
                                            <button type="button" wire:click="openAccountModal({{ $student->id }})" class="text-xs font-semibold text-aksentra-600 hover:underline cursor-pointer">
                                                + Buat Akun Siswa
                                            </button>
                                        </div>
                                    @endif
                                @endif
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

            @if (! $editingId && $isSuperAdmin)
                <div class="pt-4 border-t border-slate-100 rounded-xl bg-aksentra-50/40 p-4 border border-aksentra-100">
                    <div class="flex items-center justify-between mb-3">
                        <h4 class="text-xs font-semibold uppercase tracking-wider text-aksentra-700">Akun Login Siswa (Khusus Super Admin)</h4>
                        <label class="inline-flex items-center gap-2 text-xs font-medium text-slate-700 cursor-pointer">
                            <input type="checkbox" wire:model.live="create_account_on_store" class="rounded border-slate-300 text-aksentra-600">
                            <span>Buatkan akun login otomatis</span>
                        </label>
                    </div>
                    @if ($create_account_on_store)
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                            <div>
                                <label class="block text-xs font-medium text-slate-700 mb-1">Username / NIS (Kosongkan = NIS)</label>
                                <input type="text" wire:model="account_username" placeholder="Otomatis dari NIS" class="w-full rounded-xl border border-slate-200 bg-white px-3 py-2 text-sm">
                            </div>
                            <div>
                                <label class="block text-xs font-medium text-slate-700 mb-1">Kata Sandi Awal (Kosongkan = 123456)</label>
                                <input type="text" wire:model="account_password" placeholder="Default: 123456" class="w-full rounded-xl border border-slate-200 bg-white px-3 py-2 text-sm">
                            </div>
                        </div>
                    @endif
                </div>
            @endif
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

    {{-- Super Admin Student Account Provisioning / Management Modal --}}
    <x-modal
        :show="$showAccountModal && $accountStudent"
        :title="$accountStudent?->user ? 'Kelola Akun Login Siswa' : 'Buat Akun Login Siswa'"
        subtitle="Hanya Super Admin yang berwenang membuat dan mengelola akun login siswa."
        max-width="lg"
    >
        @if ($accountStudent)
            <form wire:submit="provisionAccount" id="student-account-form" class="space-y-4">
                <div class="rounded-xl bg-slate-50 p-3.5 border border-slate-100 text-xs">
                    <div class="font-semibold text-slate-900">{{ $accountStudent->full_name }}</div>
                    <div class="text-slate-500">NIS: {{ $accountStudent->nis }} &middot; NISN: {{ $accountStudent->nisn }}</div>
                </div>

                <div>
                    <label class="block text-xs font-medium text-slate-700 mb-1">Username / NIS Login *</label>
                    <input type="text" wire:model="account_username" class="w-full rounded-xl border border-slate-200 px-3 py-2 text-sm">
                    @error('account_username') <p class="mt-1 text-xs text-rose-600">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label class="block text-xs font-medium text-slate-700 mb-1">Email Akun *</label>
                    <input type="email" wire:model="account_email" class="w-full rounded-xl border border-slate-200 px-3 py-2 text-sm">
                    @error('account_email') <p class="mt-1 text-xs text-rose-600">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label class="block text-xs font-medium text-slate-700 mb-1">
                        {{ $accountStudent->user ? 'Kata Sandi Baru (Kosongkan jika tidak diubah)' : 'Kata Sandi Awal * (Default: 123456)' }}
                    </label>
                    <input type="text" wire:model="account_password" placeholder="{{ $accountStudent->user ? 'Kosongkan jika tetap' : '123456' }}" class="w-full rounded-xl border border-slate-200 px-3 py-2 text-sm">
                    @error('account_password') <p class="mt-1 text-xs text-rose-600">{{ $message }}</p> @enderror
                </div>

                @if ($accountStudent->user)
                    <label class="inline-flex items-center gap-2 text-sm text-slate-700 cursor-pointer">
                        <input type="checkbox" wire:model="account_is_active" class="rounded border-slate-300 text-aksentra-600">
                        <span>Akun Login Aktif</span>
                    </label>
                @endif
            </form>
        @endif
        <x-slot:footer>
            <button type="button" wire:click="closeModals" class="rounded-xl border border-slate-200 bg-white px-4 py-2 text-xs font-semibold text-slate-700 cursor-pointer">Batal</button>
            <button type="submit" form="student-account-form" class="rounded-xl bg-aksentra-900 px-4 py-2 text-xs font-semibold text-white cursor-pointer">
                {{ $accountStudent?->user ? 'Simpan Perubahan Akun' : 'Buat Akun Siswa' }}
            </button>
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
