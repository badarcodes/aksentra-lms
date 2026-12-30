<div class="relative" x-data="{ open: false }" @click.outside="open = false">
    <button
        type="button"
        @click="open = !open"
        class="relative inline-flex items-center justify-center rounded-xl border border-slate-200/90 bg-white p-2 text-slate-600 hover:bg-slate-50 hover:text-slate-900 transition cursor-pointer"
        aria-label="Notifikasi LMS"
    >
        <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke-width="1.75" stroke="currentColor">
            <path stroke-linecap="round" stroke-linejoin="round" d="M14.857 17.082a23.848 23.848 0 0 0 5.454-1.31A8.967 8.967 0 0 1 18 9.75V9A6 6 0 0 0 6 9v.75a8.967 8.967 0 0 1-2.312 6.022c1.733.64 3.56 1.085 5.455 1.31m5.714 0a24.255 24.255 0 0 1-5.714 0m5.714 0a3 3 0 1 1-5.714 0" />
        </svg>
        @if ($unreadCount > 0)
            <span class="absolute -top-1 -right-1 flex h-4 min-w-[16px] items-center justify-center rounded-full bg-rose-600 px-1 text-[10px] font-bold text-white">
                {{ $unreadCount > 9 ? '9+' : $unreadCount }}
            </span>
        @endif
    </button>

    <div
        x-show="open"
        x-cloak
        x-transition:enter="transition ease-out duration-120"
        x-transition:enter-start="opacity-0 scale-95"
        x-transition:enter-end="opacity-100 scale-100"
        class="absolute right-0 mt-2 w-80 sm:w-96 origin-top-right rounded-2xl bg-white shadow-lg ring-1 ring-slate-200 overflow-hidden z-50"
    >
        <div class="flex items-center justify-between border-b border-slate-100 px-4 py-3">
            <div>
                <div class="text-sm font-semibold text-slate-900">Notifikasi LMS</div>
                <div class="text-[11px] text-slate-500">{{ $unreadCount }} belum dibaca</div>
            </div>
            @if ($unreadCount > 0)
                <button
                    type="button"
                    wire:click="markAllAsRead"
                    class="text-xs font-medium text-aksentra-600 hover:text-aksentra-700 cursor-pointer"
                >
                    Tandai semua dibaca
                </button>
            @endif
        </div>

        <div class="max-h-80 overflow-y-auto divide-y divide-slate-100">
            @forelse ($notifications as $item)
                <button
                    type="button"
                    wire:click="markAsRead({{ $item->id }})"
                    class="w-full text-left px-4 py-3 hover:bg-slate-50 transition cursor-pointer {{ $item->read_at ? 'bg-white' : 'bg-aksentra-50/40' }}"
                >
                    <div class="flex items-start justify-between gap-2">
                        <div class="text-xs font-semibold text-slate-900">{{ $item->title }}</div>
                        @if (! $item->read_at)
                            <span class="mt-1 h-2 w-2 rounded-full bg-aksentra-600 shrink-0"></span>
                        @endif
                    </div>
                    <p class="mt-0.5 text-xs text-slate-600 line-clamp-2">{{ $item->message }}</p>
                    <div class="mt-1 text-[10px] text-slate-400">{{ $item->created_at->diffForHumans() }}</div>
                </button>
            @empty
                <div class="px-4 py-8 text-center text-xs text-slate-400">
                    Belum ada notifikasi materi atau tugas.
                </div>
            @endforelse
        </div>
    </div>
</div>
