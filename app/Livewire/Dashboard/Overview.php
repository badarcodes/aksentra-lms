<?php

namespace App\Livewire\Dashboard;

use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;
use Livewire\Component;

class Overview extends Component
{
    public ?int $selectedRoleId = null;

    public function mount(): void
    {
        $user = Auth::user();
        $this->selectedRoleId = $user?->primaryRole()?->id
            ?? Role::query()->orderBy('id')->value('id');
    }

    public function selectRole(int $roleId): void
    {
        $this->selectedRoleId = $roleId;
    }

    public function render(): View
    {
        $user = Auth::user();
        $user?->loadMissing('roles.permissions');

        $roles = Role::query()
            ->withCount(['users', 'permissions'])
            ->with('permissions:id,name,slug,module')
            ->orderBy('id')
            ->get();

        $selectedRole = $roles->firstWhere('id', $this->selectedRoleId) ?? $roles->first();

        $stats = [
            'total_users' => User::query()->count(),
            'active_users' => User::query()->where('is_active', true)->count(),
            'total_roles' => $roles->count(),
            'total_permissions' => Permission::query()->count(),
        ];

        $recentUsers = User::query()
            ->with('roles:id,name,slug')
            ->latest('last_login_at')
            ->latest('id')
            ->limit(5)
            ->get();

        return view('livewire.dashboard.overview', [
            'user' => $user,
            'roles' => $roles,
            'selectedRole' => $selectedRole,
            'stats' => $stats,
            'recentUsers' => $recentUsers,
        ]);
    }
}
