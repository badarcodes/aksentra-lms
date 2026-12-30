<?php

namespace App\Livewire\Dashboard;

use App\Models\AcademicEvent;
use App\Models\AcademicYear;
use App\Models\Announcement;
use App\Models\Classroom;
use App\Models\Exam;
use App\Models\ExamAttempt;
use App\Models\FinalGrade;
use App\Models\LmsCourse;
use App\Models\LmsSubmission;
use App\Models\Permission;
use App\Models\ReportCard;
use App\Models\Role;
use App\Models\Semester;
use App\Models\Staff;
use App\Models\Student;
use App\Models\StudentAttendance;
use App\Models\Subject;
use App\Models\TeacherAttendance;
use App\Models\TeachingAssignment;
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

        $dashboardPersona = match (true) {
            $user && ($user->isSuperAdmin() || $user->hasRole(Role::ACADEMIC_ADMIN)) => 'administrator',
            $user && $user->hasRole(Role::PRINCIPAL) => 'principal',
            $user && $user->hasRole(Role::INSTRUCTOR) => 'teacher',
            $user && $user->hasRole(Role::PARENT) => 'parent',
            default => 'student',
        };

        $roles = Role::query()
            ->withCount(['users', 'permissions'])
            ->with('permissions:id,name,slug,module')
            ->orderBy('id')
            ->get();

        $selectedRole = $roles->firstWhere('id', $this->selectedRoleId) ?? $roles->first();

        $activeYear = AcademicYear::query()->where('is_active', true)->first();
        $activeSemester = Semester::query()->where('is_active', true)->first();

        $todayStudentAtt = StudentAttendance::query()->whereDate('attendance_date', now()->toDateString())->get();
        $todayTeacherAtt = TeacherAttendance::query()->whereDate('attendance_date', now()->toDateString())->get();

        $stats = [
            'total_students' => Student::query()->count(),
            'active_students' => Student::query()->where('status', 'aktif')->count(),
            'total_staff' => Staff::query()->count(),
            'total_teachers' => Staff::query()->where('staff_type', 'guru')->count(),
            'total_classrooms' => Classroom::query()->where('is_active', true)->count(),
            'total_subjects' => Subject::query()->where('is_active', true)->count(),
            'total_teaching_assignments' => TeachingAssignment::query()->where('is_active', true)->count(),
            'total_users' => User::query()->count(),
            'total_roles' => $roles->count(),
            'total_permissions' => Permission::query()->count(),
            'student_attendance_rate_today' => $todayStudentAtt->isNotEmpty()
                ? round(($todayStudentAtt->where('status', 'hadir')->count() / $todayStudentAtt->count()) * 100, 1)
                : 100,
            'teacher_attendance_rate_today' => $todayTeacherAtt->isNotEmpty()
                ? round(($todayTeacherAtt->where('status', 'hadir')->count() / $todayTeacherAtt->count()) * 100, 1)
                : 100,
            'avg_exam_score' => round((float) ExamAttempt::query()->whereIn('status', ['submitted', 'graded'])->avg('percentage_score'), 1),
            'published_reports' => ReportCard::query()->where('is_published', true)->count(),
            'pending_essay_count' => ExamAttempt::query()->where('status', 'submitted')->count(),
            'total_courses' => LmsCourse::query()->where('is_active', true)->count(),
        ];

        $recentAnnouncements = Announcement::query()
            ->latest('is_pinned')
            ->latest('published_at')
            ->limit(3)
            ->get();

        $upcomingEvents = AcademicEvent::query()
            ->where('is_published', true)
            ->whereDate('end_date', '>=', now()->toDateString())
            ->orderBy('start_date')
            ->limit(4)
            ->get();

        // Persona-specific context
        $principalAnalytics = [];
        $teacherData = [];
        $studentData = [];
        $parentData = [];

        if ($dashboardPersona === 'principal' || $dashboardPersona === 'administrator') {
            $classrooms = Classroom::query()
                ->where('is_active', true)
                ->withCount(['enrollments as active_students_count' => fn ($q) => $q->where('status', 'aktif')])
                ->orderBy('grade_level')
                ->orderBy('name')
                ->get();

            $principalAnalytics = [
                'class_stats' => $classrooms->map(function (Classroom $c): array {
                    $att = StudentAttendance::query()->where('classroom_id', $c->id)->get();
                    $attRate = $att->isNotEmpty()
                        ? round(($att->where('status', 'hadir')->count() / $att->count()) * 100, 1)
                        : 100.0;
                    $avgGrade = round((float) FinalGrade::query()->where('classroom_id', $c->id)->avg('final_score'), 1);

                    return [
                        'name' => $c->name,
                        'grade_level' => $c->grade_level,
                        'students' => $c->active_students_count,
                        'capacity' => $c->capacity,
                        'attendance_rate' => $attRate,
                        'avg_grade' => $avgGrade,
                    ];
                })->all(),
                'pass_rate' => ($fgTotal = FinalGrade::query()->count()) > 0
                    ? round((FinalGrade::query()->where('is_passed', true)->count() / $fgTotal) * 100, 1)
                    : 100.0,
                'total_submissions' => LmsSubmission::query()->count(),
            ];
        }

        if ($dashboardPersona === 'teacher') {
            $staffId = $user?->staffProfile?->id;
            $teacherData = [
                'my_courses' => $staffId ? LmsCourse::query()->where('staff_id', $staffId)->count() : LmsCourse::query()->count(),
                'pending_submissions' => LmsSubmission::query()->where('status', '!=', 'graded')->count(),
                'upcoming_exams' => Exam::query()->where('is_published', true)->where('end_at', '>=', now())->count(),
            ];
        } elseif ($dashboardPersona === 'student') {
            $student = $user?->studentProfile;
            $myAtt = $student ? StudentAttendance::query()->where('student_id', $student->id)->get() : collect();
            $studentData = [
                'attendance_rate' => $myAtt->isNotEmpty() ? round(($myAtt->where('status', 'hadir')->count() / $myAtt->count()) * 100, 1) : 100,
                'exams_taken' => $student ? ExamAttempt::query()->where('student_id', $student->id)->count() : 0,
                'avg_grade' => $student ? round((float) FinalGrade::query()->where('student_id', $student->id)->avg('final_score'), 1) : 0,
                'recent_attendances' => $myAtt->sortByDesc('attendance_date')->take(4),
            ];
        } elseif ($dashboardPersona === 'parent') {
            $children = $user ? $user->children()->with('enrollments.classroom')->get() : collect();
            $primaryChild = $children->first();
            $childAtt = $primaryChild ? StudentAttendance::query()->where('student_id', $primaryChild->id)->get() : collect();
            $parentData = [
                'children' => $children,
                'primary_child' => $primaryChild,
                'child_attendance_rate' => $childAtt->isNotEmpty() ? round(($childAtt->where('status', 'hadir')->count() / $childAtt->count()) * 100, 1) : 100,
                'child_avg_grade' => $primaryChild ? round((float) FinalGrade::query()->where('student_id', $primaryChild->id)->avg('final_score'), 1) : 0,
                'child_reports_count' => $primaryChild ? ReportCard::query()->where('student_id', $primaryChild->id)->where('is_published', true)->count() : 0,
            ];
        }

        $recentUsers = User::query()
            ->with('roles:id,name,slug')
            ->latest('last_login_at')
            ->latest('id')
            ->limit(5)
            ->get();

        return view('livewire.dashboard.overview', [
            'user' => $user,
            'dashboardPersona' => $dashboardPersona,
            'roles' => $roles,
            'selectedRole' => $selectedRole,
            'stats' => $stats,
            'recentUsers' => $recentUsers,
            'activeYear' => $activeYear,
            'activeSemester' => $activeSemester,
            'recentAnnouncements' => $recentAnnouncements,
            'upcomingEvents' => $upcomingEvents,
            'principalAnalytics' => $principalAnalytics,
            'teacherData' => $teacherData,
            'studentData' => $studentData,
            'parentData' => $parentData,
        ]);
    }
}
