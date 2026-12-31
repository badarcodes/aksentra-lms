<?php

namespace Tests\Feature;

use App\Livewire\Attendance\AttendanceManager;
use App\Livewire\Calendar\AcademicCalendar;
use App\Livewire\Communication\AnnouncementsManager;
use App\Livewire\ParentPortal\ChildOverview;
use App\Models\Classroom;
use App\Models\ReportCard;
use App\Models\Staff;
use App\Models\Student;
use App\Models\Subject;
use App\Models\User;
use Database\Seeders\AcademicMasterSeeder;
use Database\Seeders\AttendanceAndCommunicationSeeder;
use Database\Seeders\ExamAndGradingSeeder;
use Database\Seeders\LmsSeeder;
use Database\Seeders\RolePermissionSeeder;
use Database\Seeders\UserSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class AttendanceCalendarCommunicationTest extends TestCase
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
            ExamAndGradingSeeder::class,
            AttendanceAndCommunicationSeeder::class,
        ]);
    }

    public function test_five_distinct_role_dashboards_render_properly(): void
    {
        $expectations = [
            'admin@aksentra.sch.id' => 'Dashboard Administrator',
            'kepsek@aksentra.sch.id' => 'Dashboard Kepala Sekolah',
            'guru@aksentra.sch.id' => 'Dashboard Guru / Pengajar',
            'siswa@aksentra.sch.id' => 'Dashboard Siswa',
            'orangtua@aksentra.sch.id' => 'Dashboard Orang Tua / Wali',
        ];

        foreach ($expectations as $email => $badge) {
            $user = User::query()->where('email', $email)->firstOrFail();

            $this->actingAs($user)
                ->get(route('dashboard'))
                ->assertOk()
                ->assertSee($badge);
        }
    }

    public function test_daily_subject_and_teacher_attendance_recording_and_recap(): void
    {
        $teacher = User::query()->where('email', 'guru@aksentra.sch.id')->firstOrFail();
        $classroom = Classroom::query()->where('code', 'X-A-26')->firstOrFail();
        $subject = Subject::query()->where('code', 'MTK-10')->firstOrFail();
        $student = Student::query()->where('nis', '20260001')->firstOrFail();
        $staff = Staff::query()->where('staff_type', 'guru')->firstOrFail();

        $this->actingAs($teacher);

        // Daily student attendance
        Livewire::test(AttendanceManager::class)
            ->set('classroom_id', (string) $classroom->id)
            ->set('attendance_date', now()->toDateString())
            ->set('studentStatuses.'.$student->id, 'sakit')
            ->set('studentNotes.'.$student->id, 'Demam')
            ->call('saveStudentAttendance')
            ->assertHasNoErrors();

        $this->assertDatabaseHas('student_attendances', [
            'student_id' => $student->id,
            'attendance_type' => 'daily',
            'status' => 'sakit',
        ]);

        // Subject meeting attendance
        Livewire::test(AttendanceManager::class)
            ->call('setTab', 'subject')
            ->set('classroom_id', (string) $classroom->id)
            ->set('subject_id', (string) $subject->id)
            ->set('meeting_number', 2)
            ->set('attendance_date', now()->toDateString())
            ->set('studentStatuses.'.$student->id, 'hadir')
            ->call('saveStudentAttendance')
            ->assertHasNoErrors();

        $this->assertDatabaseHas('student_attendances', [
            'student_id' => $student->id,
            'attendance_type' => 'subject',
            'subject_id' => $subject->id,
            'meeting_number' => 2,
            'status' => 'hadir',
        ]);

        // Teacher attendance
        Livewire::test(AttendanceManager::class)
            ->call('setTab', 'teacher')
            ->set('attendance_date', now()->toDateString())
            ->set('teacherStatuses.'.$staff->id, 'izin')
            ->call('saveTeacherAttendance')
            ->assertHasNoErrors();

        $this->assertDatabaseHas('teacher_attendances', [
            'staff_id' => $staff->id,
            'status' => 'izin',
        ]);
    }

    public function test_calendar_and_announcements_with_notifications(): void
    {
        $principal = User::query()->where('email', 'kepsek@aksentra.sch.id')->firstOrFail();
        $parent = User::query()->where('email', 'orangtua@aksentra.sch.id')->firstOrFail();
        $this->actingAs($principal);

        // Create calendar event
        Livewire::test(AcademicCalendar::class)
            ->call('openCreate')
            ->set('title', 'Upacara Hari Pendidikan')
            ->set('category', 'kegiatan')
            ->set('start_date', now()->addDays(4)->toDateString())
            ->set('end_date', now()->addDays(4)->toDateString())
            ->call('save')
            ->assertHasNoErrors();

        $this->assertDatabaseHas('academic_events', ['title' => 'Upacara Hari Pendidikan']);

        // Create announcement targeted at parents -> triggers notification
        Livewire::test(AnnouncementsManager::class)
            ->call('openCreate')
            ->set('title', 'Pemberitahuan Rapor Semester')
            ->set('category', 'penting')
            ->set('target_audience', 'orang_tua')
            ->set('content', 'Rapor semester telah tersedia di Portal Orang Tua.')
            ->call('save')
            ->assertHasNoErrors();

        $this->assertDatabaseHas('lms_notifications', [
            'user_id' => $parent->id,
            'type' => 'announcement',
            'title' => 'Pengumuman: Pemberitahuan Rapor Semester',
        ]);
    }

    public function test_parent_portal_strictly_restricts_access_to_linked_children_only(): void
    {
        $parent = User::query()->where('email', 'orangtua@aksentra.sch.id')->firstOrFail();
        $linkedChild = Student::query()->where('nis', '20260001')->firstOrFail();
        $otherChild = Student::query()->where('nis', '20260002')->firstOrFail();

        // Parent can open portal and see linked child
        $this->actingAs($parent)
            ->get(route('parent.portal'))
            ->assertOk()
            ->assertSee($linkedChild->full_name)
            ->assertDontSee($otherChild->full_name);

        // Attempting to select unlinked child is strictly forbidden (403)
        Livewire::actingAs($parent)
            ->test(ChildOverview::class)
            ->call('selectChild', $otherChild->id)
            ->assertForbidden();

        // Parent can download linked child's published PDF report card
        $linkedReport = ReportCard::query()->where('student_id', $linkedChild->id)->firstOrFail();
        $this->actingAs($parent)
            ->get(route('reports.pdf.download', $linkedReport))
            ->assertOk();

        // Parent cannot download another child's report card
        $otherReport = ReportCard::query()->create([
            'student_id' => $otherChild->id,
            'classroom_id' => $linkedReport->classroom_id,
            'academic_year_id' => $linkedReport->academic_year_id,
            'semester_id' => $linkedReport->semester_id,
            'report_number' => 'RPT-OTHER-9999',
            'average_score' => 80,
            'is_published' => true,
        ]);

        $this->actingAs($parent)
            ->get(route('reports.pdf.download', $otherReport))
            ->assertForbidden();
    }
}
