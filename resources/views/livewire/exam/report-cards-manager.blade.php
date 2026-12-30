<div class="space-y-5">
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
        <div>
            <h2 class="text-lg font-semibold text-slate-900">Rapor Siswa</h2>
            <p class="text-xs text-slate-500">
                {{ $isManager ? 'Susun, lengkapi catatan wali kelas, publikasikan, serta cetak/unduh rapor siswa dalam format PDF.' : 'Lihat dan unduh rapor akademik resmi Anda dalam format PDF.' }}
            </p>
        </div>
    </div>

    <x-flash-banner />

    @if ($isManager)
        <div class="rounded-2xl border border-slate-200/80 bg-white p-4 shadow-2xs">
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-3">
                <input type="text" wire:model.live.debounce.300ms="search" placeholder="Cari siswa / NIS..." class="rounded-xl border border-slate-200 px-3 py-2 text-sm">
                <select wire:model.live="academic_year_id" class="rounded-xl border border-slate-200 px-3 py-2 text-sm">
                    @foreach ($academicYears as $ay) <option value="{{ $ay->id }}">{{ $ay->name }}</option> @endforeach
                </select>
                <select wire:model.live="semester_id" class="rounded-xl border border-slate-200 px-3 py-2 text-sm">
                    @foreach ($semesters as $sem) <option value="{{ $sem->id }}">{{ $sem->name }}</option> @endforeach
                </select>
                <select wire:model.live="classroom_id" class="rounded-xl border border-slate-200 px-3 py-2 text-sm">
                    @foreach ($classrooms as $cls) <option value="{{ $cls->id }}">{{ $cls->name }}</option> @endforeach
                </select>
                <button type="button" wire:click="generateClassReports" class="rounded-xl bg-aksentra-900 px-4 py-2 text-xs font-semibold text-white hover:bg-aksentra-800 cursor-pointer">
                    Buat / Perbarui Rapor Kelas
                </button>
            </div>
        </div>
    @endif

    <div class="rounded-2xl border border-slate-200/80 bg-white shadow-2xs overflow-hidden">
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-slate-200 text-sm">
                <thead class="bg-slate-50/80 text-left text-xs font-semibold uppercase tracking-wider text-slate-500">
                    <tr>
                        <th class="px-5 py-3.5">No. Rapor &amp; Siswa</th>
                        <th class="px-5 py-3.5">Kelas &amp; Periode</th>
                        <th class="px-5 py-3.5">Rata-rata / Peringkat</th>
                        <th class="px-5 py-3.5">Status</th>
                        <th class="px-5 py-3.5 text-right">Cetak / Unduh PDF</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse ($reportCards as $rc)
                        <tr class="hover:bg-slate-50/60">
                            <td class="px-5 py-3.5">
                                <div class="font-semibold text-slate-900">{{ $rc->student?->full_name }}</div>
                                <div class="text-xs text-slate-500">{{ $rc->report_number }} &middot; NIS {{ $rc->student?->nis }}</div>
                            </td>
                            <td class="px-5 py-3.5 text-xs text-slate-600">
                                <div class="font-medium text-slate-800">{{ $rc->classroom?->name }}</div>
                                <div>{{ $rc->academicYear?->name }} &middot; {{ $rc->semester?->name }}</div>
                            </td>
                            <td class="px-5 py-3.5 tabular-nums text-xs">
                                <span class="text-sm font-bold text-slate-900">{{ $rc->average_score }}</span>
                                @if ($rc->rank_in_class)
                                    <span class="ml-1 text-slate-500">&middot; Peringkat #{{ $rc->rank_in_class }}</span>
                                @endif
                            </td>
                            <td class="px-5 py-3.5 whitespace-nowrap">
                                <x-status-badge :type="$rc->is_published ? 'success' : 'warning'" :label="$rc->is_published ? 'Dipublikasikan' : 'Draft'" />
                            </td>
                            <td class="px-5 py-3.5 text-right whitespace-nowrap space-x-1">
                                @if ($isManager)
                                    <button type="button" wire:click="openEdit({{ $rc->id }})" class="rounded-lg border border-slate-200 px-2.5 py-1.5 text-xs text-slate-600 hover:bg-slate-50 cursor-pointer">Edit</button>
                                @endif
                                <a href="{{ route('reports.pdf.preview', $rc) }}" target="_blank" class="inline-flex items-center rounded-lg border border-aksentra-200 bg-aksentra-50 px-2.5 py-1.5 text-xs font-semibold text-aksentra-700 hover:bg-aksentra-100">
                                    Cetak PDF
                                </a>
                                <a href="{{ route('reports.pdf.download', $rc) }}" class="inline-flex items-center rounded-lg bg-aksentra-900 px-2.5 py-1.5 text-xs font-semibold text-white hover:bg-aksentra-800">
                                    Unduh PDF
                                </a>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="px-5 py-10 text-center text-sm text-slate-500">Belum ada rapor siswa tersedia.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="border-t border-slate-100 px-5 py-3">{{ $reportCards->links() }}</div>
    </div>

    {{-- Edit Report Card Modal --}}
    <x-modal :show="$showEditModal" title="Lengkapi Data Rapor Siswa" max-width="xl">
        <form wire:submit="saveEdit" id="report-edit-form" class="grid grid-cols-1 sm:grid-cols-3 gap-4">
            <div>
                <label class="block text-xs font-medium text-slate-700 mb-1">Sakit (Hari)</label>
                <input type="number" wire:model="sick_days" min="0" class="w-full rounded-xl border border-slate-200 px-3 py-2 text-sm">
            </div>
            <div>
                <label class="block text-xs font-medium text-slate-700 mb-1">Izin (Hari)</label>
                <input type="number" wire:model="permission_days" min="0" class="w-full rounded-xl border border-slate-200 px-3 py-2 text-sm">
            </div>
            <div>
                <label class="block text-xs font-medium text-slate-700 mb-1">Tanpa Keterangan</label>
                <input type="number" wire:model="absent_days" min="0" class="w-full rounded-xl border border-slate-200 px-3 py-2 text-sm">
            </div>
            <div>
                <label class="block text-xs font-medium text-slate-700 mb-1">Predikat Sikap</label>
                <select wire:model="conduct_grade" class="w-full rounded-xl border border-slate-200 px-3 py-2 text-sm">
                    <option value="Sangat Baik">Sangat Baik</option>
                    <option value="Baik">Baik</option>
                    <option value="Cukup">Cukup</option>
                </select>
            </div>
            <div class="sm:col-span-2">
                <label class="block text-xs font-medium text-slate-700 mb-1">Keputusan Akademik</label>
                <select wire:model="promotion_status" class="w-full rounded-xl border border-slate-200 px-3 py-2 text-sm">
                    <option value="proses">Dalam Proses</option>
                    <option value="naik_kelas">Naik Kelas</option>
                    <option value="tinggal_kelas">Tinggal Kelas</option>
                    <option value="lulus">Lulus</option>
                </select>
            </div>
            <div class="sm:col-span-3">
                <label class="block text-xs font-medium text-slate-700 mb-1">Catatan Wali Kelas</label>
                <textarea wire:model="homeroom_notes" rows="3" class="w-full rounded-xl border border-slate-200 px-3 py-2 text-sm"></textarea>
            </div>
            <div class="sm:col-span-3">
                <label class="inline-flex items-center gap-2 text-sm text-slate-700 cursor-pointer">
                    <input type="checkbox" wire:model="is_published" class="rounded border-slate-300 text-aksentra-600">
                    <span>Publikasikan Rapor agar dapat dilihat &amp; diunduh oleh siswa</span>
                </label>
            </div>
        </form>
        <x-slot:footer>
            <button type="button" wire:click="closeModals" class="rounded-xl border border-slate-200 bg-white px-4 py-2 text-xs font-semibold text-slate-700 cursor-pointer">Batal</button>
            <button type="submit" form="report-edit-form" class="rounded-xl bg-aksentra-900 px-4 py-2 text-xs font-semibold text-white cursor-pointer">Simpan Rapor</button>
        </x-slot:footer>
    </x-modal>
</div>
