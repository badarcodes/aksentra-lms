<div class="max-w-xl space-y-5">
    <div>
        <h2 class="text-lg font-semibold text-slate-900">Pengaturan Kata Sandi Akun</h2>
        <p class="text-xs text-slate-500">Perbarui kata sandi akun Anda secara berkala untuk menjaga keamanan akses AKSENTRA.</p>
    </div>

    <x-flash-banner />

    <div class="rounded-2xl border border-slate-200/80 bg-white p-6 shadow-2xs space-y-5">
        <div class="rounded-xl bg-slate-50 p-4 border border-slate-100 text-xs space-y-1">
            <div class="font-semibold text-slate-900">{{ $user?->name }}</div>
            <div class="text-slate-500">
                Username / NIS: <strong class="text-slate-700">{{ $user?->username ?: '—' }}</strong>
                &middot; Email: <strong class="text-slate-700">{{ $user?->email }}</strong>
            </div>
        </div>

        <form wire:submit="updatePassword" class="space-y-4">
            <div>
                <label class="block text-xs font-medium text-slate-700 mb-1">Kata Sandi Saat Ini *</label>
                <input
                    type="password"
                    wire:model="current_password"
                    autocomplete="current-password"
                    placeholder="Masukkan kata sandi saat ini"
                    class="w-full rounded-xl border border-slate-200 px-3.5 py-2 text-sm focus:border-aksentra-500 focus:outline-none focus:ring-2 focus:ring-aksentra-500/20"
                >
                @error('current_password') <p class="mt-1 text-xs text-rose-600">{{ $message }}</p> @enderror
            </div>

            <div>
                <label class="block text-xs font-medium text-slate-700 mb-1">Kata Sandi Baru *</label>
                <input
                    type="password"
                    wire:model="password"
                    autocomplete="new-password"
                    placeholder="Minimal 6 karakter"
                    class="w-full rounded-xl border border-slate-200 px-3.5 py-2 text-sm focus:border-aksentra-500 focus:outline-none focus:ring-2 focus:ring-aksentra-500/20"
                >
                @error('password') <p class="mt-1 text-xs text-rose-600">{{ $message }}</p> @enderror
            </div>

            <div>
                <label class="block text-xs font-medium text-slate-700 mb-1">Konfirmasi Kata Sandi Baru *</label>
                <input
                    type="password"
                    wire:model="password_confirmation"
                    autocomplete="new-password"
                    placeholder="Ulangi kata sandi baru"
                    class="w-full rounded-xl border border-slate-200 px-3.5 py-2 text-sm focus:border-aksentra-500 focus:outline-none focus:ring-2 focus:ring-aksentra-500/20"
                >
            </div>

            <div class="pt-2 flex justify-end">
                <button
                    type="submit"
                    class="rounded-xl bg-aksentra-900 px-5 py-2.5 text-xs font-semibold text-white hover:bg-aksentra-800 transition cursor-pointer"
                >
                    Simpan Kata Sandi Baru
                </button>
            </div>
        </form>
    </div>
</div>
