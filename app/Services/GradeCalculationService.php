<?php

namespace App\Services;

use App\Models\Classroom;
use App\Models\Exam;
use App\Models\ExamAnswer;
use App\Models\ExamAttempt;
use App\Models\FinalGrade;
use App\Models\GradeWeight;
use App\Models\LmsSubmission;
use App\Models\ReportCard;
use App\Models\Student;
use App\Models\Subject;

class GradeCalculationService
{
    /**
     * Auto-grade all multiple choice questions on an attempt and compute scores.
     */
    public function finalizeAttempt(ExamAttempt $attempt): ExamAttempt
    {
        $exam = $attempt->exam()->with('questionBank.questions')->firstOrFail();
        $questions = $exam->questionBank->questions->keyBy('id');
        $answers = $attempt->answers()->get()->keyBy('question_id');

        $autoScore = 0.0;
        $maxPossible = 0.0;
        $hasEssay = false;

        foreach ($questions as $question) {
            $maxPossible += (float) $question->points;

            /** @var ExamAnswer|null $answer */
            $answer = $answers->get($question->id);

            if ($question->type === 'multiple_choice') {
                $isCorrect = $answer
                    && $answer->selected_option !== null
                    && strtoupper((string) $answer->selected_option) === strtoupper((string) $question->correct_option);

                $pointsAwarded = $isCorrect ? (float) $question->points : 0.0;
                $autoScore += $pointsAwarded;

                if ($answer) {
                    $answer->update([
                        'is_correct' => $isCorrect,
                        'score' => $pointsAwarded,
                    ]);
                } else {
                    ExamAnswer::query()->create([
                        'exam_attempt_id' => $attempt->id,
                        'question_id' => $question->id,
                        'selected_option' => null,
                        'is_correct' => false,
                        'score' => 0,
                    ]);
                }
            } else {
                $hasEssay = true;
            }
        }

        $manualScore = (float) $attempt->answers()
            ->whereHas('question', fn ($q) => $q->where('type', 'essay'))
            ->sum('score');

        $totalScore = $autoScore + $manualScore;
        $percentage = $maxPossible > 0 ? round(($totalScore / $maxPossible) * 100, 2) : 0.0;

        $attempt->update([
            'submitted_at' => $attempt->submitted_at ?? now(),
            'status' => $hasEssay ? 'submitted' : 'graded',
            'auto_score' => $autoScore,
            'manual_score' => $manualScore,
            'total_score' => $totalScore,
            'max_possible_score' => $maxPossible,
            'percentage_score' => $percentage,
            'graded_at' => $hasEssay ? null : now(),
        ]);

        return $attempt->fresh();
    }

    /**
     * Recalculate attempt totals after teacher manually grades essay answers.
     */
    public function recalculateAfterEssayGrading(ExamAttempt $attempt, int $graderUserId): ExamAttempt
    {
        $exam = $attempt->exam()->with('questionBank.questions')->firstOrFail();
        $maxPossible = (float) $exam->questionBank->questions->sum('points');

        $autoScore = (float) $attempt->answers()
            ->whereHas('question', fn ($q) => $q->where('type', 'multiple_choice'))
            ->sum('score');

        $manualScore = (float) $attempt->answers()
            ->whereHas('question', fn ($q) => $q->where('type', 'essay'))
            ->sum('score');

        $totalScore = $autoScore + $manualScore;
        $percentage = $maxPossible > 0 ? round(($totalScore / $maxPossible) * 100, 2) : 0.0;

        $attempt->update([
            'auto_score' => $autoScore,
            'manual_score' => $manualScore,
            'total_score' => $totalScore,
            'max_possible_score' => $maxPossible,
            'percentage_score' => $percentage,
            'status' => 'graded',
            'graded_by' => $graderUserId,
            'graded_at' => now(),
        ]);

        return $attempt->fresh();
    }

    /**
     * Resolve grade weights for a given period and optional subject.
     *
     * @return array{assignment: int, quiz: int, midterm: int, final_exam: int}
     */
    public function resolveWeights(int $academicYearId, int $semesterId, ?int $subjectId = null): array
    {
        $weight = GradeWeight::query()
            ->where('academic_year_id', $academicYearId)
            ->where('semester_id', $semesterId)
            ->where('subject_id', $subjectId)
            ->first()
            ?? GradeWeight::query()
                ->where('academic_year_id', $academicYearId)
                ->where('semester_id', $semesterId)
                ->whereNull('subject_id')
                ->first();

        if (! $weight) {
            return [
                'assignment' => 30,
                'quiz' => 20,
                'midterm' => 25,
                'final_exam' => 25,
            ];
        }

        return [
            'assignment' => $weight->assignment_weight,
            'quiz' => $weight->quiz_weight,
            'midterm' => $weight->midterm_weight,
            'final_exam' => $weight->final_exam_weight,
        ];
    }

