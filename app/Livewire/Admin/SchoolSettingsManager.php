<?php

namespace App\Livewire\Admin;

use App\Models\SchoolProfile;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\WithFileUploads;

#[Layout('layouts.app')]
#[Title('Identitas Sekolah')]
class SchoolSettingsManager extends Component
{
    use WithFileUploads;

    public string $school_name = '';

    public string $short_name = '';

    public string $level = 'SMA';

    public string $npsn = '';

    public string $accreditation = '';

    public string $tagline = '';

    public string $address = '';

    public string $city = '';

    public string $province = '';

    public string $postal_code = '';

    public string $phone = '';

    public string $email = '';

    public string $website = '';

    public string $principal_name = '';

    public string $principal_nip = '';

    public $logo = null;

    public function mount(): void
    {
        abort_unless(Auth::user()?->isSuperAdmin(), 403, 'Hanya Super Admin yang dapat mengubah identitas sekolah.');

        $profile = SchoolProfile::current();
        $this->school_name = $profile->school_name;
        $this->short_name = $profile->short_name;
        $this->level = $profile->level;
        $this->npsn = (string) $profile->npsn;
        $this->accreditation = (string) $profile->accreditation;
        $this->tagline = (string) $profile->tagline;
        $this->address = (string) $profile->address;
        $this->city = (string) $profile->city;
        $this->province = (string) $profile->province;
        $this->postal_code = (string) $profile->postal_code;
        $this->phone = (string) $profile->phone;
        $this->email = (string) $profile->email;
        $this->website = (string) $profile->website;
        $this->principal_name = (string) $profile->principal_name;
        $this->principal_nip = (string) $profile->principal_nip;
    }

    public function save(): void
    {
        abort_unless(Auth::user()?->isSuperAdmin(), 403, 'Hanya Super Admin yang dapat mengubah identitas sekolah.');

        $validated = $this->validate([
            'school_name' => ['required', 'string', 'max:180'],
            'short_name' => ['required', 'string', 'max:60'],
            'level' => ['required', Rule::in(['SD', 'SMP', 'SMA', 'SMK'])],
            'npsn' => ['nullable', 'string', 'max:30'],
            'accreditation' => ['nullable', 'string', 'max:30'],
            'tagline' => ['nullable', 'string', 'max:200'],
            'address' => ['nullable', 'string', 'max:500'],
            'city' => ['nullable', 'string', 'max:100'],
            'province' => ['nullable', 'string', 'max:100'],
            'postal_code' => ['nullable', 'string', 'max:15'],
            'phone' => ['nullable', 'string', 'max:40'],
            'email' => ['nullable', 'email', 'max:150'],
            'website' => ['nullable', 'url', 'max:150'],
            'principal_name' => ['nullable', 'string', 'max:150'],
            'principal_nip' => ['nullable', 'string', 'max:50'],
            'logo' => ['nullable', 'file', 'mimes:png,jpg,jpeg,webp,svg', 'max:2048'],
        ], [
            'logo.mimes' => 'Format logo harus PNG, JPG, WEBP, atau SVG.',
            'logo.max' => 'Ukuran berkas logo maksimal 2 MB.',
        ]);

        $profile = SchoolProfile::query()->first() ?? SchoolProfile::query()->create(SchoolProfile::defaults());
        unset($validated['logo']);

        $payload = collect($validated)->map(fn ($v) => $v === '' ? null : $v)->all();

        if ($this->logo) {
            if ($profile->logo_path) {
                Storage::disk('public')->delete($profile->logo_path);
            }
            $payload['logo_path'] = $this->logo->store('school', 'public');
            $this->logo = null;
        }

        $profile->update($payload);
        Cache::forget(SchoolProfile::CACHE_KEY);

        $this->dispatch('swal:popup',
            icon: 'success',
            title: 'Identitas Sekolah Diperbarui!',
            text: 'Logo dan identitas sekolah berhasil disimpan. Halaman akan dimuat ulang otomatis.',
            reload: true,
        );
    }

    public function removeLogo(): void
    {
        abort_unless(Auth::user()?->isSuperAdmin(), 403);

        $profile = SchoolProfile::query()->first();
        if ($profile?->logo_path) {
            Storage::disk('public')->delete($profile->logo_path);
            $profile->update(['logo_path' => null]);
            Cache::forget(SchoolProfile::CACHE_KEY);
        }

        $this->logo = null;
        $this->dispatch('swal:popup',
            icon: 'success',
            title: 'Logo Direset!',
            text: 'Logo sekolah dikembalikan ke logo bawaan AKSENTRA. Halaman akan dimuat ulang.',
            reload: true,
        );
    }

    public function render(): View
    {
        return view('livewire.admin.school-settings-manager', [
            'profile' => SchoolProfile::current(),
        ]);
    }
}
