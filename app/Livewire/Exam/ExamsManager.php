<?php

namespace App\Livewire\Exam;

use App\Models\AcademicYear;
use App\Models\Classroom;
use App\Models\Exam;
use App\Models\ExamAnswer;
use App\Models\ExamAttempt;
use App\Models\QuestionBank;
use App\Models\Role;
use App\Models\Semester;
use App\Models\StudentClassEnrollment;
use App\Models\Subject;
use App\Services\GradeCalculationService;
use App\Services\LmsNotificationService;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('layouts.app')]
#[Title('Ujian & Kuis')]
class ExamsManager extends Component
{
    use WithPagination;

    public string $search = '';

    public string $typeFilter = '';

    public string $classroomFilter = '';

    // Exam CRUD modal
    public bool $showFormModal = false;

    public bool $showDeleteModal = false;

    public ?int $editingId = null;

    public ?int $deletingId = null;

    public string $title = '';

    public string $type = 'kuis';

    public string $question_bank_id = '';

    public string $classroom_id = '';

    public string $subject_id = '';

    public string $academic_year_id = '';

    public string $semester_id = '';

    public string $description = '';

    public string $start_at = '';

    public string $end_at = '';

    public int $duration_minutes = 60;

    public bool $shuffle_questions = true;

    public bool $shuffle_options = true;

    public bool $show_result_immediately = true;

    public int $passing_score = 75;

    public bool $is_published = true;

    // Essay grading modal
    public bool $showGradingModal = false;

    public ?int $gradingExamId = null;

    /** @var array<int, string> */
    public array $essayScores = [];

    /** @var array<int, string> */
    public array $essayFeedbacks = [];

    public function canManageExams(): bool
    {
        $user = Auth::user();

        return (bool) ($user && ($user->isSuperAdmin() || $user->hasRole(Role::ACADEMIC_ADMIN) || $user->hasPermission('courses.manage')));
    }

    public function updatedQuestionBankId(string $value): void
    {
        if (! $value) {
            return;
        }
        $bank = QuestionBank::query()->find($value);
        if ($bank) {
            $this->subject_id = (string) $bank->subject_id;
        }
    }

    public function openCreate(): void
    {
        abort_unless($this->canManageExams(), 403);
        $this->reset(['editingId', 'title', 'question_bank_id', 'classroom_id', 'subject_id', 'description']);
        $this->academic_year_id = (string) (AcademicYear::query()->where('is_active', true)->value('id') ?? '');
        $this->semester_id = (string) (Semester::query()->where('is_active', true)->value('id') ?? '');
        $this->type = 'kuis';
        $this->start_at = now()->format('Y-m-d\TH:i');
        $this->end_at = now()->addDays(3)->format('Y-m-d\TH:i');
        $this->duration_minutes = 60;
        $this->shuffle_questions = true;
        $this->shuffle_options = true;
        $this->show_result_immediately = true;
        $this->passing_score = 75;
        $this->is_published = true;
        $this->resetValidation();
        $this->showFormModal = true;
    }

    public function openEdit(int $id): void
    {
        abort_unless($this->canManageExams(), 403);
        $exam = Exam::query()->findOrFail($id);
        $this->editingId = $exam->id;
        $this->title = $exam->title;
        $this->type = $exam->type;
        $this->question_bank_id = (string) $exam->question_bank_id;
        $this->classroom_id = (string) $exam->classroom_id;
        $this->subject_id = (string) $exam->subject_id;
        $this->academic_year_id = (string) $exam->academic_year_id;
        $this->semester_id = (string) $exam->semester_id;
        $this->description = (string) $exam->description;
        $this->start_at = $exam->start_at->format('Y-m-d\TH:i');
        $this->end_at = $exam->end_at->format('Y-m-d\TH:i');
        $this->duration_minutes = $exam->duration_minutes;
        $this->shuffle_questions = $exam->shuffle_questions;
        $this->shuffle_options = $exam->shuffle_options;
        $this->show_result_immediately = $exam->show_result_immediately;
        $this->passing_score = $exam->passing_score;
        $this->is_published = $exam->is_published;
        $this->resetValidation();
        $this->showFormModal = true;
    }

    public function save(LmsNotificationService $notifier): void
    {
        abort_unless($this->canManageExams(), 403);

        $validated = $this->validate([
            'title' => ['required', 'string', 'max:180'],
            'type' => ['required', Rule::in(['kuis', 'uts', 'uas', 'ujian'])],
            'question_bank_id' => ['required', 'exists:question_banks,id'],
            'classroom_id' => ['required', 'exists:classrooms,id'],
            'subject_id' => ['required', 'exists:subjects,id'],
            'academic_year_id' => ['required', 'exists:academic_years,id'],
            'semester_id' => ['required', 'exists:semesters,id'],
            'description' => ['nullable', 'string', 'max:2000'],
            'start_at' => ['required', 'date'],
            'end_at' => ['required', 'date', 'after:start_at'],
            'duration_minutes' => ['required', 'integer', 'min:5', 'max:360'],
            'shuffle_questions' => ['boolean'],
            'shuffle_options' => ['boolean'],
            'show_result_immediately' => ['boolean'],
            'passing_score' => ['required', 'integer', 'min:0', 'max:100'],
            'is_published' => ['boolean'],
        ], [
            'end_at.after' => 'Waktu selesai ujian harus lebih besar dari waktu mulai.',
        ]);

        $validated['description'] = $validated['description'] ?: null;

        if ($this->editingId) {
            Exam::query()->findOrFail($this->editingId)->update($validated);
            session()->flash('success', 'Jadwal ujian / kuis berhasil diperbarui.');
        } else {
            $validated['created_by'] = Auth::id();
            $exam = Exam::query()->create($validated);
            $notifier->notifyExamScheduled($exam);
            session()->flash('success', 'Jadwal ujian / kuis baru berhasil dibuat & notifikasi dikirim.');
        }

        $this->closeModals();
    }

