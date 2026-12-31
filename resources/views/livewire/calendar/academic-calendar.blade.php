<div class="space-y-5">
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
        <div>
            <h2 class="text-lg font-semibold text-slate-900">Kalender Akademik</h2>
            <p class="text-xs text-slate-500">Pantau jadwal ujian, kegiatan sekolah, agenda akademik, dan hari libur secara interaktif.</p>
        </div>
        @if ($canManage)
            <button type="button" wire:click="openCreate" class="rounded-xl bg-aksentra-900 px-4 py-2.5 text-xs font-semibold text-white hover:bg-aksentra-800 cursor-pointer">
                + Tambah Agenda
            </button>
        @endif
    </div>

    <x-flash-banner />

    {{-- Controls & Filter --}}
    <div class="rounded-2xl border border-slate-200/80 bg-white p-4 shadow-2xs flex flex-col md:flex-row md:items-center justify-between gap-3">
        <div class="flex items-center gap-2">
            <button type="button" wire:click="previousMonth" class="rounded-xl border border-slate-200 px-3 py-1.5 text-xs font-semibold text-slate-700 hover:bg-slate-50 cursor-pointer">&larr;</button>
            <div class="min-w-[140px] text-center text-sm font-semibold text-slate-900">{{ $monthLabel }}</div>
            <button type="button" wire:click="nextMonth" class="rounded-xl border border-slate-200 px-3 py-1.5 text-xs font-semibold text-slate-700 hover:bg-slate-50 cursor-pointer">&rarr;</button>
            <button type="button" wire:click="goToToday" class="rounded-xl border border-slate-200 px-3 py-1.5 text-xs font-medium text-aksentra-700 hover:bg-aksentra-50 cursor-pointer">Hari Ini</button>
        </div>

        <div class="flex flex-wrap items-center gap-2">
            <input type="text" wire:model.live.debounce.300ms="search" placeholder="Cari agenda..." class="rounded-xl border border-slate-200 px-3 py-1.5 text-xs">
            <select wire:model.live="categoryFilter" class="rounded-xl border border-slate-200 px-3 py-1.5 text-xs text-slate-700">
                <option value="">Semua Kategori</option>
                <option value="ujian">Ujian</option>
                <option value="kegiatan">Kegiatan</option>
                <option value="libur">Hari Libur</option>
                <option value="akademik">Akademik</option>
            </select>
        </div>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-12 gap-5">
        {{-- Monthly Calendar Grid --}}
        <div class="lg:col-span-8 rounded-2xl border border-slate-200/80 bg-white shadow-2xs overflow-hidden">
            <div class="grid grid-cols-7 border-b border-slate-200 bg-slate-50/80 text-center text-[11px] font-semibold uppercase tracking-wider text-slate-500">
                @foreach (['Sen', 'Sel', 'Rab', 'Kam', 'Jum', 'Sab', 'Min'] as $dow)
                    <div class="py-2.5">{{ $dow }}</div>
                @endforeach
            </div>

            <div class="grid grid-cols-7 divide-x divide-y divide-slate-100">
                @foreach ($days as $cell)
                    @php $isSelected = $selectedDate === $cell['date']; @endphp
                    <button
                        type="button"
                        wire:click="selectDate('{{ $cell['date'] }}')"
                        class="min-h-[86px] p-2 text-left align-top transition cursor-pointer flex flex-col justify-between {{ ! $cell['in_month'] ? 'bg-slate-50/50 text-slate-400' : 'bg-white hover:bg-slate-50' }} {{ $isSelected ? 'ring-2 ring-inset ring-aksentra-600 bg-aksentra-50/30' : '' }}"
                    >
                        <div class="flex items-center justify-between w-full">
                            <span class="inline-flex h-6 w-6 items-center justify-center rounded-full text-xs font-semibold {{ $cell['is_today'] ? 'bg-aksentra-900 text-white' : '' }}">
                                {{ $cell['day'] }}
                            </span>
                            @if ($cell['items']->count() > 0)
                                <span class="text-[10px] font-semibold text-slate-400">{{ $cell['items']->count() }}</span>
                            @endif
                        </div>

                        <div class="mt-1 space-y-1 w-full">
                            @foreach ($cell['items']->take(2) as $ev)
                                @php
                                    $pillColor = match($ev->category) {
                                        'ujian' => 'bg-aksentra-100 text-aksentra-800',
                                        'libur' => 'bg-rose-100 text-rose-800',
                                        'akademik' => 'bg-teal-100 text-teal-800',
                                        default => 'bg-sky-100 text-sky-800',
                                    };
                                @endphp
                                <div class="truncate rounded px-1.5 py-0.5 text-[10px] font-medium {{ $pillColor }}">
                                    {{ $ev->title }}
                                </div>
                            @endforeach
                        </div>
                    </button>
                @endforeach
            </div>
        </div>

        {{-- Selected Day & Monthly Agenda Panel --}}
        <div class="lg:col-span-4 space-y-4">
            <div class="rounded-2xl border border-slate-200/80 bg-white p-5 shadow-2xs space-y-3">
                <div class="border-b border-slate-100 pb-3">
                    <div class="text-xs font-medium text-slate-500">Agenda Tanggal Terpilih</div>
                    <div class="text-base font-semibold text-slate-900">{{ \Carbon\Carbon::parse($selectedDate)->translatedFormat('d F Y') }}</div>
                </div>

                @forelse ($selectedDayItems as $item)
                    <div class="rounded-xl border border-slate-200/80 p-3.5 space-y-1.5">
                        <div class="flex items-start justify-between gap-2">
                            @php
                                $catType = match($item->category) {
                                    'ujian' => 'primary',
                                    'libur' => 'danger',
                                    'akademik' => 'success',
                                    default => 'info',
                                };
                            @endphp
                            <x-status-badge :type="$catType" :label="ucfirst($item->category)" />
                            @if ($canManage && ! $item->is_exam && $item->id)
                                <div class="flex gap-2 text-[11px]">
                                    <button type="button" wire:click="openEdit({{ $item->id }})" class="text-aksentra-600 hover:underline cursor-pointer">Edit</button>
                                    <button type="button" x-on:click="window.aksentraConfirmDelete(async () => { await $wire.confirmDelete({{ $item->id }}); await $wire.delete(); }, 'Hapus Agenda Kalender?')" class="text-rose-600 hover:underline cursor-pointer">Hapus</button>
                                </div>
                            @endif
                        </div>
                        <div class="text-sm font-semibold text-slate-900">{{ $item->title }}</div>
                        @if ($item->location)
                            <div class="text-xs text-slate-500">Lokasi / Mapel: {{ $item->location }}</div>
                        @endif
                        @if ($item->description)
                            <p class="text-xs text-slate-600">{{ $item->description }}</p>
                        @endif
                    </div>
                @empty
                    <p class="text-xs text-slate-400 py-4 text-center">Tidak ada agenda pada tanggal ini.</p>
                @endforelse
            </div>
        </div>
    </div>

    {{-- Form Modal --}}
    <x-modal :show="$showFormModal" :title="$editingId ? 'Edit Agenda Kalender' : 'Tambah Agenda Kalender'" max-width="lg">
        <form wire:submit="save" id="calendar-form" class="grid grid-cols-1 sm:grid-cols-2 gap-4">
            <div class="sm:col-span-2">
                <label class="block text-xs font-medium text-slate-700 mb-1">Judul Agenda *</label>
                <input type="text" wire:model="title" class="w-full rounded-xl border border-slate-200 px-3 py-2 text-sm">
                @error('title') <p class="mt-1 text-xs text-rose-600">{{ $message }}</p> @enderror
            </div>
            <div>
                <label class="block text-xs font-medium text-slate-700 mb-1">Kategori *</label>
                <select wire:model="category" class="w-full rounded-xl border border-slate-200 px-3 py-2 text-sm">
                    <option value="kegiatan">Kegiatan</option>
                    <option value="ujian">Ujian</option>
                    <option value="libur">Hari Libur</option>
                    <option value="akademik">Akademik</option>
                </select>
            </div>
            <div>
                <label class="block text-xs font-medium text-slate-700 mb-1">Lokasi</label>
                <input type="text" wire:model="location" class="w-full rounded-xl border border-slate-200 px-3 py-2 text-sm">
            </div>
            <div>
                <label class="block text-xs font-medium text-slate-700 mb-1">Tanggal Mulai *</label>
                <input type="date" wire:model="start_date" class="w-full rounded-xl border border-slate-200 px-3 py-2 text-sm">
            </div>
            <div>
                <label class="block text-xs font-medium text-slate-700 mb-1">Tanggal Selesai *</label>
                <input type="date" wire:model="end_date" class="w-full rounded-xl border border-slate-200 px-3 py-2 text-sm">
                @error('end_date') <p class="mt-1 text-xs text-rose-600">{{ $message }}</p> @enderror
            </div>
            <div class="sm:col-span-2">
                <label class="block text-xs font-medium text-slate-700 mb-1">Deskripsi</label>
                <textarea wire:model="description" rows="2" class="w-full rounded-xl border border-slate-200 px-3 py-2 text-sm"></textarea>
            </div>
        </form>
        <x-slot:footer>
            <button type="button" wire:click="closeModals" class="rounded-xl border border-slate-200 bg-white px-4 py-2 text-xs font-semibold text-slate-700 cursor-pointer">Batal</button>
            <button type="submit" form="calendar-form" class="rounded-xl bg-aksentra-900 px-4 py-2 text-xs font-semibold text-white cursor-pointer">Simpan Agenda</button>
        </x-slot:footer>
    </x-modal>

    <x-modal :show="$showDeleteModal" title="Hapus Agenda" max-width="md">
        <p class="text-sm text-slate-600">Apakah Anda yakin ingin menghapus agenda kalender ini?</p>
        <x-slot:footer>
            <button type="button" wire:click="closeModals" class="rounded-xl border border-slate-200 bg-white px-4 py-2 text-xs font-semibold text-slate-700 cursor-pointer">Batal</button>
            <button type="button" wire:click="delete" class="rounded-xl bg-rose-600 px-4 py-2 text-xs font-semibold text-white cursor-pointer">Hapus</button>
        </x-slot:footer>
    </x-modal>
</div>
