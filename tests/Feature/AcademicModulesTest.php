<?php

namespace Tests\Feature;

use App\Livewire\Academic\AcademicHistoriesManager;
use App\Livewire\Academic\AcademicYearsManager;
use App\Livewire\Academic\ClassroomsManager;
use App\Livewire\Academic\CurriculaManager;
use App\Livewire\Academic\HomeroomAssignmentsManager;
use App\Livewire\Academic\StaffManager;
use App\Livewire\Academic\StudentEnrollmentsManager;
use App\Livewire\Academic\StudentsManager;
use App\Livewire\Academic\SubjectsManager;
use App\Livewire\Academic\TeachingAssignmentsManager;
use App\Models\AcademicYear;
use App\Models\Classroom;
use App\Models\Semester;
use App\Models\Staff;
use App\Models\Student;
use App\Models\Subject;
use App\Models\User;
use Database\Seeders\AcademicMasterSeeder;
use Database\Seeders\RolePermissionSeeder;
use Database\Seeders\UserSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class AcademicModulesTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed([
            RolePermissionSeeder::class,
            UserSeeder::class,
            AcademicMasterSeeder::class,
        ]);

        $this->admin = User::query()->where('email', 'admin@aksentra.sch.id')->firstOrFail();
    }

    public function test_all_ten_academic_module_routes_are_accessible(): void
    {
        $routes = [
            'academic.students',
            'academic.staff',
            'academic.classrooms',
            'academic.subjects',
            'academic.academic-years',
            'academic.curricula',
            'academic.enrollments',
            'academic.teaching-assignments',
            'academic.homeroom-assignments',
            'academic.academic-histories',
        ];

        foreach ($routes as $routeName) {
            $this->actingAs($this->admin)
                ->get(route($routeName))
                ->assertOk();
        }
    }

    public function test_students_crud_and_duplicate_nis_nisn_prevention(): void
    {
        $this->actingAs($this->admin);

        // Create new student
        Livewire::test(StudentsManager::class)
            ->call('openCreate')
            ->set('nis', '20269999')
            ->set('nisn', '0099887766')
            ->set('full_name', 'Bintang Mahendra')
            ->set('gender', 'L')
            ->set('father_name', 'Hendra Mahendra')
            ->call('save')
            ->assertHasNoErrors();

        $student = Student::query()->where('nis', '20269999')->firstOrFail();
        $this->assertSame('Bintang Mahendra', $student->full_name);

        // Duplicate NIS & NISN rejected
        Livewire::test(StudentsManager::class)
            ->call('openCreate')
            ->set('nis', '20269999')
            ->set('nisn', '0099887766')
            ->set('full_name', 'Duplikat Siswa')
            ->set('gender', 'P')
            ->call('save')
            ->assertHasErrors(['nis', 'nisn']);

        // Edit & Delete
        Livewire::test(StudentsManager::class)
            ->call('openEdit', $student->id)
            ->set('full_name', 'Bintang Mahendra Updated')
            ->call('save')
            ->assertHasNoErrors();

        $this->assertSame('Bintang Mahendra Updated', $student->fresh()->full_name);

        Livewire::test(StudentsManager::class)
            ->call('confirmDelete', $student->id)
            ->call('delete');

        $this->assertDatabaseMissing('students', ['id' => $student->id]);
    }

    public function test_staff_and_subject_and_curriculum_duplicate_prevention(): void
    {
        $this->actingAs($this->admin);

        // Duplicate employee_number
        Livewire::test(StaffManager::class)
            ->call('openCreate')
            ->set('employee_number', '198405122010011001')
            ->set('full_name', 'Duplikat Guru')
            ->set('gender', 'L')
            ->call('save')
            ->assertHasErrors(['employee_number']);

        // Duplicate subject code
        Livewire::test(SubjectsManager::class)
            ->call('openCreate')
            ->set('code', 'MTK-10')
            ->set('name', 'Matematika Tambahan')
            ->call('save')
            ->assertHasErrors(['code']);

        // Create curriculum with synced subjects
        $subjectId = Subject::query()->firstOrFail()->id;
        Livewire::test(CurriculaManager::class)
            ->call('openCreate')
            ->set('code', 'KM-2027')
            ->set('name', 'Kurikulum Merdeka 2027')
            ->set('implementation_year', 2027)
            ->set('selectedSubjects', [(string) $subjectId])
            ->call('save')
            ->assertHasNoErrors();

        $this->assertDatabaseHas('curricula', ['code' => 'KM-2027']);
    }

    public function test_academic_year_semester_and_classroom_duplicate_prevention(): void
    {
        $this->actingAs($this->admin);

        $activeYear = AcademicYear::query()->where('is_active', true)->firstOrFail();

        // Duplicate semester type in same academic year
        Livewire::test(AcademicYearsManager::class)
            ->call('openCreateSemester')
            ->set('semester_academic_year_id', (string) $activeYear->id)
            ->set('semester_name', 'Semester Ganjil Duplikat')
            ->set('semester_type', 'ganjil')
            ->set('semester_start_date', '2026-07-13')
            ->set('semester_end_date', '2026-12-19')
            ->call('saveSemester')
            ->assertHasErrors(['semester_type']);

        // Duplicate classroom code in same academic year
        Livewire::test(ClassroomsManager::class)
            ->call('openCreate')
            ->set('academic_year_id', (string) $activeYear->id)
            ->set('code', 'X-A-26')
            ->set('name', 'X IPA Baru')
            ->set('grade_level', 'X')
            ->call('save')
            ->assertHasErrors(['code']);
    }

    public function test_enrollment_teaching_homeroom_and_history_duplicate_prevention(): void
    {
        $this->actingAs($this->admin);

        $activeYear = AcademicYear::query()->where('is_active', true)->firstOrFail();
        $activeSemester = Semester::query()->where('is_active', true)->firstOrFail();
        $student = Student::query()->where('nis', '20260001')->firstOrFail();
        $classroom = Classroom::query()->where('code', 'X-A-26')->firstOrFail();
        $subject = Subject::query()->where('code', 'MTK-10')->firstOrFail();
        $teacher = Staff::query()->where('staff_type', 'guru')->firstOrFail();

        // Duplicate enrollment for same student + period
        Livewire::test(StudentEnrollmentsManager::class)
            ->call('openCreate')
            ->set('student_id', (string) $student->id)
            ->set('classroom_id', (string) $classroom->id)
            ->set('academic_year_id', (string) $activeYear->id)
            ->set('semester_id', (string) $activeSemester->id)
            ->call('save')
            ->assertHasErrors(['student_id']);

        // Duplicate teaching assignment for same subject + class + period
        Livewire::test(TeachingAssignmentsManager::class)
            ->call('openCreate')
            ->set('staff_id', (string) $teacher->id)
            ->set('subject_id', (string) $subject->id)
            ->set('classroom_id', (string) $classroom->id)
            ->set('academic_year_id', (string) $activeYear->id)
            ->set('semester_id', (string) $activeSemester->id)
            ->call('save')
            ->assertHasErrors(['subject_id']);

        // Duplicate homeroom assignment for same class + period
        Livewire::test(HomeroomAssignmentsManager::class)
            ->call('openCreate')
            ->set('classroom_id', (string) $classroom->id)
            ->set('staff_id', (string) $teacher->id)
            ->set('academic_year_id', (string) $activeYear->id)
            ->set('semester_id', (string) $activeSemester->id)
            ->call('save')
            ->assertHasErrors(['classroom_id']);

        // Duplicate academic history for same student + period
        Livewire::test(AcademicHistoriesManager::class)
            ->call('openCreate')
            ->set('student_id', (string) $student->id)
            ->set('academic_year_id', (string) $activeYear->id)
            ->set('semester_id', (string) $activeSemester->id)
            ->set('classroom_id', (string) $classroom->id)
            ->set('status', 'aktif')
            ->call('save')
            ->assertHasErrors(['student_id']);
    }
}
