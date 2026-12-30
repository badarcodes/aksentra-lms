<div class="space-y-5">
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
        <div>
            <h2 class="text-lg font-semibold text-slate-900">Data Guru &amp; Tenaga Kependidikan</h2>
            <p class="text-xs text-slate-500">Kelola data pendidik (guru) dan tenaga kependidikan beserta jabatan, keahlian, dan status kepegawaian.</p>
        </div>
        <button type="button" wire:click="openCreate" class="inline-flex items-center justify-center rounded-xl bg-aksentra-900 px-4 py-2.5 text-xs font-semibold text-white hover:bg-aksentra-800 transition cursor-pointer">
            + Tambah Guru / Tendik
        </button>
    </div>

    <x-flash-banner />

    <div class="rounded-2xl border border-slate-200/80 bg-white p-4 shadow-2xs">
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-3">
            <div class="lg:col-span-2">
                <input type="text" wire:model.live.debounce.300ms="search" placeholder="Cari NIP, NUPTK, nama, jabatan, atau bidang studi..." class="w-full rounded-xl border border-slate-200 px-3.5 py-2 text-sm focus:border-aksentra-500 focus:outline-none">
            </div>
            <select wire:model.live="staffTypeFilter" class="rounded-xl border border-slate-200 px-3 py-2 text-sm text-slate-700">
                <option value="">Semua Jenis</option>
                <option value="guru">Guru</option>
                <option value="tendik">Tenaga Kependidikan</option>
            </select>
            <select wire:model.live="employmentFilter" class="rounded-xl border border-slate-200 px-3 py-2 text-sm text-slate-700">
                <option value="">Status Pegawai</option>
                <option value="pns">PNS</option>
                <option value="pppk">PPPK</option>
                <option value="gty">GTY</option>
                <option value="tetap">Tetap</option>
                <option value="honorer">Honorer</option>
                <option value="kontrak">Kontrak</option>
            </select>
            <div class="flex gap-2">
                <select wire:model.live="activeFilter" class="w-full rounded-xl border border-slate-200 px-3 py-2 text-sm text-slate-700">
                    <option value="">Status Aktif</option>
                    <option value="1">Aktif</option>
                    <option value="0">Nonaktif</option>
                </select>
                @if ($search || $staffTypeFilter || $employmentFilter || $activeFilter !== '')
                    <button type="button" wire:click="resetFilters" class="rounded-xl border border-slate-200 px-3 py-2 text-xs font-medium text-slate-600 hover:bg-slate-50 cursor-pointer">Reset</button>
                @endif
            </div>
        </div>
    </div>

    <div class="rounded-2xl border border-slate-200/80 bg-white shadow-2xs overflow-hidden">
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-slate-200 text-sm">
                <thead class="bg-slate-50/80 text-left text-xs font-semibold uppercase tracking-wider text-slate-500">
                    <tr>
                        <th class="px-5 py-3.5">NIP / Kode</th>
                        <th class="px-5 py-3.5">Nama &amp; Jabatan</th>
                        <th class="px-5 py-3.5">Kategori</th>
                        <th class="px-5 py-3.5">Kontak</th>
                        <th class="px-5 py-3.5">Status</th>
                        <th class="px-5 py-3.5 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse ($staffList as $item)
                        <tr class="hover:bg-slate-50/60 transition">
                            <td class="px-5 py-3.5 whitespace-nowrap">
                                <div class="font-semibold text-slate-900">{{ $item->employee_number }}</div>
                                <div class="text-xs text-slate-500">NUPTK: {{ $item->nuptk ?: '—' }}</div>
                            </td>
                            <td class="px-5 py-3.5">
                                <div class="font-medium text-slate-900">{{ $item->full_name }}</div>
                                <div class="text-xs text-slate-500">{{ $item->position ?: '—' }} @if($item->specialization) &middot; {{ $item->specialization }} @endif</div>
                            </td>
                            <td class="px-5 py-3.5 whitespace-nowrap">
                                <x-status-badge :type="$item->staff_type === 'guru' ? 'primary' : 'info'" :label="$item->staff_type === 'guru' ? 'Guru' : 'Tendik'" />
                                <span class="ml-1 text-xs uppercase text-slate-500">{{ $item->employment_status }}</span>
                            </td>
                            <td class="px-5 py-3.5">
                                <div class="text-slate-700">{{ $item->phone ?: '—' }}</div>
                                <div class="text-xs text-slate-500 truncate max-w-[200px]">{{ $item->email ?: '—' }}</div>
                            </td>
                            <td class="px-5 py-3.5 whitespace-nowrap">
                                <x-status-badge :type="$item->is_active ? 'success' : 'neutral'" :label="$item->is_active ? 'Aktif' : 'Nonaktif'" />
                            </td>
                            <td class="px-5 py-3.5 whitespace-nowrap text-right">
                                <x-crud-actions :id="$item->id" />
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="px-5 py-10 text-center text-sm text-slate-500">Belum ada data guru atau tenaga kependidikan.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="border-t border-slate-100 px-5 py-3">{{ $staffList->links() }}</div>
    </div>

    {{-- Form Modal --}}
    <x-modal :show="$showFormModal" :title="$editingId ? 'Edit Data Guru / Tendik' : 'Tambah Guru / Tendik'" max-width="3xl">
        <form wire:submit="save" id="staff-form" class="grid grid-cols-1 sm:grid-cols-2 gap-4">
            <div>
                <label class="block text-xs font-medium text-slate-700 mb-1">NIP / Kode Pegawai *</label>
                <input type="text" wire:model="employee_number" class="w-full rounded-xl border border-slate-200 px-3 py-2 text-sm">
                @error('employee_number') <p class="mt-1 text-xs text-rose-600">{{ $message }}</p> @enderror
            </div>
            <div>
                <label class="block text-xs font-medium text-slate-700 mb-1">NUPTK (Opsional)</label>
                <input type="text" wire:model="nuptk" class="w-full rounded-xl border border-slate-200 px-3 py-2 text-sm">
                @error('nuptk') <p class="mt-1 text-xs text-rose-600">{{ $message }}</p> @enderror
            </div>
            <div class="sm:col-span-2">
                <label class="block text-xs font-medium text-slate-700 mb-1">Nama Lengkap &amp; Gelar *</label>
                <input type="text" wire:model="full_name" class="w-full rounded-xl border border-slate-200 px-3 py-2 text-sm">
                @error('full_name') <p class="mt-1 text-xs text-rose-600">{{ $message }}</p> @enderror
            </div>
            <div>
                <label class="block text-xs font-medium text-slate-700 mb-1">Kategori *</label>
                <select wire:model="staff_type" class="w-full rounded-xl border border-slate-200 px-3 py-2 text-sm">
                    <option value="guru">Guru</option>
                    <option value="tendik">Tenaga Kependidikan</option>
                </select>
            </div>
            <div>
                <label class="block text-xs font-medium text-slate-700 mb-1">Status Kepegawaian *</label>
                <select wire:model="employment_status" class="w-full rounded-xl border border-slate-200 px-3 py-2 text-sm">
                    <option value="pns">PNS</option>
                    <option value="pppk">PPPK</option>
                    <option value="gty">GTY</option>
                    <option value="tetap">Tetap</option>
                    <option value="honorer">Honorer</option>
                    <option value="kontrak">Kontrak</option>
                </select>
            </div>
            <div>
                <label class="block text-xs font-medium text-slate-700 mb-1">Jabatan</label>
                <input type="text" wire:model="position" class="w-full rounded-xl border border-slate-200 px-3 py-2 text-sm">
            </div>
            <div>
                <label class="block text-xs font-medium text-slate-700 mb-1">Bidang Studi / Keahlian</label>
                <input type="text" wire:model="specialization" class="w-full rounded-xl border border-slate-200 px-3 py-2 text-sm">
            </div>
            <div>
                <label class="block text-xs font-medium text-slate-700 mb-1">Jenis Kelamin *</label>
                <select wire:model="gender" class="w-full rounded-xl border border-slate-200 px-3 py-2 text-sm">
                    <option value="L">Laki-laki</option>
                    <option value="P">Perempuan</option>
                </select>
            </div>
            <div>
                <label class="block text-xs font-medium text-slate-700 mb-1">Pendidikan Terakhir</label>
                <input type="text" wire:model="last_education" class="w-full rounded-xl border border-slate-200 px-3 py-2 text-sm">
            </div>
            <div>
                <label class="block text-xs font-medium text-slate-700 mb-1">No. Telepon</label>
                <input type="text" wire:model="phone" class="w-full rounded-xl border border-slate-200 px-3 py-2 text-sm">
            </div>
            <div>
                <label class="block text-xs font-medium text-slate-700 mb-1">Email</label>
                <input type="email" wire:model="email" class="w-full rounded-xl border border-slate-200 px-3 py-2 text-sm">
                @error('email') <p class="mt-1 text-xs text-rose-600">{{ $message }}</p> @enderror
            </div>
            <div>
                <label class="block text-xs font-medium text-slate-700 mb-1">Tanggal Bergabung</label>
                <input type="date" wire:model="join_date" class="w-full rounded-xl border border-slate-200 px-3 py-2 text-sm">
            </div>
            <div class="flex items-center pt-5">
                <label class="inline-flex items-center gap-2 text-sm text-slate-700 cursor-pointer">
                    <input type="checkbox" wire:model="is_active" class="rounded border-slate-300 text-aksentra-600">
                    <span>Status Pegawai Aktif</span>
                </label>
            </div>
            <div class="sm:col-span-2">
                <label class="block text-xs font-medium text-slate-700 mb-1">Alamat</label>
                <textarea wire:model="address" rows="2" class="w-full rounded-xl border border-slate-200 px-3 py-2 text-sm"></textarea>
            </div>
        </form>
        <x-slot:footer>
            <button type="button" wire:click="closeModals" class="rounded-xl border border-slate-200 bg-white px-4 py-2 text-xs font-semibold text-slate-700 cursor-pointer">Batal</button>
            <button type="submit" form="staff-form" class="rounded-xl bg-aksentra-900 px-4 py-2 text-xs font-semibold text-white cursor-pointer">Simpan Data</button>
        </x-slot:footer>
    </x-modal>

    {{-- Detail Modal --}}
    <x-modal :show="$showDetailModal && $detailStaff" title="Detail Guru / Tenaga Kependidikan" max-width="2xl">
        @if ($detailStaff)
            <div class="space-y-4 text-sm">
                <div class="grid grid-cols-2 gap-3 rounded-xl bg-slate-50 p-4 border border-slate-100">
                    <div><span class="text-xs text-slate-500 block">Nama Lengkap</span><span class="font-semibold">{{ $detailStaff->full_name }}</span></div>
                    <div><span class="text-xs text-slate-500 block">NIP / NUPTK</span><span>{{ $detailStaff->employee_number }} / {{ $detailStaff->nuptk ?: '—' }}</span></div>
                    <div><span class="text-xs text-slate-500 block">Kategori &amp; Status</span><span>{{ ucfirst($detailStaff->staff_type) }} &middot; {{ strtoupper($detailStaff->employment_status) }}</span></div>
                    <div><span class="text-xs text-slate-500 block">Jabatan / Keahlian</span><span>{{ $detailStaff->position ?: '—' }} ({{ $detailStaff->specialization ?: '—' }})</span></div>
                    <div><span class="text-xs text-slate-500 block">Pendidikan</span><span>{{ $detailStaff->last_education ?: '—' }}</span></div>
                    <div><span class="text-xs text-slate-500 block">Kontak</span><span>{{ $detailStaff->phone ?: '—' }} &middot; {{ $detailStaff->email ?: '—' }}</span></div>
                </div>
                <div>
                    <h4 class="text-xs font-semibold uppercase tracking-wider text-slate-500 mb-2">Penugasan Mengajar ({{ $detailStaff->teachingAssignments->count() }})</h4>
                    @forelse ($detailStaff->teachingAssignments as $ta)
                        <div class="rounded-lg border border-slate-200/70 px-3 py-2 mb-1.5 text-xs flex justify-between">
                            <span><strong>{{ $ta->subject?->name }}</strong> &middot; Kelas {{ $ta->classroom?->name }}</span>
                            <span class="text-slate-500">{{ $ta->hours_per_week }} JP/minggu</span>
                        </div>
                    @empty
                        <p class="text-xs text-slate-400">Belum ada penugasan mengajar.</p>
                    @endforelse
                </div>
            </div>
        @endif
        <x-slot:footer>
            <button type="button" wire:click="closeModals" class="rounded-xl bg-aksentra-900 px-4 py-2 text-xs font-semibold text-white cursor-pointer">Tutup</button>
        </x-slot:footer>
    </x-modal>

    <x-modal :show="$showDeleteModal" title="Hapus Data Pegawai" max-width="md">
        <p class="text-sm text-slate-600">Apakah Anda yakin ingin menghapus data pegawai ini?</p>
        <x-slot:footer>
            <button type="button" wire:click="closeModals" class="rounded-xl border border-slate-200 bg-white px-4 py-2 text-xs font-semibold text-slate-700 cursor-pointer">Batal</button>
            <button type="button" wire:click="delete" class="rounded-xl bg-rose-600 px-4 py-2 text-xs font-semibold text-white cursor-pointer">Hapus</button>
        </x-slot:footer>
    </x-modal>
</div>