    /**
     * Process and store final grades for all enrolled students in a classroom & subject.
     */
    public function processClassSubjectGrades(
        Classroom $classroom,
        Subject $subject,
        int $academicYearId,
        int $semesterId,
    ): int {
        $weights = $this->resolveWeights($academicYearId, $semesterId, $subject->id);

        $students = Student::query()
            ->whereHas('enrollments', function ($q) use ($classroom, $academicYearId, $semesterId) {
                $q->where('classroom_id', $classroom->id)
                    ->where('academic_year_id', $academicYearId)
                    ->where('semester_id', $semesterId)
                    ->where('status', 'aktif');
            })
            ->get();

        $processed = 0;

        foreach ($students as $student) {
            // 1. Average LMS Assignment Score (normalized to 0-100)
            $submissions = LmsSubmission::query()
                ->with('assignment')
                ->where('student_id', $student->id)
                ->whereNotNull('score')
                ->whereHas('assignment.course', function ($q) use ($classroom, $subject, $academicYearId, $semesterId) {
                    $q->where('classroom_id', $classroom->id)
                        ->where('subject_id', $subject->id)
                        ->where('academic_year_id', $academicYearId)
                        ->where('semester_id', $semesterId);
                })
                ->get();

            $assignmentAvg = $submissions->isNotEmpty()
                ? round((float) $submissions->avg(fn (LmsSubmission $s) => $s->assignment->max_score > 0 ? ($s->score / $s->assignment->max_score) * 100 : 0), 2)
                : 0.0;

            // 2. Average Exam scores by type (kuis, uts, uas/ujian)
            $attempts = ExamAttempt::query()
                ->with('exam')
                ->where('student_id', $student->id)
                ->whereIn('status', ['submitted', 'graded'])
                ->whereHas('exam', function ($q) use ($classroom, $subject, $academicYearId, $semesterId) {
                    $q->where('classroom_id', $classroom->id)
                        ->where('subject_id', $subject->id)
                        ->where('academic_year_id', $academicYearId)
                        ->where('semester_id', $semesterId);
                })
                ->get();

            $quizAvg = $this->averageAttemptPercentage($attempts->filter(fn (ExamAttempt $a) => $a->exam->type === 'kuis'));
            $midtermAvg = $this->averageAttemptPercentage($attempts->filter(fn (ExamAttempt $a) => $a->exam->type === 'uts'));
            $finalExamAvg = $this->averageAttemptPercentage($attempts->filter(fn (ExamAttempt $a) => in_array($a->exam->type, ['uas', 'ujian'], true)));

            $finalScore = round(
                ($assignmentAvg * ($weights['assignment'] / 100))
                + ($quizAvg * ($weights['quiz'] / 100))
                + ($midtermAvg * ($weights['midterm'] / 100))
                + ($finalExamAvg * ($weights['final_exam'] / 100)),
                2
            );

            FinalGrade::query()->updateOrCreate(
                [
                    'student_id' => $student->id,
                    'subject_id' => $subject->id,
                    'academic_year_id' => $academicYearId,
                    'semester_id' => $semesterId,
                ],
                [
                    'classroom_id' => $classroom->id,
                    'assignment_score' => $assignmentAvg,
                    'quiz_score' => $quizAvg,
                    'midterm_score' => $midtermAvg,
                    'final_exam_score' => $finalExamAvg,
                    'final_score' => $finalScore,
                    'predicate' => $this->determinePredicate($finalScore),
                    'is_passed' => $finalScore >= $subject->minimum_passing_score,
                ]
            );

            $processed++;
        }

        return $processed;
    }

    /**
     * Generate or refresh report cards for all enrolled students in a classroom for a given period.
     */
    public function generateClassReportCards(Classroom $classroom, int $academicYearId, int $semesterId): int
    {
        $students = Student::query()
            ->whereHas('enrollments', function ($q) use ($classroom, $academicYearId, $semesterId) {
                $q->where('classroom_id', $classroom->id)
                    ->where('academic_year_id', $academicYearId)
                    ->where('semester_id', $semesterId)
                    ->where('status', 'aktif');
            })
            ->get();

        $averages = [];

        foreach ($students as $student) {
            $avg = (float) FinalGrade::query()
                ->where('student_id', $student->id)
                ->where('academic_year_id', $academicYearId)
                ->where('semester_id', $semesterId)
                ->avg('final_score');

            $averages[$student->id] = round($avg, 2);
        }

        arsort($averages);
        $rank = 1;
        $count = 0;

        foreach ($averages as $studentId => $avgScore) {
            $reportNumber = sprintf('RPT-%d-%d-%04d', $academicYearId, $semesterId, $studentId);

            ReportCard::query()->updateOrCreate(
                [
                    'student_id' => $studentId,
                    'academic_year_id' => $academicYearId,
                    'semester_id' => $semesterId,
                ],
                [
                    'classroom_id' => $classroom->id,
                    'report_number' => $reportNumber,
                    'average_score' => $avgScore,
                    'rank_in_class' => $rank++,
                    'issued_at' => now()->toDateString(),
                ]
            );

            $count++;
        }

        return $count;
    }

    public function determinePredicate(float $score): string
    {
        return match (true) {
            $score >= 90 => 'A',
            $score >= 80 => 'B',
            $score >= 70 => 'C',
            default => 'D',
        };
    }

    private function averageAttemptPercentage($attempts): float
    {
        if ($attempts->isEmpty()) {
            return 0.0;
        }

        return round((float) $attempts->avg('percentage_score'), 2);
    }
}