    public function confirmDelete(int $id): void
    {
        abort_unless($this->canManageExams(), 403);
        $this->deletingId = $id;
        $this->showDeleteModal = true;
    }

    public function delete(): void
    {
        abort_unless($this->canManageExams(), 403);
        if (! $this->deletingId) {
            return;
        }
        Exam::query()->findOrFail($this->deletingId)->delete();
        session()->flash('success', 'Ujian berhasil dihapus.');
        $this->closeModals();
    }

    // --- Manual Essay Grading ---
    public function openGradingModal(int $examId): void
    {
        abort_unless($this->canManageExams(), 403);
        $this->gradingExamId = $examId;
        $this->essayScores = [];
        $this->essayFeedbacks = [];

        $attempts = ExamAttempt::query()
            ->where('exam_id', $examId)
            ->with(['answers.question'])
            ->get();

        foreach ($attempts as $attempt) {
            foreach ($attempt->answers as $ans) {
                if ($ans->question?->type === 'essay') {
                    $this->essayScores[$ans->id] = $ans->score !== null ? (string) $ans->score : '';
                    $this->essayFeedbacks[$ans->id] = (string) ($ans->feedback ?? '');
                }
            }
        }

        $this->showGradingModal = true;
    }

    public function saveEssayGrade(int $answerId, GradeCalculationService $grader): void
    {
        abort_unless($this->canManageExams(), 403);

        $answer = ExamAnswer::query()->with(['question', 'attempt'])->findOrFail($answerId);
        $maxPoints = $answer->question->points;
        $score = $this->essayScores[$answerId] ?? null;

        if ($score === null || $score === '' || ! is_numeric($score) || $score < 0 || $score > $maxPoints) {
            $this->addError('essayScores.'.$answerId, "Skor esai harus antara 0 sampai {$maxPoints}.");

            return;
        }

        $answer->update([
            'score' => (float) $score,
            'feedback' => trim($this->essayFeedbacks[$answerId] ?? '') ?: null,
        ]);

        $grader->recalculateAfterEssayGrading($answer->attempt, (int) Auth::id());
        session()->flash('success', 'Nilai esai berhasil disimpan & total skor diperbarui.');
    }

    public function closeModals(): void
    {
        $this->showFormModal = false;
        $this->showDeleteModal = false;
        $this->showGradingModal = false;
        $this->deletingId = null;
        $this->gradingExamId = null;
        $this->resetValidation();
    }

    public function render(): View
    {
        $user = Auth::user();
        $isManager = $this->canManageExams();
        $studentProfile = $user?->studentProfile;

        $query = Exam::query()
            ->with(['classroom', 'subject', 'questionBank', 'academicYear', 'semester', 'attempts'])
            ->withCount('attempts');

        if (! $isManager) {
            $query->where('is_published', true);
            if ($studentProfile) {
                $enrollments = StudentClassEnrollment::query()
                    ->where('student_id', $studentProfile->id)
                    ->where('status', 'aktif')
                    ->get(['classroom_id', 'academic_year_id', 'semester_id']);

                if ($enrollments->isEmpty()) {
                    $query->whereRaw('1 = 0');
                } else {
                    $query->where(function ($q) use ($enrollments) {
                        foreach ($enrollments as $enr) {
                            $q->orWhere(function ($sub) use ($enr) {
                                $sub->where('classroom_id', $enr->classroom_id)
                                    ->where('academic_year_id', $enr->academic_year_id)
                                    ->where('semester_id', $enr->semester_id);
                            });
                        }
                    });
                }
            } else {
                $query->whereRaw('1 = 0');
            }
        }

        $exams = $query
            ->when($this->search !== '', fn ($q) => $q->where('title', 'like', '%'.$this->search.'%'))
            ->when($this->typeFilter !== '', fn ($q) => $q->where('type', $this->typeFilter))
            ->when($this->classroomFilter !== '', fn ($q) => $q->where('classroom_id', $this->classroomFilter))
            ->latest('start_at')
            ->paginate(10);

        $gradingExam = $this->gradingExamId
            ? Exam::query()->with(['attempts.student', 'attempts.answers.question'])->find($this->gradingExamId)
            : null;

        return view('livewire.exam.exams-manager', [
            'exams' => $exams,
            'isManager' => $isManager,
            'studentProfile' => $studentProfile,
            'gradingExam' => $gradingExam,
            'questionBanks' => QuestionBank::query()->with('subject')->where('is_active', true)->orderBy('title')->get(),
            'classrooms' => Classroom::query()->with('academicYear')->orderBy('grade_level')->orderBy('name')->get(),
            'subjects' => Subject::query()->where('is_active', true)->orderBy('name')->get(),
            'academicYears' => AcademicYear::query()->orderByDesc('start_date')->get(),
            'semesters' => Semester::query()->orderByDesc('start_date')->get(),
        ]);
    }
}
