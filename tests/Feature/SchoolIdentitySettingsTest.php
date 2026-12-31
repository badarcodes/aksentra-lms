<?php

namespace Tests\Feature;

use App\Livewire\Admin\SchoolSettingsManager;
use App\Models\SchoolProfile;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Database\Seeders\UserSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\TestCase;

class SchoolIdentitySettingsTest extends TestCase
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

    public function test_super_admin_can_update_school_identity_and_logo(): void
    {
        Storage::fake('public');
        $superAdmin = User::query()->where('email', 'admin@aksentra.ac.id')->firstOrFail();

        $this->actingAs($superAdmin)
            ->get(route('admin.school-settings'))
            ->assertOk()
            ->assertSee('Identitas & Profil Sekolah');

        $logo = UploadedFile::fake()->createWithContent(
            'logo-smp.png',
            (string) base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mNk+A8AAQUBAScY42YAAAAASUVORK5CYII=')
        );

        Livewire::actingAs($superAdmin)
            ->test(SchoolSettingsManager::class)
            ->set('school_name', 'SMP Negeri 3 Nusantara')
            ->set('short_name', 'SMPN 3')
            ->set('level', 'SMP')
            ->set('npsn', '20299988')
            ->set('address', 'Jl. Pelajar No. 7')
            ->set('city', 'Yogyakarta')
            ->set('principal_name', 'Dra. Sri Wahyuni, M.Pd')
            ->set('logo', $logo)
            ->call('save')
            ->assertHasNoErrors();

        $profile = SchoolProfile::current();
        $this->assertSame('SMP Negeri 3 Nusantara', $profile->school_name);
        $this->assertSame('SMP', $profile->level);
        $this->assertNotNull($profile->logo_path);
        Storage::disk('public')->assertExists($profile->logo_path);

        // Public logo endpoint serves uploaded logo
        $this->get(route('school.logo'))->assertOk();

        // Updated school identity appears on login page for guests
        auth()->logout();
        $this->get(route('login'))
            ->assertOk()
            ->assertSee('SMP Negeri 3 Nusantara')
            ->assertSee('Jenjang SMP');
    }

    public function test_non_super_admin_cannot_access_school_identity_settings(): void
    {
        foreach (['kepsek@aksentra.ac.id', 'dosen@aksentra.ac.id', 'mahasiswa@aksentra.ac.id'] as $email) {
            $user = User::query()->where('email', $email)->firstOrFail();

            $this->actingAs($user)
                ->get(route('admin.school-settings'))
                ->assertForbidden();
        }
    }
}
