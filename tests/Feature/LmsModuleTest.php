<?php

namespace Tests\Feature;

use App\Livewire\Lms\CourseAssignments;
use App\Livewire\Lms\CourseDiscussions;
use App\Livewire\Lms\CourseMaterials;
use App\Livewire\Lms\NotificationBell;
use App\Models\LmsAssignment;
use App\Models\LmsCourse;
use App\Models\LmsMaterial;
use App\Models\LmsNotification;
use App\Models\LmsSubmission;
use App\Models\User;
use Database\Seeders\AcademicMasterSeeder;
use Database\Seeders\LmsSeeder;
use Database\Seeders\RolePermissionSeeder;
use Database\Seeders\UserSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\TestCase;

class LmsModuleTest extends TestCase
{
    use RefreshDatabase;

    private User $teacher;

    private User $student;

    private LmsCourse $course;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed([
            RolePermissionSeeder::class,
            UserSeeder::class,
            AcademicMasterSeeder::class,
            LmsSeeder::class,
        ]);

        $this->teacher = User::query()->where('email', 'dosen@aksentra.ac.id')->firstOrFail();
        $this->student = User::query()->where('email', 'mahasiswa@aksentra.ac.id')->firstOrFail();
        $this->course = LmsCourse::query()->firstOrFail();
    }

    public function test_teacher_and_student_see_distinct_role_views(): void
    {
        $this->actingAs($this->teacher)
            ->get(route('lms.courses.index'))
            ->assertOk()
            ->assertSee('Mode Pengajar / Admin')
            ->assertSee('+ Buat Kelas Online');

        $this->actingAs($this->student)
            ->get(route('lms.courses.index'))
            ->assertOk()
            ->assertSee('Mode Siswa')
            ->assertDontSee('+ Buat Kelas Online')
            ->assertSee('Progres Belajar');

        $this->actingAs($this->student)
            ->get(route('lms.courses.show', $this->course))
            ->assertOk()
            ->assertSee('Tampilan Siswa')
            ->assertSee('Progres Pembelajaran');
    }

    public function test_teacher_can_upload_validated_material_and_notify_students(): void
    {
        Storage::fake('local');
        $this->actingAs($this->teacher);

        // Invalid file type rejected
        $badFile = UploadedFile::fake()->create('script.php', 50, 'application/x-httpd-php');
        Livewire::test(CourseMaterials::class, ['course' => $this->course, 'canManage' => true])
            ->call('openCreate')
            ->set('chapter_number', 2)
            ->set('chapter_title', 'Logaritma')
            ->set('meeting_number', 4)
            ->set('title', 'Materi Gagal')
            ->set('content_type', 'pdf')
            ->set('file', $badFile)
            ->call('save')
            ->assertHasErrors(['file']);

        // Valid PDF accepted, stored privately, and notification sent to enrolled student
        $pdfFile = UploadedFile::fake()->create('modul-logaritma.pdf', 512, 'application/pdf');
        Livewire::test(CourseMaterials::class, ['course' => $this->course, 'canManage' => true])
            ->call('openCreate')
            ->set('chapter_number', 2)
            ->set('chapter_title', 'Logaritma')
            ->set('meeting_number', 4)
            ->set('title', 'Modul Logaritma Lanjutan')
            ->set('content_type', 'pdf')
            ->set('file', $pdfFile)
            ->call('save')
            ->assertHasNoErrors();

        $material = LmsMaterial::query()->where('title', 'Modul Logaritma Lanjutan')->firstOrFail();
        $this->assertNotNull($material->file_path);
        Storage::disk('local')->assertExists($material->file_path);

        // Student receives notification
        $this->assertDatabaseHas('lms_notifications', [
            'user_id' => $this->student->id,
            'type' => 'material_published',
            'title' => 'Materi Baru: Modul Logaritma Lanjutan',
        ]);

        // Authorized student can download material via secure route
        $this->actingAs($this->student)
            ->get(route('lms.files.materials.download', $material))
            ->assertOk();
    }

    public function test_student_can_toggle_material_progress_and_comment(): void
    {
        $this->actingAs($this->student);
        $material = LmsMaterial::query()->where('course_id', $this->course->id)->orderByDesc('id')->firstOrFail();

        Livewire::test(CourseMaterials::class, ['course' => $this->course, 'canManage' => false])
            ->call('toggleCompletion', $material->id)
            ->set('commentInputs.'.$material->id, 'Materi sangat jelas, terima kasih!')
            ->call('addComment', $material->id);

        $this->assertDatabaseHas('lms_material_progress', [
            'material_id' => $material->id,
            'student_id' => $this->student->studentProfile->id,
            'is_completed' => true,
        ]);

        $this->assertDatabaseHas('lms_comments', [
            'commentable_type' => LmsMaterial::class,
            'commentable_id' => $material->id,
            'user_id' => $this->student->id,
            'body' => 'Materi sangat jelas, terima kasih!',
        ]);
    }

    public function test_assignment_creation_student_submission_and_teacher_grading(): void
    {
        Storage::fake('local');

        // 1. Teacher creates assignment
        $this->actingAs($this->teacher);
        Livewire::test(CourseAssignments::class, ['course' => $this->course, 'canManage' => true])
            ->call('openCreate')
            ->set('title', 'Tugas 2: Uji Kompetensi')
            ->set('description', 'Kerjakan soal terlampir.')
            ->set('due_at', now()->addDays(3)->format('Y-m-d\TH:i'))
            ->set('max_score', 100)
            ->call('saveAssignment')
            ->assertHasNoErrors();

        $assignment = LmsAssignment::query()->where('title', 'Tugas 2: Uji Kompetensi')->firstOrFail();
        $this->assertDatabaseHas('lms_notifications', [
            'user_id' => $this->student->id,
            'type' => 'assignment_created',
            'title' => 'Tugas Baru: Tugas 2: Uji Kompetensi',
        ]);

        // 2. Student submits assignment with PDF file
        $this->actingAs($this->student);
        $answerFile = UploadedFile::fake()->create('jawaban-nadia.pdf', 256, 'application/pdf');
        Livewire::test(CourseAssignments::class, ['course' => $this->course, 'canManage' => false])
            ->call('openSubmitModal', $assignment->id)
            ->set('submission_text', 'Berikut jawaban saya.')
            ->set('submission_file', $answerFile)
            ->call('submitAssignment')
            ->assertHasNoErrors();

        $submission = LmsSubmission::query()
            ->where('assignment_id', $assignment->id)
            ->where('student_id', $this->student->studentProfile->id)
            ->firstOrFail();
        Storage::disk('local')->assertExists($submission->file_path);

        // 3. Teacher inspects & grades submission
        $this->actingAs($this->teacher);
        Livewire::test(CourseAssignments::class, ['course' => $this->course, 'canManage' => true])
            ->call('openSubmissionsModal', $assignment->id)
            ->set('gradeScores.'.$submission->id, '95')
            ->set('gradeFeedbacks.'.$submission->id, 'Sangat baik dan sistematis.')
            ->call('gradeSubmission', $submission->id)
            ->assertHasNoErrors();

        $this->assertSame('graded', $submission->fresh()->status);
        $this->assertEquals(95.0, (float) $submission->fresh()->score);

        // Student notified about grade
        $this->assertDatabaseHas('lms_notifications', [
            'user_id' => $this->student->id,
            'type' => 'submission_graded',
        ]);
    }

    public function test_discussion_forum_and_notification_bell(): void
    {
        $this->actingAs($this->student);

        Livewire::test(CourseDiscussions::class, ['course' => $this->course, 'canManage' => false])
            ->set('title', 'Diskusi Latihan Soal')
            ->set('body', 'Apakah ada tips cepat menyelesaikan soal nomor 4?')
            ->call('createDiscussion')
            ->assertHasNoErrors();

        $this->assertDatabaseHas('lms_discussions', [
            'course_id' => $this->course->id,
            'title' => 'Diskusi Latihan Soal',
        ]);

        // Mark all notifications as read via NotificationBell
        Livewire::test(NotificationBell::class)
            ->call('markAllAsRead');

        $this->assertSame(
            0,
            LmsNotification::query()->where('user_id', $this->student->id)->whereNull('read_at')->count()
        );
    }
}
