<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

#[Fillable(['name', 'slug', 'description', 'is_system'])]
class Role extends Model
{
    use HasFactory;

    public const SUPER_ADMIN = 'super-admin';

    public const ACADEMIC_ADMIN = 'academic-admin';

    public const PRINCIPAL = 'principal';

    public const INSTRUCTOR = 'instructor';

    public const STUDENT = 'student';

    public const PARENT = 'parent';

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'is_system' => 'boolean',
        ];
    }

    public function users(): BelongsToMany
    {
        return $this->belongsToMany(User::class)->withTimestamps();
    }

    public function permissions(): BelongsToMany
    {
        return $this->belongsToMany(Permission::class)->withTimestamps();
    }

    public function hasPermission(string $permissionSlug): bool
    {
        if ($this->slug === self::SUPER_ADMIN) {
            return true;
        }

        return $this->permissions->contains('slug', $permissionSlug);
    }

    /**
     * @param  array<int, int|string|Permission>  $permissions
     */
    public function syncPermissionsBySlug(array $permissions): void
    {
        $ids = Permission::query()
            ->whereIn('slug', $permissions)
            ->pluck('id')
            ->all();

        $this->permissions()->sync($ids);
    }
}
