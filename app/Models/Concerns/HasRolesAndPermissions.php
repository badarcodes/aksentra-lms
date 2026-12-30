<?php

namespace App\Models\Concerns;

use App\Models\Permission;
use App\Models\Role;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Support\Collection;

trait HasRolesAndPermissions
{
    public function roles(): BelongsToMany
    {
        return $this->belongsToMany(Role::class)->withTimestamps();
    }

    public function primaryRole(): ?Role
    {
        return $this->roles->first();
    }

    public function isSuperAdmin(): bool
    {
        return $this->hasRole(Role::SUPER_ADMIN);
    }

    public function hasRole(string|Role $role): bool
    {
        $slug = $role instanceof Role ? $role->slug : $role;

        return $this->roles->contains('slug', $slug);
    }

    /**
     * @param  array<int, string|Role>  $roles
     */
    public function hasAnyRole(array $roles): bool
    {
        foreach ($roles as $role) {
            if ($this->hasRole($role)) {
                return true;
            }
        }

        return false;
    }

    public function hasPermission(string $permissionSlug): bool
    {
        if ($this->isSuperAdmin()) {
            return true;
        }

        return $this->allPermissions()->contains('slug', $permissionSlug);
    }

    /**
     * @param  array<int, string>  $permissionSlugs
     */
    public function hasAnyPermission(array $permissionSlugs): bool
    {
        if ($this->isSuperAdmin()) {
            return true;
        }

        $userPermissions = $this->allPermissions()->pluck('slug');

        return collect($permissionSlugs)->contains(
            fn (string $slug): bool => $userPermissions->contains($slug)
        );
    }

    /**
     * @return Collection<int, Permission>
     */
    public function allPermissions(): Collection
    {
        if ($this->isSuperAdmin()) {
            return Permission::query()->orderBy('module')->orderBy('name')->get();
        }

        $this->loadMissing('roles.permissions');

        return $this->roles
            ->flatMap(fn (Role $role) => $role->permissions)
            ->unique('id')
            ->values();
    }

    public function assignRole(string|Role $role): void
    {
        $roleModel = $role instanceof Role
            ? $role
            : Role::query()->where('slug', $role)->firstOrFail();

        $this->roles()->syncWithoutDetaching([$roleModel->id]);
        $this->unsetRelation('roles');
    }

    /**
     * @param  array<int, string|Role>  $roles
     */
    public function syncRoles(array $roles): void
    {
        $ids = collect($roles)->map(function (string|Role $role): int {
            if ($role instanceof Role) {
                return $role->id;
            }

            return Role::query()->where('slug', $role)->firstOrFail()->id;
        })->all();

        $this->roles()->sync($ids);
        $this->unsetRelation('roles');
    }
}
