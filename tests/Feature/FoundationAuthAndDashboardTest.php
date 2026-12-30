<?php

namespace Tests\Feature;

use App\Livewire\Auth\LoginForm;
use App\Livewire\Dashboard\Overview;
use App\Models\Role;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Database\Seeders\UserSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Gate;
use Livewire\Livewire;
use Tests\TestCase;

class FoundationAuthAndDashboardTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed([
            RolePermissionSeeder::class,
            UserSeeder::class,
        ]);
    }

    public function test_login_page_renders_aksentra_branding_and_livewire_form(): void
    {
        $response = $this->get(route('login'));

        $response->assertOk();
        $response->assertSee('AKSENTRA');
        $response->assertSeeLivewire(LoginForm::class);
    }

    public function test_guest_cannot_access_dashboard(): void
    {
        $response = $this->get(route('dashboard'));

        $response->assertRedirect(route('login'));
    }

    public function test_user_can_login_with_email_and_see_dashboard(): void
    {
        $admin = User::query()->where('email', 'admin@aksentra.ac.id')->firstOrFail();

        Livewire::test(LoginForm::class)
            ->set('login', 'admin@aksentra.ac.id')
            ->set('password', 'password')
            ->call('authenticate')
            ->assertRedirect(route('dashboard'));

        $this->assertAuthenticatedAs($admin);
        $this->assertNotNull($admin->fresh()->last_login_at);

        $dashboard = $this->actingAs($admin)->get(route('dashboard'));
        $dashboard->assertOk();
        $dashboard->assertSee('AKSENTRA');
        $dashboard->assertSee('Selamat datang, '.$admin->name);
        $dashboard->assertSeeLivewire(Overview::class);
    }

    public function test_user_can_login_with_username(): void
    {
        $student = User::query()->where('username', 'mahasiswa')->firstOrFail();

        Livewire::test(LoginForm::class)
            ->set('login', 'mahasiswa')
            ->set('password', 'password')
            ->call('authenticate')
            ->assertRedirect(route('dashboard'));

        $this->assertAuthenticatedAs($student);
    }

    public function test_inactive_user_cannot_login(): void
    {
        $student = User::query()->where('email', 'mahasiswa@aksentra.ac.id')->firstOrFail();
        $student->update(['is_active' => false]);

        Livewire::test(LoginForm::class)
            ->set('login', 'mahasiswa@aksentra.ac.id')
            ->set('password', 'password')
            ->call('authenticate')
            ->assertHasErrors(['login']);

        $this->assertGuest();
    }

    public function test_rbac_roles_and_permissions_work_with_gate(): void
    {
        $superAdmin = User::query()->where('email', 'admin@aksentra.ac.id')->firstOrFail();
        $student = User::query()->where('email', 'mahasiswa@aksentra.ac.id')->firstOrFail();

        $this->assertTrue($superAdmin->hasRole(Role::SUPER_ADMIN));
        $this->assertTrue($superAdmin->hasPermission('settings.manage'));
        $this->assertTrue(Gate::forUser($superAdmin)->allows('settings.manage'));

        $this->assertTrue($student->hasRole(Role::STUDENT));
        $this->assertTrue($student->hasPermission('dashboard.view'));
        $this->assertTrue($student->hasPermission('assignments.submit'));
        $this->assertFalse($student->hasPermission('settings.manage'));
        $this->assertFalse(Gate::forUser($student)->allows('settings.manage'));
    }

    public function test_authenticated_user_can_logout(): void
    {
        $admin = User::query()->where('email', 'admin@aksentra.ac.id')->firstOrFail();

        $response = $this->actingAs($admin)->post(route('logout'));

        $response->assertRedirect(route('login'));
        $this->assertGuest();
    }
}
