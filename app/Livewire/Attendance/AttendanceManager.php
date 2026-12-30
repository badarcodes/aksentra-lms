<?php

namespace App\Livewire\Attendance;

use App\Models\AcademicYear;
use App\Models\Classroom;
use App\Models\Role;
use App\Models\Semester;
use App\Models\Staff;
use App\Models\Student;
use App\Models\StudentAttendance;
use App\Models\Subject;
use App\Models\TeacherAttendance;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('layouts.app')]
#[Title('Absensi Siswa & Guru')]
class AttendanceManager extends Component
{
    public string $activeTab = 'daily'; // daily | subject | teacher | recap

    public string $academic_year_id = '';

    public string $semester_id = '';

    public string $classroom_id = '';

    public string $subject_id = '';

    public int $meeting_number = 1;

    public string $attendance_date = '';

    /** @var array<int, string> */
    public array $studentStatuses = [];

    /** @var array<int, string> */
    public array $studentNotes = [];

    /** @var array<int, string> */
    public array $teacherStatuses = [];

    /** @var array<int, string> */
    public array $teacherCheckIns = [];

    /** @var array<int, string> */
    public array $teacherNotes = [];

    // Recap filters
    public string $recapType = 'student'; // student | teacher

    public string $recapSearch = '';

    public string $recapClassroomId = '';

    public string $recapStartDate = '';

    public string $recapEndDate = '';

    public function mount(): void
    {
        $this->academic_year_id = (string) (AcademicYear::query()->where('is_active', true)->value('id') ?? '');
        $this->semester_id = (string) (Semester::query()->where('is_active', true)->value('id') ?? '');
        $this->classroom_id = (string) (Classroom::query()->orderBy('id')->value('id') ?? '');
        $this->subject_id = (string) (Subject::query()->where('is_active', true)->orderBy('id')->value('id') ?? '');
        $this->attendance_date = now()->toDateString();
        $this->recapStartDate = now()->startOfMonth()->toDateString();
        $this->recapEndDate = now()->endOfMonth()->toDateString();

        if (! $this->canManageAttendance()) {
            $this->activeTab = 'recap';
        }

        $this->loadAttendanceInputs();
    }

    public function canManageAttendance(): bool
    {
        $user = Auth::user();

        return (bool) ($user && ($user->isSuperAdmin() || $user->hasPermission('attendance.manage')));
    }

    public function setTab(string $tab): void
    {
        if (! $this->canManageAttendance() && $tab !== 'recap') {
            return;
        }
        $this->activeTab = $tab;
        $this->loadAttendanceInputs();
    }

    public function updatedClassroomId(): void
    {
        $this->loadAttendanceInputs();
    }

    public function updatedSubjectId(): void
    {
        $this->loadAttendanceInputs();
    }

    public function updatedMeetingNumber(): void
    {
        $this->loadAttendanceInputs();
    }

    public function updatedAttendanceDate(): void
    {
        $this->loadAttendanceInputs();
    }

    public function loadAttendanceInputs(): void
    {
        $this->studentStatuses = [];
        $this->studentNotes = [];
        $this->teacherStatuses = [];
        $this->teacherCheckIns = [];
        $this->teacherNotes = [];

        if ($this->classroom_id && in_array($this->activeTab, ['daily', 'subject'], true)) {
            $students = $this->enrolledStudents();
            $existing = StudentAttendance::query()
                ->where('classroom_id', $this->classroom_id)
                ->whereDate('attendance_date', $this->attendance_date)
                ->where('attendance_type', $this->activeTab)
                ->when($this->activeTab === 'subject', fn ($q) => $q->where('subject_id', $this->subject_id)->where('meeting_number', $this->meeting_number))
                ->get()
                ->keyBy('student_id');

            foreach ($students as $student) {
                $record = $existing->get($student->id);
                $this->studentStatuses[$student->id] = $record?->status ?? 'hadir';
                $this->studentNotes[$student->id] = (string) ($record?->notes ?? '');
            }
        }

        if ($this->activeTab === 'teacher') {
            $teachers = Staff::query()->where('staff_type', 'guru')->where('is_active', true)->orderBy('full_name')->get();
            $existing = TeacherAttendance::query()
                ->whereDate('attendance_date', $this->attendance_date)
                ->get()
                ->keyBy('staff_id');

            foreach ($teachers as $teacher) {
                $record = $existing->get($teacher->id);
                $this->teacherStatuses[$teacher->id] = $record?->status ?? 'hadir';
                $this->teacherCheckIns[$teacher->id] = $record?->check_in_time ? substr($record->check_in_time, 0, 5) : '07:15';
                $this->teacherNotes[$teacher->id] = (string) ($record?->notes ?? '');
            }
        }
    }

