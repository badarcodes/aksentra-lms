<div class="space-y-6">
    <x-flash-banner />

    {{-- New Discussion Topic Form --}}
    <div class="rounded-2xl border border-slate-200/80 bg-white p-5 shadow-2xs">
        <h3 class="text-sm font-semibold text-slate-900 mb-3">Mulai Topik Diskusi Baru</h3>
        <form wire:submit="createDiscussion" class="space-y-3">
            <div>
                <input type="text" wire:model="title" placeholder="Judul topik diskusi..." class="w-full rounded-xl border border-slate-200 px-3.5 py-2 text-sm">
                @error('title') <p class="mt-1 text-xs text-rose-600">{{ $message }}</p> @enderror
            </div>
            <div>
                <textarea wire:model="body" rows="2" placeholder="Tulis pertanyaan, pengumuman, atau bahan diskusi untuk kelas ini..." class="w-full rounded-xl border border-slate-200 px-3.5 py-2 text-sm"></textarea>
                @error('body') <p class="mt-1 text-xs text-rose-600">{{ $message }}</p> @enderror
            </div>
            <div class="flex justify-end">
                <button type="submit" class="rounded-xl bg-aksentra-900 px-4 py-2 text-xs font-semibold text-white hover:bg-aksentra-800 cursor-pointer">
                    Publikasikan Diskusi
                </button>
            </div>
        </form>
    </div>

    {{-- Discussion Threads --}}
    <div class="space-y-4">
        @forelse ($discussions as $discussion)
            <div class="rounded-2xl border border-slate-200/80 bg-white p-5 shadow-2xs space-y-4">
                <div class="flex items-start justify-between gap-3">
                    <div class="space-y-1">
                        <div class="flex flex-wrap items-center gap-2">
                            @if ($discussion->is_pinned)
                                <x-status-badge type="primary" label="Disematkan" />
                            @endif
                            <span class="text-xs font-semibold text-slate-800">{{ $discussion->author?->name }}</span>
                            <span class="text-[11px] text-slate-400">&middot; {{ $discussion->created_at->diffForHumans() }}</span>
                        </div>
                        <h4 class="text-base font-semibold text-slate-900">{{ $discussion->title }}</h4>
                        <p class="text-sm text-slate-600">{{ $discussion->body }}</p>
                    </div>

                    @if ($canManage || $discussion->user_id === auth()->id())
                        <div class="flex items-center gap-1.5 shrink-0">
                            @if ($canManage)
                                <button type="button" wire:click="togglePin({{ $discussion->id }})" class="rounded-lg border border-slate-200 px-2.5 py-1 text-xs text-slate-600 hover:bg-slate-50 cursor-pointer">
                                    {{ $discussion->is_pinned ? 'Lepas Sematan' : 'Sematkan' }}
                                </button>
                            @endif
                            <button type="button" x-on:click="window.aksentraConfirmDelete(() => $wire.deleteDiscussion({{ $discussion->id }}), 'Hapus Topik Diskusi?', 'Seluruh balasan dalam topik ini akan ikut terhapus.')" class="rounded-lg border border-rose-200 px-2.5 py-1 text-xs text-rose-600 hover:bg-rose-50 cursor-pointer">
                                Hapus
                            </button>
                        </div>
                    @endif
                </div>

                {{-- Replies --}}
                <div class="pl-4 border-l-2 border-slate-100 space-y-2.5">
                    @foreach ($discussion->replies as $reply)
                        <div class="rounded-xl bg-slate-50 px-3.5 py-2.5 text-xs">
                            <div class="flex items-center justify-between gap-2">
                                <span class="font-semibold text-slate-800">{{ $reply->author?->name }}</span>
                                <span class="text-[10px] text-slate-400">{{ $reply->created_at->diffForHumans() }}</span>
                            </div>
                            <p class="mt-1 text-slate-600">{{ $reply->body }}</p>
                        </div>
                    @endforeach

                    <form wire:submit="addReply({{ $discussion->id }})" class="flex gap-2 pt-1">
                        <input type="text" wire:model="replyInputs.{{ $discussion->id }}" placeholder="Tulis balasan diskusi..." class="flex-1 rounded-xl border border-slate-200 px-3 py-1.5 text-xs">
                        <button type="submit" class="rounded-xl bg-slate-800 px-3.5 py-1.5 text-xs font-semibold text-white cursor-pointer">Balas</button>
                    </form>
                </div>
            </div>
        @empty
            <div class="rounded-2xl border border-dashed border-slate-300 bg-white p-10 text-center text-sm text-slate-500">
                Belum ada topik diskusi. Mulai diskusi pertama di atas.
            </div>
        @endforelse
    </div>
</div>
