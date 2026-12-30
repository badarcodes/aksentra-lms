<?php

namespace App\Livewire\ParentPortal;

use App\Models\ExamAttempt;
use App\Models\FinalGrade;
use App\Models\LmsSubmission;
use App\Models\ReportCard;
use App\Models\StudentAcademicHistory;
use App\Models\StudentAttendance;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('layouts.app')]
#[Title('Portal Orang Tua')]
class ChildOverview extends Component
{
    public ?int $selectedChildId = null;

    public function mount(): void
    {
        $user = Auth::user();
        abort_unless($user && ($user->hasPermission('parent.portal') || $user->isSuperAdmin()), 403);

        $this->selectedChildId = $user->children()->orderBy('students.full_name')->value('students.id');
    }

    public function selectChild(int $studentId): void
    {
        $user = Auth::user();
        $isAllowed = $user && $user->children()->where('students.id', $studentId)->exists();
        abort_unless($isAllowed, 403, 'Anda hanya dapat mengakses data anak yang terhubung dengan akun Anda.');

        $this->selectedChildId = $studentId;
    }

    public function render(): View
    {
        $user = Auth::user();
        $children = $user
            ? $user->children()->with(['enrollments.classroom', 'enrollments.academicYear'])->orderBy('full_name')->get()
            : collect();

        $child = $children->firstWhere('id', $this->selectedChildId) ?? $children->first();

        $attendanceSummary = ['hadir' => 0, 'sakit' => 0, 'izin' => 0, 'alfa' => 0, 'rate' => 0];
        $recentAttendances = collect();
        $finalGrades = collect();
        $reportCards = collect();
        $examAttempts = collect();
        $recentSubmissions = collect();
        $academicHistories = collect();

        if ($child) {
            $attRecords = StudentAttendance::query()
                ->with(['subject', 'classroom'])
                ->where('student_id', $child->id)
                ->latest('attendance_date')
                ->get();

            $totalAtt = $attRecords->count();
            $hadirCount = $attRecords->where('status', 'hadir')->count();
            $attendanceSummary = [
                'hadir' => $hadirCount,
                'sakit' => $attRecords->where('status', 'sakit')->count(),
                'izin' => $attRecords->where('status', 'izin')->count(),
                'alfa' => $attRecords->where('status', 'alfa')->count(),
                'rate' => $totalAtt > 0 ? round(($hadirCount / $totalAtt) * 100, 1) : 0,
            ];
            $recentAttendances = $attRecords->take(6);

            $finalGrades = FinalGrade::query()
                ->with(['subject', 'semester'])
                ->where('student_id', $child->id)
                ->latest('id')
                ->get();

            $reportCards = ReportCard::query()
                ->with(['academicYear', 'semester', 'classroom'])
                ->where('student_id', $child->id)
                ->where('is_published', true)
                ->latest('id')
                ->get();

            $examAttempts = ExamAttempt::query()
                ->with(['exam.subject'])
                ->where('student_id', $child->id)
                ->whereIn('status', ['submitted', 'graded'])
                ->latest('submitted_at')
                ->limit(6)
                ->get();

            $recentSubmissions = LmsSubmission::query()
                ->with(['assignment.course.subject'])
                ->where('student_id', $child->id)
                ->latest('submitted_at')
                ->limit(5)
                ->get();

            $academicHistories = StudentAcademicHistory::query()
                ->with(['academicYear', 'semester', 'classroom'])
                ->where('student_id', $child->id)
                ->latest('recorded_at')
                ->get();
        }

        return view('livewire.parent-portal.child-overview', [
            'children' => $children,
            'child' => $child,
            'attendanceSummary' => $attendanceSummary,
            'recentAttendances' => $recentAttendances,
            'finalGrades' => $finalGrades,
            'reportCards' => $reportCards,
            'examAttempts' => $examAttempts,
            'recentSubmissions' => $recentSubmissions,
            'academicHistories' => $academicHistories,
        ]);
    }
}
