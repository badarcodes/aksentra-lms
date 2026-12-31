<div
    wire:poll.15s="autoSave"
    x-data="{
        seconds: {{ $remainingSeconds }},
        init() {
            const timer = setInterval(() => {
                if (this.seconds > 0) {
                    this.seconds--;
                } else {
                    clearInterval(timer);
                    $wire.submitExam();
                }
            }, 1000);
        },
        formatted() {
            const h = Math.floor(this.seconds / 3600);
            const m = Math.floor((this.seconds % 3600) / 60);
            const s = this.seconds % 60;
            const pad = (n) => String(n).padStart(2, '0');
            return h > 0 ? `${pad(h)}:${pad(m)}:${pad(s)}` : `${pad(m)}:${pad(s)}`;
        }
    }"
    class="space-y-5"
>
    {{-- Top Exam Header & Live Timer --}}
    <div class="rounded-2xl bg-aksentra-900 text-white p-5 shadow-sm flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <div class="text-xs text-sky-300 font-medium">{{ $exam->subject?->name }} &middot; {{ $exam->classroom?->name }}</div>
            <h2 class="text-lg font-semibold">{{ $exam->title }}</h2>
            <div class="mt-1 text-xs text-slate-300">
                @if ($lastSavedAt)
                    <span class="text-emerald-300">✓ Tersimpan otomatis pukul {{ $lastSavedAt }}</span>
                @else
                    <span>Penyimpanan otomatis aktif setiap 15 detik</span>
                @endif
            </div>
        </div>

        <div class="flex items-center gap-3">
            <div class="rounded-xl bg-white/10 px-4 py-2.5 text-center ring-1 ring-white/15">
                <div class="text-[10px] uppercase tracking-wider text-slate-300">Sisa Waktu</div>
                <div class="text-xl font-bold tabular-nums" :class="seconds < 300 ? 'text-rose-300' : 'text-white'" x-text="formatted()"></div>
            </div>
            <button
                type="button"
                @click="window.aksentraConfirmAction(() => $wire.submitExam(), { icon: 'question', title: 'Kumpulkan Jawaban Ujian?', text: 'Setelah dikumpulkan, jawaban tidak dapat diubah lagi. Pilihan ganda akan langsung dinilai otomatis.', confirmButtonText: 'Ya, Kumpulkan', confirmButtonColor: '#059669' })"
                class="rounded-xl bg-emerald-500 px-4 py-2.5 text-xs font-semibold text-white hover:bg-emerald-600 cursor-pointer"
            >
                Kumpulkan Ujian
            </button>
        </div>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-12 gap-5">
        {{-- Question Card --}}
        <div class="lg:col-span-8 rounded-2xl border border-slate-200/80 bg-white p-6 shadow-2xs space-y-5">
            @if ($currentQuestion)
                <div class="flex items-center justify-between border-b border-slate-100 pb-3">
                    <div class="flex items-center gap-2">
                        <span class="text-sm font-semibold text-slate-900">Soal {{ $currentIndex + 1 }} dari {{ $orderedQuestions->count() }}</span>
                        <x-status-badge :type="$currentQuestion->type === 'multiple_choice' ? 'primary' : 'info'" :label="$currentQuestion->type === 'multiple_choice' ? 'Pilihan Ganda' : 'Esai'" />
                    </div>
                    <span class="text-xs font-medium text-slate-500">{{ $currentQuestion->points }} poin</span>
                </div>

                <div class="text-sm sm:text-base leading-relaxed text-slate-900">
                    {{ $currentQuestion->question_text }}
                </div>

                @if ($currentQuestion->type === 'multiple_choice')
                    <div class="space-y-2.5">
                        @foreach ($currentOptions as $opt)
                            @php
                                $isPicked = ($selectedOptions[$currentQuestion->id] ?? null) === $opt['key'];
                            @endphp
                            <button
                                type="button"
                                wire:click="selectOption({{ $currentQuestion->id }}, '{{ $opt['key'] }}')"
                                class="w-full text-left rounded-xl border px-4 py-3 text-sm transition flex items-start gap-3 cursor-pointer {{ $isPicked ? 'border-aksentra-600 bg-aksentra-50 text-aksentra-900 ring-1 ring-aksentra-500/30' : 'border-slate-200 bg-white hover:bg-slate-50 text-slate-700' }}"
                            >
                                <span class="h-6 w-6 rounded-lg text-xs font-bold flex items-center justify-center shrink-0 {{ $isPicked ? 'bg-aksentra-600 text-white' : 'bg-slate-100 text-slate-600' }}">
                                    {{ $opt['key'] }}
                                </span>
                                <span>{{ $opt['text'] }}</span>
                            </button>
                        @endforeach
                    </div>
                @else
                    <div>
                        <label class="block text-xs font-medium text-slate-600 mb-1.5">Jawaban Esai Anda</label>
                        <textarea
                            wire:model.blur="essayAnswers.{{ $currentQuestion->id }}"
                            wire:change="autoSave"
                            rows="6"
                            placeholder="Tulis jawaban uraian Anda secara lengkap di sini..."
                            class="w-full rounded-xl border border-slate-200 px-4 py-3 text-sm focus:border-aksentra-500 focus:outline-none focus:ring-2 focus:ring-aksentra-500/20"
                        ></textarea>
                    </div>
                @endif

                <div class="flex items-center justify-between pt-4 border-t border-slate-100">
                    <button
                        type="button"
                        wire:click="goToQuestion({{ $currentIndex - 1 }})"
                        @disabled($currentIndex === 0)
                        class="rounded-xl border border-slate-200 px-4 py-2 text-xs font-semibold text-slate-700 hover:bg-slate-50 disabled:opacity-40 cursor-pointer"
                    >
                        &larr; Sebelumnya
                    </button>

                    @if ($currentIndex < $orderedQuestions->count() - 1)
                        <button
                            type="button"
                            wire:click="goToQuestion({{ $currentIndex + 1 }})"
                            class="rounded-xl bg-aksentra-900 px-4 py-2 text-xs font-semibold text-white hover:bg-aksentra-800 cursor-pointer"
                        >
                            Selanjutnya &rarr;
                        </button>
                    @else
                        <button
                            type="button"
                            @click="window.aksentraConfirmAction(() => $wire.submitExam(), { icon: 'question', title: 'Kumpulkan Jawaban Ujian?', text: 'Setelah dikumpulkan, jawaban tidak dapat diubah lagi. Pilihan ganda akan langsung dinilai otomatis.', confirmButtonText: 'Ya, Kumpulkan', confirmButtonColor: '#059669' })"
                            class="rounded-xl bg-emerald-600 px-4 py-2 text-xs font-semibold text-white hover:bg-emerald-700 cursor-pointer"
                        >
                            Selesai &amp; Kumpulkan
                        </button>
                    @endif
                </div>
            @endif
        </div>

        {{-- Question Navigator --}}
        <div class="lg:col-span-4 rounded-2xl border border-slate-200/80 bg-white p-5 shadow-2xs space-y-4 h-fit">
            <h3 class="text-sm font-semibold text-slate-900">Navigasi Soal</h3>
            <div class="grid grid-cols-5 gap-2">
                @foreach ($orderedQuestions as $idx => $q)
                    @php
                        $answered = ! empty($selectedOptions[$q->id]) || ! empty(trim((string) ($essayAnswers[$q->id] ?? '')));
                        $isCurrent = $idx === $currentIndex;
                    @endphp
                    <button
                        type="button"
                        wire:click="goToQuestion({{ $idx }})"
                        class="h-10 rounded-xl text-xs font-semibold border transition cursor-pointer {{ $isCurrent ? 'border-aksentra-600 bg-aksentra-600 text-white' : ($answered ? 'border-emerald-200 bg-emerald-50 text-emerald-700' : 'border-slate-200 bg-white text-slate-600 hover:bg-slate-50') }}"
                    >
                        {{ $idx + 1 }}
                    </button>
                @endforeach
            </div>
            <div class="flex items-center gap-4 text-[11px] text-slate-500 pt-2 border-t border-slate-100">
                <span class="inline-flex items-center gap-1.5"><span class="h-3 w-3 rounded bg-emerald-100 border border-emerald-300"></span> Dijawab</span>
                <span class="inline-flex items-center gap-1.5"><span class="h-3 w-3 rounded bg-white border border-slate-300"></span> Belum</span>
            </div>
        </div>
    </div>

    <x-modal :show="$showSubmitConfirm" title="Kumpulkan Jawaban Ujian?" max-width="md" close-action="$set('showSubmitConfirm', false)">
        <p class="text-sm text-slate-600">Setelah dikumpulkan, jawaban tidak dapat diubah lagi. Soal pilihan ganda akan langsung dinilai secara otomatis.</p>
        <x-slot:footer>
            <button type="button" wire:click="$set('showSubmitConfirm', false)" class="rounded-xl border border-slate-200 bg-white px-4 py-2 text-xs font-semibold text-slate-700 cursor-pointer">Periksa Lagi</button>
            <button type="button" wire:click="submitExam" class="rounded-xl bg-emerald-600 px-4 py-2 text-xs font-semibold text-white hover:bg-emerald-700 cursor-pointer">Ya, Kumpulkan</button>
        </x-slot:footer>
    </x-modal>
</div>