    public function saveStudentAttendance(): void
    {
        abort_unless($this->canManageAttendance(), 403);

        $rules = [
            'academic_year_id' => ['required', 'exists:academic_years,id'],
            'semester_id' => ['required', 'exists:semesters,id'],
            'classroom_id' => ['required', 'exists:classrooms,id'],
            'attendance_date' => ['required', 'date'],
        ];
        if ($this->activeTab === 'subject') {
            $rules['subject_id'] = ['required', 'exists:subjects,id'];
            $rules['meeting_number'] = ['required', 'integer', 'min:1', 'max:99'];
        }
        $this->validate($rules);

        $students = $this->enrolledStudents();
        foreach ($students as $student) {
            $status = $this->studentStatuses[$student->id] ?? 'hadir';
            if (! in_array($status, ['hadir', 'sakit', 'izin', 'alfa'], true)) {
                $status = 'hadir';
            }

            $existing = StudentAttendance::query()
                ->where('student_id', $student->id)
                ->where('classroom_id', $this->classroom_id)
                ->where('attendance_type', $this->activeTab)
                ->whereDate('attendance_date', $this->attendance_date)
                ->when(
                    $this->activeTab === 'subject',
                    fn ($q) => $q->where('subject_id', $this->subject_id)->where('meeting_number', $this->meeting_number),
                    fn ($q) => $q->whereNull('subject_id')
                )
                ->first();

            $payload = [
                'student_id' => $student->id,
                'classroom_id' => $this->classroom_id,
                'academic_year_id' => $this->academic_year_id,
                'semester_id' => $this->semester_id,
                'attendance_type' => $this->activeTab,
                'subject_id' => $this->activeTab === 'subject' ? $this->subject_id : null,
                'meeting_number' => $this->activeTab === 'subject' ? $this->meeting_number : null,
                'attendance_date' => $this->attendance_date,
                'status' => $status,
                'notes' => trim($this->studentNotes[$student->id] ?? '') ?: null,
                'recorded_by' => Auth::id(),
            ];

            if ($existing) {
                $existing->update($payload);
            } else {
                StudentAttendance::query()->create($payload);
            }
        }

        $label = $this->activeTab === 'daily' ? 'harian' : "pertemuan ke-{$this->meeting_number}";
        session()->flash('success', "Absensi siswa {$label} tanggal {$this->attendance_date} berhasil disimpan.");
    }

    public function saveTeacherAttendance(): void
    {
        abort_unless($this->canManageAttendance(), 403);

        $this->validate([
            'academic_year_id' => ['required', 'exists:academic_years,id'],
            'semester_id' => ['required', 'exists:semesters,id'],
            'attendance_date' => ['required', 'date'],
        ]);

        $teachers = Staff::query()->where('staff_type', 'guru')->where('is_active', true)->get();
        foreach ($teachers as $teacher) {
            $status = $this->teacherStatuses[$teacher->id] ?? 'hadir';
            if (! in_array($status, ['hadir', 'sakit', 'izin', 'alfa'], true)) {
                $status = 'hadir';
            }

            $existing = TeacherAttendance::query()
                ->where('staff_id', $teacher->id)
                ->whereDate('attendance_date', $this->attendance_date)
                ->first();

            $payload = [
                'staff_id' => $teacher->id,
                'academic_year_id' => $this->academic_year_id,
                'semester_id' => $this->semester_id,
                'attendance_date' => $this->attendance_date,
                'check_in_time' => $status === 'hadir' ? ($this->teacherCheckIns[$teacher->id] ?? '07:15') : null,
                'status' => $status,
                'notes' => trim($this->teacherNotes[$teacher->id] ?? '') ?: null,
                'recorded_by' => Auth::id(),
            ];

            if ($existing) {
                $existing->update($payload);
            } else {
                TeacherAttendance::query()->create($payload);
            }
        }

        session()->flash('success', "Absensi guru tanggal {$this->attendance_date} berhasil disimpan.");
    }

