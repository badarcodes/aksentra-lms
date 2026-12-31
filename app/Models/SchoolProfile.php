<?php

namespace App\Models;

use App\Models\Concerns\RecordsActivity;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Schema;

#[Fillable([
    'school_name',
    'short_name',
    'level',
    'npsn',
    'accreditation',
    'tagline',
    'logo_path',
    'address',
    'city',
    'province',
    'postal_code',
    'phone',
    'email',
    'website',
    'principal_name',
    'principal_nip',
])]
class SchoolProfile extends Model
{
    use RecordsActivity;

    public const CACHE_KEY = 'aksentra_school_profile';

    protected static function booted(): void
    {
        static::saved(fn () => Cache::forget(self::CACHE_KEY));
        static::deleted(fn () => Cache::forget(self::CACHE_KEY));
    }

    /**
     * Retrieve the active school profile (cached as plain array for Laravel 13 safe unserialization).
     */
    public static function current(): self
    {
        if (! Schema::hasTable('school_profiles')) {
            return new self(self::defaults());
        }

        $cached = Cache::get(self::CACHE_KEY);

        if (is_array($cached) && isset($cached['id'])) {
            $model = new self;
            $model->setRawAttributes($cached, true);
            $model->exists = true;

            return $model;
        }

        if ($cached !== null) {
            Cache::forget(self::CACHE_KEY);
        }

        $profile = self::query()->first() ?? self::query()->create(self::defaults());
        Cache::put(self::CACHE_KEY, $profile->getAttributes(), now()->addHours(6));

        return $profile;
    }

    /**
     * @return array<string, mixed>
     */
    public static function defaults(): array
    {
        return [
            'school_name' => 'SMA Negeri 1 Aksentra',
            'short_name' => 'AKSENTRA',
            'level' => 'SMA',
            'npsn' => '20219876',
            'accreditation' => 'A (Unggul)',
            'tagline' => 'Sistem Manajemen Akademik & Pembelajaran Sekolah',
            'address' => 'Jl. Pendidikan Raya No. 10, Kecamatan Merdeka',
            'city' => 'Bandung',
            'province' => 'Jawa Barat',
            'postal_code' => '40115',
            'phone' => '(022) 4231234',
            'email' => 'info@aksentra.sch.id',
            'website' => 'https://aksentra.sch.id',
            'principal_name' => 'Drs. Ahmad Fauzi, M.M',
            'principal_nip' => '196804151994031005',
        ];
    }

    public function logoUrl(): ?string
    {
        if (! $this->logo_path) {
            return null;
        }

        return route('school.logo', ['v' => $this->updated_at?->timestamp ?? 1]);
    }

    public function fullAddress(): string
    {
        return collect([
            $this->address,
            $this->city,
            $this->province,
            $this->postal_code,
        ])->filter()->implode(', ');
    }
}
