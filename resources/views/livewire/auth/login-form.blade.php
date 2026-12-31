<div>
    <form wire:submit="authenticate" class="space-y-5" novalidate>
        {{-- Email / Username --}}
        <div>
            <label for="login" class="block text-sm font-medium text-slate-700 mb-1.5">
                Email, Username, atau NIS
            </label>
            <div class="relative">
                <div class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-3.5 text-slate-400">
                    <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke-width="1.75" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M15.75 6a3.75 3.75 0 1 1-7.5 0 3.75 3.75 0 0 1 7.5 0ZM4.501 20.118a7.5 7.5 0 0 1 14.998 0A17.933 17.933 0 0 1 12 21.75c-2.676 0-5.216-.584-7.499-1.632Z" />
                    </svg>
                </div>
                <input
                    id="login"
                    type="text"
                    wire:model.blur="login"
                    autocomplete="username"
                    autofocus
                    placeholder="nama@aksentra.sch.id, username, atau NIS siswa"
                    class="block w-full rounded-xl border bg-white py-2.5 pl-10 pr-3.5 text-sm text-slate-900 placeholder:text-slate-400 shadow-xs transition focus:outline-none focus:ring-2 {{ $errors->has('login') ? 'border-rose-300 focus:border-rose-500 focus:ring-rose-500/20' : 'border-slate-200 focus:border-aksentra-500 focus:ring-aksentra-500/20' }}"
                >
            </div>
            @error('login')
                <p class="mt-1.5 text-xs font-medium text-rose-600">{{ $message }}</p>
            @enderror
        </div>

        {{-- Password --}}
        <div>
            <div class="flex items-center justify-between mb-1.5">
                <label for="password" class="block text-sm font-medium text-slate-700">
                    Kata Sandi
                </label>
            </div>
            <div class="relative">
                <div class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-3.5 text-slate-400">
                    <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke-width="1.75" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M16.5 10.5V6.75a4.5 4.5 0 1 0-9 0v3.75m-.75 11.25h10.5a2.25 2.25 0 0 0 2.25-2.25v-6.75a2.25 2.25 0 0 0-2.25-2.25H6.75a2.25 2.25 0 0 0-2.25 2.25v6.75a2.25 2.25 0 0 0 2.25 2.25Z" />
                    </svg>
                </div>
                <input
                    id="password"
                    type="{{ $showPassword ? 'text' : 'password' }}"
                    wire:model="password"
                    autocomplete="current-password"
                    placeholder="Masukkan kata sandi"
                    class="block w-full rounded-xl border bg-white py-2.5 pl-10 pr-11 text-sm text-slate-900 placeholder:text-slate-400 shadow-xs transition focus:outline-none focus:ring-2 {{ $errors->has('password') ? 'border-rose-300 focus:border-rose-500 focus:ring-rose-500/20' : 'border-slate-200 focus:border-aksentra-500 focus:ring-aksentra-500/20' }}"
                >
                <button
                    type="button"
                    wire:click="$toggle('showPassword')"
                    class="absolute inset-y-0 right-0 flex items-center pr-3.5 text-slate-400 hover:text-slate-600 transition cursor-pointer"
                    aria-label="Tampilkan atau sembunyikan kata sandi"
                >
                    @if ($showPassword)
                        <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke-width="1.75" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M3.98 8.223A10.477 10.477 0 0 0 1.934 12C3.226 16.338 7.244 19.5 12 19.5c.993 0 1.953-.138 2.863-.395M6.228 6.228A10.451 10.451 0 0 1 12 4.5c4.756 0 8.773 3.162 10.065 7.498a10.522 10.522 0 0 1-4.293 5.774M6.228 6.228 3 3m3.228 3.228 3.65 3.65m7.894 7.894L21 21m-3.228-3.228-3.65-3.65m0 0a3 3 0 1 0-4.243-4.243m4.242 4.242L9.88 9.88" />
                        </svg>
                    @else
                        <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke-width="1.75" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M2.036 12.322a1.012 1.012 0 0 1 0-.639C3.423 7.51 7.36 4.5 12 4.5c4.638 0 8.573 3.007 9.963 7.178.07.207.07.431 0 .639C20.577 16.49 16.64 19.5 12 19.5c-4.638 0-8.573-3.007-9.963-7.178Z" />
                            <path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 1 1-6 0 3 3 0 0 1 6 0Z" />
                        </svg>
                    @endif
                </button>
            </div>
            @error('password')
                <p class="mt-1.5 text-xs font-medium text-rose-600">{{ $message }}</p>
            @enderror
        </div>

        {{-- Remember Me --}}
        <div class="flex items-center justify-between">
            <label class="inline-flex items-center gap-2 text-sm text-slate-600 cursor-pointer select-none">
                <input
                    type="checkbox"
                    wire:model="remember"
                    class="h-4 w-4 rounded border-slate-300 text-aksentra-600 focus:ring-aksentra-500/30"
                >
                <span>Ingat sesi saya</span>
            </label>
            <span class="text-xs text-slate-400">
                TA {{ config('aksentra.academic_year') }}
            </span>
        </div>

        {{-- Submit Button --}}
        <button
            type="submit"
            wire:loading.attr="disabled"
            class="w-full inline-flex items-center justify-center gap-2 rounded-xl bg-aksentra-900 px-4 py-2.5 text-sm font-semibold text-white shadow-sm hover:bg-aksentra-800 focus:outline-none focus:ring-2 focus:ring-aksentra-500 focus:ring-offset-2 disabled:opacity-60 transition cursor-pointer"
        >
            <svg wire:loading wire:target="authenticate" class="h-4 w-4 animate-spin text-white" fill="none" viewBox="0 0 24 24">
                <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4z"></path>
            </svg>
            <span wire:loading.remove wire:target="authenticate">Masuk ke {{ \App\Models\SchoolProfile::current()->short_name ?: 'AKSENTRA' }}</span>
            <span wire:loading wire:target="authenticate">Memverifikasi...</span>
        </button>
    </form>

    @if (app()->isLocal())
        <div class="mt-6 pt-5 border-t border-slate-100">
            <p class="text-[11px] font-semibold uppercase tracking-wider text-slate-400 mb-2.5">
                Akun Uji Cepat (Lingkungan Lokal)
            </p>
            <div class="grid grid-cols-2 gap-2">
                @foreach ([
                    ['label' => 'Administrator', 'login' => 'admin@aksentra.sch.id', 'pass' => 'password'],
                    ['label' => 'Kepala Sekolah', 'login' => 'kepsek@aksentra.sch.id', 'pass' => 'password'],
                    ['label' => 'Guru', 'login' => 'guru@aksentra.sch.id', 'pass' => 'password'],
                    ['label' => 'Siswa (NIS)', 'login' => '20260001', 'pass' => '123456'],
                    ['label' => 'Orang Tua', 'login' => 'orangtua@aksentra.sch.id', 'pass' => 'password'],
                    ['label' => 'Admin Akademik', 'login' => 'akademik@aksentra.sch.id', 'pass' => 'password'],
                ] as $demo)
                    <button
                        type="button"
                        wire:click="fillDemoAccount('{{ $demo['login'] }}', '{{ $demo['pass'] }}')"
                        class="text-left rounded-lg border border-slate-200 bg-slate-50/70 px-2.5 py-2 hover:border-aksentra-200 hover:bg-aksentra-50/50 transition cursor-pointer"
                    >
                        <div class="text-xs font-semibold text-slate-700">{{ $demo['label'] }}</div>
                        <div class="text-[11px] text-slate-500 truncate">{{ $demo['login'] }}</div>
                    </button>
                @endforeach
            </div>
        </div>
    @endif
</div>