    private function enrolledStudents()
    {
        if (! $this->classroom_id) {
            return collect();
        }

        return Student::query()
            ->whereHas('enrollments', function ($q) {
                $q->where('classroom_id', $this->classroom_id)
                    ->where('academic_year_id', $this->academic_year_id)
                    ->where('semester_id', $this->semester_id)
                    ->where('status', 'aktif');
            })
            ->orderBy('full_name')
            ->get();
    }

    public function render(): View
    {
        $user = Auth::user();
        $canManage = $this->canManageAttendance();
        $studentProfile = $user?->studentProfile;
        $isStudentOnly = $user && $user->hasRole(Role::STUDENT) && ! $canManage;

        // Build Recap
        $studentRecap = collect();
        $teacherRecap = collect();

        if ($this->activeTab === 'recap') {
            if ($this->recapType === 'student' || $isStudentOnly) {
                $records = StudentAttendance::query()
                    ->with(['student', 'classroom'])
                    ->when($isStudentOnly && $studentProfile, fn ($q) => $q->where('student_id', $studentProfile->id))
                    ->when($this->recapClassroomId !== '', fn ($q) => $q->where('classroom_id', $this->recapClassroomId))
                    ->when($this->recapStartDate !== '', fn ($q) => $q->whereDate('attendance_date', '>=', $this->recapStartDate))
                    ->when($this->recapEndDate !== '', fn ($q) => $q->whereDate('attendance_date', '<=', $this->recapEndDate))
                    ->when($this->recapSearch !== '', function ($q) {
                        $term = '%'.$this->recapSearch.'%';
                        $q->whereHas('student', fn ($sq) => $sq->where('full_name', 'like', $term)->orWhere('nis', 'like', $term));
                    })
                    ->get()
                    ->groupBy('student_id');

                $studentRecap = $records->map(function ($items) {
                    $first = $items->first();
                    $total = $items->count();
                    $hadir = $items->where('status', 'hadir')->count();

                    return [
                        'student' => $first->student,
                        'classroom' => $first->classroom,
                        'hadir' => $hadir,
                        'sakit' => $items->where('status', 'sakit')->count(),
                        'izin' => $items->where('status', 'izin')->count(),
                        'alfa' => $items->where('status', 'alfa')->count(),
                        'total' => $total,
                        'rate' => $total > 0 ? round(($hadir / $total) * 100, 1) : 0,
                    ];
                })->values();
            } else {
                $records = TeacherAttendance::query()
                    ->with('staff')
                    ->when($this->recapStartDate !== '', fn ($q) => $q->whereDate('attendance_date', '>=', $this->recapStartDate))
                    ->when($this->recapEndDate !== '', fn ($q) => $q->whereDate('attendance_date', '<=', $this->recapEndDate))
                    ->when($this->recapSearch !== '', function ($q) {
                        $term = '%'.$this->recapSearch.'%';
                        $q->whereHas('staff', fn ($sq) => $sq->where('full_name', 'like', $term)->orWhere('employee_number', 'like', $term));
                    })
                    ->get()
                    ->groupBy('staff_id');

                $teacherRecap = $records->map(function ($items) {
                    $first = $items->first();
                    $total = $items->count();
                    $hadir = $items->where('status', 'hadir')->count();

                    return [
                        'staff' => $first->staff,
                        'hadir' => $hadir,
                        'sakit' => $items->where('status', 'sakit')->count(),
                        'izin' => $items->where('status', 'izin')->count(),
                        'alfa' => $items->where('status', 'alfa')->count(),
                        'total' => $total,
                        'rate' => $total > 0 ? round(($hadir / $total) * 100, 1) : 0,
                    ];
                })->values();
            }
        }

        return view('livewire.attendance.attendance-manager', [
            'canManage' => $canManage,
            'isStudentOnly' => $isStudentOnly,
            'students' => in_array($this->activeTab, ['daily', 'subject'], true) ? $this->enrolledStudents() : collect(),
            'teachers' => $this->activeTab === 'teacher' ? Staff::query()->where('staff_type', 'guru')->where('is_active', true)->orderBy('full_name')->get() : collect(),
            'studentRecap' => $studentRecap,
            'teacherRecap' => $teacherRecap,
            'classrooms' => Classroom::query()->orderBy('grade_level')->orderBy('name')->get(),
            'subjects' => Subject::query()->where('is_active', true)->orderBy('name')->get(),
        ]);
    }
}
