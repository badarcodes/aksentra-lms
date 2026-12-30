<?php

namespace App\Livewire\Exam;

use App\Models\Exam;
use App\Models\ExamAnswer;
use App\Models\ExamAttempt;
use App\Models\Question;
use App\Services\GradeCalculationService;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('layouts.app')]
class ExamTaker extends Component
{
    public Exam $exam;

    public ExamAttempt $attempt;

    public int $currentIndex = 0;

    /** @var array<int, string|null> */
    public array $selectedOptions = [];

    /** @var array<int, string|null> */
    public array $essayAnswers = [];

    public ?string $lastSavedAt = null;

    public bool $showSubmitConfirm = false;

    public function mount(Exam $exam, GradeCalculationService $grader): void
    {
        $user = Auth::user();
        $student = $user?->studentProfile;

        abort_unless($student, 403, 'Hanya siswa terdaftar yang dapat mengikuti ujian.');
        abort_unless($exam->is_published, 403, 'Ujian belum dipublikasikan.');
        abort_unless($exam->isStudentEligible($student), 403, 'Anda tidak terdaftar di kelas yang berhak mengikuti ujian ini.');

        $this->exam = $exam->load(['subject', 'classroom', 'questionBank.questions']);

        $attempt = ExamAttempt::query()
            ->where('exam_id', $exam->id)
            ->where('student_id', $student->id)
            ->first();

        if (! $attempt) {
            abort_unless($exam->isWithinSchedule(), 403, 'Ujian hanya dapat dimulai sesuai jadwal yang ditentukan.');

            $questions = $this->exam->questionBank->questions;
            abort_if($questions->isEmpty(), 422, 'Bank soal ujian belum memiliki butir soal.');

            $questionIds = $questions->pluck('id')->all();
            if ($exam->shuffle_questions) {
                shuffle($questionIds);
            }

            $optionOrders = [];
            foreach ($questions as $q) {
                if ($q->type === 'multiple_choice' && is_array($q->options)) {
                    $keys = array_column($q->options, 'key');
                    if ($exam->shuffle_options) {
                        shuffle($keys);
                    }
                    $optionOrders[$q->id] = $keys;
                }
            }

            $startedAt = now();
            $byDuration = $startedAt->copy()->addMinutes($exam->duration_minutes);
            $expiresAt = $byDuration->lt($exam->end_at) ? $byDuration : $exam->end_at;

            $attempt = ExamAttempt::query()->create([
                'exam_id' => $exam->id,
                'student_id' => $student->id,
                'question_order' => $questionIds,
                'option_orders' => $optionOrders,
                'started_at' => $startedAt,
                'expires_at' => $expiresAt,
                'status' => 'in_progress',
                'max_possible_score' => $questions->sum('points'),
            ]);
        }

        // If already submitted/graded, redirect to results dashboard
        if (in_array($attempt->status, ['submitted', 'graded'], true)) {
            $this->redirectRoute('exams.results');

            return;
        }

        // If expired, auto-finalize immediately
        if ($attempt->isExpired()) {
            $grader->finalizeAttempt($attempt);
            $this->redirectRoute('exams.results');

            return;
        }

        $this->attempt = $attempt;
        $this->loadSavedAnswers();
    }

    private function loadSavedAnswers(): void
    {
        $saved = ExamAnswer::query()
            ->where('exam_attempt_id', $this->attempt->id)
            ->get();

        foreach ($saved as $ans) {
            if ($ans->selected_option !== null) {
                $this->selectedOptions[$ans->question_id] = $ans->selected_option;
            }
            if ($ans->essay_answer !== null) {
                $this->essayAnswers[$ans->question_id] = $ans->essay_answer;
            }
        }
    }

    public function goToQuestion(int $index): void
    {
        $total = count($this->attempt->question_order ?? []);
        if ($index >= 0 && $index < $total) {
            $this->currentIndex = $index;
        }
    }

    public function selectOption(int $questionId, string $optionKey, GradeCalculationService $grader): void
    {
        if ($this->checkExpiration($grader)) {
            return;
        }

        $this->selectedOptions[$questionId] = $optionKey;
        $this->persistAnswer($questionId);
    }

    public function autoSave(GradeCalculationService $grader): void
    {
        if ($this->checkExpiration($grader)) {
            return;
        }

        foreach ($this->attempt->question_order ?? [] as $qId) {
            if (array_key_exists($qId, $this->selectedOptions) || array_key_exists($qId, $this->essayAnswers)) {
                $this->persistAnswer((int) $qId);
            }
        }

        $this->lastSavedAt = now()->format('H:i:s');
    }

    private function persistAnswer(int $questionId): void
    {
        if (! in_array($questionId, $this->attempt->question_order ?? [], true)) {
            return;
        }

        ExamAnswer::query()->updateOrCreate(
            [
                'exam_attempt_id' => $this->attempt->id,
                'question_id' => $questionId,
            ],
            [
                'selected_option' => $this->selectedOptions[$questionId] ?? null,
                'essay_answer' => $this->essayAnswers[$questionId] ?? null,
            ]
        );

        $this->lastSavedAt = now()->format('H:i:s');
    }

    public function submitExam(GradeCalculationService $grader): void
    {
        $this->autoSave($grader);

        if ($this->attempt->fresh()->status === 'in_progress') {
            $grader->finalizeAttempt($this->attempt);
        }

        session()->flash('success', 'Jawaban ujian Anda telah berhasil dikumpulkan.');
        $this->redirectRoute('exams.results');
    }

    private function checkExpiration(GradeCalculationService $grader): bool
    {
        if ($this->attempt->isExpired()) {
            $grader->finalizeAttempt($this->attempt);
            session()->flash('success', 'Waktu ujian telah berakhir. Jawaban Anda otomatis dikumpulkan.');
            $this->redirectRoute('exams.results');

            return true;
        }

        return false;
    }

    public function render(): View
    {
        $questionOrder = $this->attempt->question_order ?? [];
        $questionsMap = Question::query()
            ->whereIn('id', $questionOrder)
            ->get(['id', 'question_bank_id', 'type', 'question_text', 'options', 'points']) // Never select correct_option!
            ->keyBy('id');

        $orderedQuestions = collect($questionOrder)
            ->map(fn ($id) => $questionsMap->get($id))
            ->filter()
            ->values();

        $currentQuestion = $orderedQuestions->get($this->currentIndex);
        $currentOptions = [];

        if ($currentQuestion && $currentQuestion->type === 'multiple_choice' && is_array($currentQuestion->options)) {
            $optsByKey = collect($currentQuestion->options)->keyBy('key');
            $order = $this->attempt->option_orders[$currentQuestion->id] ?? array_column($currentQuestion->options, 'key');
            foreach ($order as $key) {
                if ($optsByKey->has($key)) {
                    $currentOptions[] = $optsByKey->get($key);
                }
            }
        }

        return view('livewire.exam.exam-taker', [
            'orderedQuestions' => $orderedQuestions,
            'currentQuestion' => $currentQuestion,
            'currentOptions' => $currentOptions,
            'remainingSeconds' => max(0, (int) now()->diffInSeconds($this->attempt->expires_at, false)),
        ])->title('Ujian: '.$this->exam->title);
    }
}
