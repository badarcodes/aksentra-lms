<div class="space-y-6">
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
        <div>
            <h2 class="text-lg font-semibold text-slate-900">Identitas &amp; Profil Sekolah</h2>
            <p class="text-xs text-slate-500">Atur logo, nama sekolah, jenjang (SD/SMP/SMA/SMK), alamat, kontak, dan kepala sekolah. Perubahan otomatis diterapkan di sidebar, halaman login, dan kop rapor PDF.</p>
        </div>
        <x-status-badge type="primary" label="Khusus Super Admin" />
    </div>

    <x-flash-banner />

    <form wire:submit="save" class="grid grid-cols-1 lg:grid-cols-12 gap-6">
        {{-- Left: Logo & Live Preview --}}
        <div class="lg:col-span-4 space-y-5">
            <div class="rounded-2xl border border-slate-200/80 bg-white p-6 shadow-2xs space-y-4">
                <div>
                    <h3 class="text-sm font-semibold text-slate-900">Logo Sekolah</h3>
                    <p class="text-xs text-slate-500 mt-0.5">Format PNG, JPG, WEBP, atau SVG (maks. 2 MB).</p>
                </div>

                <div class="flex flex-col items-center justify-center rounded-2xl border border-dashed border-slate-200 bg-slate-50/70 p-6 text-center">
                    @if ($logo && method_exists($logo, 'temporaryUrl') && str_starts_with((string) $logo->getMimeType(), 'image/'))
                        <img src="{{ $logo->temporaryUrl() }}" alt="Pratinjau Logo" class="h-24 w-24 rounded-2xl object-contain bg-white p-2 shadow-xs ring-1 ring-slate-200">
                    @elseif ($profile->logoUrl())
                        <img src="{{ $profile->logoUrl() }}" alt="Logo {{ $profile->school_name }}" class="h-24 w-24 rounded-2xl object-contain bg-white p-2 shadow-xs ring-1 ring-slate-200">
                    @else
                        <div class="h-24 w-24 rounded-2xl bg-aksentra-900 p-3 flex items-center justify-center shadow-xs">
                            <svg viewBox="0 0 40 40" fill="none" class="h-full w-full">
                                <path d="M20 6L32 31H26.4L23.9 25.4H16.1L13.6 31H8L20 6Z" fill="#FFFFFF"/>
                                <path d="M20 14.8L17.7 20.6H22.3L20 14.8Z" fill="#0F172A"/>
                                <circle cx="20" cy="28.2" r="2.3" fill="#38BDF8"/>
                            </svg>
                        </div>
                    @endif

                    <div class="mt-4 w-full">
                        <label class="inline-flex items-center justify-center rounded-xl border border-slate-200 bg-white px-4 py-2 text-xs font-semibold text-slate-700 hover:bg-slate-50 transition cursor-pointer">
                            <span>Pilih Berkas Logo</span>
                            <input type="file" wire:model="logo" accept=".png,.jpg,.jpeg,.webp,.svg" class="sr-only">
                        </label>
                        <div wire:loading wire:target="logo" class="mt-1.5 text-xs text-aksentra-600">Mengunggah pratinjau logo...</div>
                        @error('logo') <p class="mt-1.5 text-xs text-rose-600">{{ $message }}</p> @enderror
                    </div>

                    @if ($profile->logo_path)
                        <button type="button" wire:click="removeLogo" class="mt-3 text-xs font-medium text-rose-600 hover:underline cursor-pointer">
                            Hapus Logo Kustom
                        </button>
                    @endif
                </div>

                {{-- Mini Kop Preview --}}
                <div class="rounded-xl bg-aksentra-900 text-white p-4 space-y-1">
                    <div class="text-[10px] uppercase tracking-wider text-sky-300">Pratinjau Identitas</div>
                    <div class="text-sm font-semibold truncate">{{ $school_name ?: 'Nama Sekolah' }}</div>
                    <div class="text-xs text-slate-300">Jenjang {{ $level }} @if($npsn) &middot; NPSN {{ $npsn }} @endif</div>
                    <div class="text-[11px] text-slate-400 truncate">{{ $city ?: 'Kota' }} @if($province), {{ $province }} @endif</div>
                </div>
            </div>
        </div>

        {{-- Right: School Details Form --}}
        <div class="lg:col-span-8 space-y-5">
            <div class="rounded-2xl border border-slate-200/80 bg-white p-6 shadow-2xs space-y-5">
                <div>
                    <h3 class="text-xs font-semibold uppercase tracking-wider text-aksentra-700 mb-3">Informasi Utama Sekolah</h3>
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div class="sm:col-span-2">
                            <label class="block text-xs font-medium text-slate-700 mb-1">Nama Resmi Sekolah *</label>
                            <input type="text" wire:model.live="school_name" placeholder="cth. SMA Negeri 1 Merdeka" class="w-full rounded-xl border border-slate-200 px-3.5 py-2 text-sm">
                            @error('school_name') <p class="mt-1 text-xs text-rose-600">{{ $message }}</p> @enderror
                        </div>
                        <div>
                            <label class="block text-xs font-medium text-slate-700 mb-1">Nama Singkat / Brand Sidebar *</label>
                            <input type="text" wire:model.live="short_name" placeholder="cth. SMAN 1 / AKSENTRA" class="w-full rounded-xl border border-slate-200 px-3.5 py-2 text-sm">
                            @error('short_name') <p class="mt-1 text-xs text-rose-600">{{ $message }}</p> @enderror
                        </div>
                        <div>
                            <label class="block text-xs font-medium text-slate-700 mb-1">Jenjang Pendidikan *</label>
                            <select wire:model.live="level" class="w-full rounded-xl border border-slate-200 px-3.5 py-2 text-sm">
                                <option value="SD">SD (Sekolah Dasar)</option>
                                <option value="SMP">SMP (Sekolah Menengah Pertama)</option>
                                <option value="SMA">SMA (Sekolah Menengah Atas)</option>
                                <option value="SMK">SMK (Sekolah Menengah Kejuruan)</option>
                            </select>
                        </div>
                        <div>
                            <label class="block text-xs font-medium text-slate-700 mb-1">NPSN</label>
                            <input type="text" wire:model.live="npsn" placeholder="Nomor Pokok Sekolah Nasional" class="w-full rounded-xl border border-slate-200 px-3.5 py-2 text-sm">
                        </div>
                        <div>
                            <label class="block text-xs font-medium text-slate-700 mb-1">Akreditasi</label>
                            <input type="text" wire:model="accreditation" placeholder="cth. A (Unggul)" class="w-full rounded-xl border border-slate-200 px-3.5 py-2 text-sm">
                        </div>
                        <div class="sm:col-span-2">
                            <label class="block text-xs font-medium text-slate-700 mb-1">Tagline / Moto Sekolah</label>
                            <input type="text" wire:model="tagline" placeholder="cth. Cerdas, Berkarakter, dan Berprestasi" class="w-full rounded-xl border border-slate-200 px-3.5 py-2 text-sm">
                        </div>
                    </div>
                </div>

                <div class="pt-4 border-t border-slate-100">
                    <h3 class="text-xs font-semibold uppercase tracking-wider text-aksentra-700 mb-3">Alamat &amp; Kontak Sekolah</h3>
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div class="sm:col-span-2">
                            <label class="block text-xs font-medium text-slate-700 mb-1">Alamat Lengkap Sekolah</label>
                            <textarea wire:model="address" rows="2" class="w-full rounded-xl border border-slate-200 px-3.5 py-2 text-sm"></textarea>
                        </div>
                        <div>
                            <label class="block text-xs font-medium text-slate-700 mb-1">Kota / Kabupaten</label>
                            <input type="text" wire:model.live="city" class="w-full rounded-xl border border-slate-200 px-3.5 py-2 text-sm">
                        </div>
                        <div>
                            <label class="block text-xs font-medium text-slate-700 mb-1">Provinsi</label>
                            <input type="text" wire:model.live="province" class="w-full rounded-xl border border-slate-200 px-3.5 py-2 text-sm">
                        </div>
                        <div>
                            <label class="block text-xs font-medium text-slate-700 mb-1">Kode Pos</label>
                            <input type="text" wire:model="postal_code" class="w-full rounded-xl border border-slate-200 px-3.5 py-2 text-sm">
                        </div>
                        <div>
                            <label class="block text-xs font-medium text-slate-700 mb-1">No. Telepon Sekolah</label>
                            <input type="text" wire:model="phone" class="w-full rounded-xl border border-slate-200 px-3.5 py-2 text-sm">
                        </div>
                        <div>
                            <label class="block text-xs font-medium text-slate-700 mb-1">Email Resmi Sekolah</label>
                            <input type="email" wire:model="email" class="w-full rounded-xl border border-slate-200 px-3.5 py-2 text-sm">
                            @error('email') <p class="mt-1 text-xs text-rose-600">{{ $message }}</p> @enderror
                        </div>
                        <div>
                            <label class="block text-xs font-medium text-slate-700 mb-1">Website Sekolah</label>
                            <input type="url" wire:model="website" placeholder="https://sekolah.sch.id" class="w-full rounded-xl border border-slate-200 px-3.5 py-2 text-sm">
                            @error('website') <p class="mt-1 text-xs text-rose-600">{{ $message }}</p> @enderror
                        </div>
                    </div>
                </div>

                <div class="pt-4 border-t border-slate-100">
                    <h3 class="text-xs font-semibold uppercase tracking-wider text-aksentra-700 mb-3">Pimpinan Sekolah (Untuk Rapor &amp; Dokumen Resmi)</h3>
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div>
                            <label class="block text-xs font-medium text-slate-700 mb-1">Nama Kepala Sekolah</label>
                            <input type="text" wire:model="principal_name" class="w-full rounded-xl border border-slate-200 px-3.5 py-2 text-sm">
                        </div>
                        <div>
                            <label class="block text-xs font-medium text-slate-700 mb-1">NIP Kepala Sekolah</label>
                            <input type="text" wire:model="principal_nip" class="w-full rounded-xl border border-slate-200 px-3.5 py-2 text-sm">
                        </div>
                    </div>
                </div>

                <div class="pt-4 border-t border-slate-100 flex justify-end">
                    <button type="submit" wire:loading.attr="disabled" class="rounded-xl bg-aksentra-900 px-5 py-2.5 text-xs font-semibold text-white hover:bg-aksentra-800 disabled:opacity-60 transition cursor-pointer">
                        <span wire:loading.remove wire:target="save">Simpan Identitas Sekolah</span>
                        <span wire:loading wire:target="save">Menyimpan...</span>
                    </button>
                </div>
            </div>
        </div>
    </form>
</div>
