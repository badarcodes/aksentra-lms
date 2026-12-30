<div class="space-y-5">
    <div>
        <h2 class="text-lg font-semibold text-slate-900">Log Aktivitas &amp; Riwayat Perubahan Data</h2>
        <p class="text-xs text-slate-500">Audit trail otomatis untuk login, perubahan data akademik, penilaian, rapor, dan ekspor laporan.</p>
    </div>

    <div class="rounded-2xl border border-slate-200/80 bg-white p-4 shadow-2xs">
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3">
            <input type="text" wire:model.live.debounce.300ms="search" placeholder="Cari pengguna atau deskripsi aktivitas..." class="rounded-xl border border-slate-200 px-3.5 py-2 text-sm">
            <select wire:model.live="moduleFilter" class="rounded-xl border border-slate-200 px-3 py-2 text-sm text-slate-700">
                <option value="">Semua Modul</option>
                @foreach ($modules as $mod) <option value="{{ $mod }}">{{ $mod }}</option> @endforeach
            </select>
            <select wire:model.live="actionFilter" class="rounded-xl border border-slate-200 px-3 py-2 text-sm text-slate-700">
                <option value="">Semua Aksi</option>
                @foreach ($actions as $act) <option value="{{ $act }}">{{ strtoupper($act) }}</option> @endforeach
            </select>
            <input type="date" wire:model.live="dateFilter" class="rounded-xl border border-slate-200 px-3 py-2 text-sm">
        </div>
    </div>

    <div class="rounded-2xl border border-slate-200/80 bg-white shadow-2xs overflow-hidden">
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-slate-200 text-sm">
                <thead class="bg-slate-50/80 text-left text-xs font-semibold uppercase tracking-wider text-slate-500">
                    <tr>
                        <th class="px-5 py-3.5">Waktu</th>
                        <th class="px-5 py-3.5">Pengguna</th>
                        <th class="px-5 py-3.5">Modul &amp; Aksi</th>
                        <th class="px-5 py-3.5">Deskripsi</th>
                        <th class="px-5 py-3.5 text-right">Detail</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 text-xs">
                    @forelse ($logs as $log)
                        @php
                            $actionType = match($log->action) {
                                'created', 'login' => 'success',
                                'updated' => 'info',
                                'deleted' => 'danger',
                                default => 'primary',
                            };
                        @endphp
                        <tr class="hover:bg-slate-50/60">
                            <td class="px-5 py-3.5 whitespace-nowrap text-slate-500 tabular-nums">
                                {{ $log->created_at?->format('d M Y H:i:s') }}
                            </td>
                            <td class="px-5 py-3.5">
                                <div class="font-semibold text-slate-900">{{ $log->user?->name ?? 'Sistem' }}</div>
                                <div class="text-[11px] text-slate-400">{{ $log->ip_address ?: '—' }}</div>
                            </td>
                            <td class="px-5 py-3.5 whitespace-nowrap">
                                <x-status-badge :type="$actionType" :label="strtoupper($log->action)" />
                                <span class="ml-1 font-medium text-slate-700">{{ $log->module }}</span>
                            </td>
                            <td class="px-5 py-3.5 text-slate-700">{{ $log->description }}</td>
                            <td class="px-5 py-3.5 text-right whitespace-nowrap">
                                @if ($log->old_values || $log->new_values)
                                    <button type="button" wire:click="inspectLog({{ $log->id }})" class="rounded-lg border border-slate-200 px-2.5 py-1 font-medium text-aksentra-700 hover:bg-aksentra-50 cursor-pointer">
                                        Riwayat Data
                                    </button>
                                @else
                                    <span class="text-slate-300">—</span>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="px-5 py-10 text-center text-sm text-slate-500">Belum ada catatan aktivitas.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="border-t border-slate-100 px-5 py-3">{{ $logs->links() }}</div>
    </div>

    <x-modal :show="$showDiffModal && $selectedLog" title="Riwayat Perubahan Data" max-width="2xl">
        @if ($selectedLog)
            <div class="space-y-4 text-xs">
                <div class="rounded-xl bg-slate-50 p-3.5 border border-slate-100">
                    <div class="font-semibold text-slate-900">{{ $selectedLog->description }}</div>
                    <div class="text-slate-500 mt-0.5">Oleh {{ $selectedLog->user?->name ?? 'Sistem' }} &middot; {{ $selectedLog->created_at?->format('d M Y H:i:s') }}</div>
                </div>
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    <div class="rounded-xl border border-slate-200 p-3">
                        <div class="font-semibold text-rose-700 mb-2">Nilai Sebelumnya</div>
                        <pre class="overflow-x-auto whitespace-pre-wrap text-[11px] text-slate-700">{{ $selectedLog->old_values ? json_encode($selectedLog->old_values, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE) : '—' }}</pre>
                    </div>
                    <div class="rounded-xl border border-slate-200 p-3">
                        <div class="font-semibold text-emerald-700 mb-2">Nilai Sesudahnya</div>
                        <pre class="overflow-x-auto whitespace-pre-wrap text-[11px] text-slate-700">{{ $selectedLog->new_values ? json_encode($selectedLog->new_values, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE) : '—' }}</pre>
                    </div>
                </div>
            </div>
        @endif
        <x-slot:footer>
            <button type="button" wire:click="closeModals" class="rounded-xl bg-aksentra-900 px-4 py-2 text-xs font-semibold text-white cursor-pointer">Tutup</button>
        </x-slot:footer>
    </x-modal>
</div>
