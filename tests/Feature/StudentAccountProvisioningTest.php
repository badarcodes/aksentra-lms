<?php

namespace Tests\Feature;

use App\Livewire\Academic\StudentsManager;
use App\Livewire\Account\PasswordSettings;
use App\Livewire\Auth\LoginForm;
use App\Models\Role;
use App\Models\Student;
use App\Models\User;
use App\Services\StudentAccountService;
use Database\Seeders\AcademicMasterSeeder;
use Database\Seeders\LmsSeeder;
use Database\Seeders\RolePermissionSeeder;
use Database\Seeders\UserSeeder;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Livewire\Livewire;
use Tests\TestCase;

class StudentAccountProvisioningTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed([
            RolePermissionSeeder::class,
            UserSeeder::class,
            AcademicMasterSeeder::class,
            LmsSeeder::class,
        ]);
    }

    public function test_every_seeded_student_has_its_own_unique_student_account(): void
    {
        $students = Student::query()->with('user.roles')->get();
        $this->assertGreaterThan(0, $students->count());

        $userIds = [];
        foreach ($students as $student) {
            $this->assertNotNull($student->user_id, "Siswa {$student->full_name} harus memiliki user_id.");
            $this->assertNotNull($student->user);
            $this->assertSame($student->nis, $student->user->username);
            $this->assertTrue(Hash::check('123456', $student->user->password));
            $this->assertTrue($student->user->hasRole(Role::STUDENT));
            $this->assertNotContains($student->user_id, $userIds, 'Setiap siswa harus memiliki akun unik tersendiri.');
            $userIds[] = $student->user_id;
        }
    }

    public function test_student_can_login_with_nis_123456_and_change_own_password(): void
    {
        $student = Student::query()->where('nis', '20260002')->with('user')->firstOrFail();

        // Login using NIS + default password 123456
        Livewire::test(LoginForm::class)
            ->set('login', '20260002')
            ->set('password', '123456')
            ->call('authenticate')
            ->assertRedirect(route('dashboard'));

        $this->assertAuthenticatedAs($student->user);

        // Student changes their own password
        $this->actingAs($student->user)
            ->get(route('account.password'))
            ->assertOk();

        Livewire::actingAs($student->user)
            ->test(PasswordSettings::class)
            ->set('current_password', '123456')
            ->set('password', 'sandiSiswaBaru99')
            ->set('password_confirmation', 'sandiSiswaBaru99')
            ->call('updatePassword')
            ->assertHasNoErrors();

        $this->assertTrue(Hash::check('sandiSiswaBaru99', $student->user->fresh()->password));
    }

    public function test_super_admin_creates_student_with_dedicated_account_automatically(): void
    {
        $superAdmin = User::query()->where('email', 'admin@aksentra.sch.id')->firstOrFail();

        Livewire::actingAs($superAdmin)
            ->test(StudentsManager::class)
            ->call('openCreate')
            ->set('nis', '20268888')
            ->set('nisn', '0088776655')
            ->set('full_name', 'Raka Wijaya')
            ->set('gender', 'L')
            ->set('email', 'raka.wijaya@siswa.aksentra.sch.id')
            ->set('create_account_on_store', true)
            ->set('account_username', 'raka2026')
            ->set('account_password', 'rahasia123')
            ->call('save')
            ->assertHasNoErrors();

        $student = Student::query()->where('nis', '20268888')->with('user')->firstOrFail();
        $this->assertNotNull($student->user);
        $this->assertSame('raka2026', $student->user->username);
        $this->assertSame('raka.wijaya@siswa.aksentra.sch.id', $student->user->email);
        $this->assertTrue($student->user->hasRole(Role::STUDENT));
        $this->assertTrue(Hash::check('rahasia123', $student->user->password));
    }

    public function test_super_admin_can_reset_password_and_toggle_student_account(): void
    {
        $superAdmin = User::query()->where('email', 'admin@aksentra.sch.id')->firstOrFail();
        $student = Student::query()->where('nis', '20260002')->with('user')->firstOrFail();

        Livewire::actingAs($superAdmin)
            ->test(StudentsManager::class)
            ->call('openAccountModal', $student->id)
            ->set('account_password', 'sandibaru123')
            ->call('provisionAccount')
            ->assertHasNoErrors();

        $this->assertTrue(Hash::check('sandibaru123', $student->user->fresh()->password));

        // Reset back to default 123456
        Livewire::actingAs($superAdmin)
            ->test(StudentsManager::class)
            ->call('resetToDefaultPassword', $student->id);

        $this->assertTrue(Hash::check('123456', $student->user->fresh()->password));

        Livewire::actingAs($superAdmin)
            ->test(StudentsManager::class)
            ->call('toggleStudentAccountActive', $student->id);

        $this->assertFalse($student->user->fresh()->is_active);
    }

    public function test_non_super_admin_cannot_create_or_manage_student_accounts(): void
    {
        $academicAdmin = User::query()->where('email', 'akademik@aksentra.sch.id')->firstOrFail();
        $student = Student::query()->create([
            'nis' => '20267777',
            'nisn' => '0077665544',
            'full_name' => 'Siswa Tanpa Akun',
            'gender' => 'P',
            'status' => 'aktif',
        ]);

        // Livewire actions forbidden for Admin Akademik
        Livewire::actingAs($academicAdmin)
            ->test(StudentsManager::class)
            ->call('openAccountModal', $student->id)
            ->assertForbidden();

        Livewire::actingAs($academicAdmin)
            ->test(StudentsManager::class)
            ->call('provisionAllMissingAccounts')
            ->assertForbidden();

        // Service directly also enforces Super Admin authorization
        $this->expectException(AuthorizationException::class);
        app(StudentAccountService::class)->provisionForStudent($student, $academicAdmin);
    }
}
