<?php

namespace App\Livewire\Exam;

use App\Models\Classroom;
use App\Models\Exam;
use App\Models\ExamAttempt;
use App\Models\Role;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('layouts.app')]
#[Title('Dashboard Hasil Ujian')]
class ExamResultsDashboard extends Component
{
    use WithPagination;

    public string $examFilter = '';

    public string $classroomFilter = '';

    public string $statusFilter = '';

    public function render(): View
    {
        $user = Auth::user();
        $isManager = (bool) ($user && ($user->isSuperAdmin() || $user->hasRole(Role::ACADEMIC_ADMIN) || $user->hasPermission('assignments.grade')));
        $studentProfile = $user?->studentProfile;

        $baseQuery = ExamAttempt::query()
            ->with(['exam.subject', 'exam.classroom', 'student'])
            ->whereIn('status', ['submitted', 'graded']);

        if (! $isManager) {
            if ($studentProfile) {
                $baseQuery->where('student_id', $studentProfile->id);
            } else {
                $baseQuery->whereRaw('1 = 0');
            }
        }

        $filteredQuery = (clone $baseQuery)
            ->when($this->examFilter !== '', fn ($q) => $q->where('exam_id', $this->examFilter))
            ->when($this->classroomFilter !== '', fn ($q) => $q->whereHas('exam', fn ($eq) => $eq->where('classroom_id', $this->classroomFilter)))
            ->when($this->statusFilter !== '', fn ($q) => $q->where('status', $this->statusFilter));

        $allMatching = (clone $filteredQuery)->get();
        $totalAttempts = $allMatching->count();
        $avgScore = $totalAttempts > 0 ? round((float) $allMatching->avg('percentage_score'), 2) : 0;
        $passedCount = $allMatching->filter(fn (ExamAttempt $a) => (float) $a->percentage_score >= (float) ($a->exam?->passing_score ?? 75))->count();
        $pendingEssayCount = $allMatching->where('status', 'submitted')->count();

        $attempts = $filteredQuery->latest('submitted_at')->paginate(10);

        return view('livewire.exam.exam-results-dashboard', [
            'isManager' => $isManager,
            'attempts' => $attempts,
            'stats' => [
                'total_attempts' => $totalAttempts,
                'average_score' => $avgScore,
                'pass_rate' => $totalAttempts > 0 ? round(($passedCount / $totalAttempts) * 100, 1) : 0,
                'pending_essay' => $pendingEssayCount,
            ],
            'exams' => Exam::query()->orderByDesc('start_at')->get(),
            'classrooms' => Classroom::query()->orderBy('grade_level')->orderBy('name')->get(),
        ]);
    }
}
