<?php

namespace App\Models;

use App\Models\Concerns\RecordsActivity;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable([
    'course_id',
    'question_bank_id',
    'classroom_id',
    'subject_id',
    'academic_year_id',
    'semester_id',
    'created_by',
    'title',
    'type',
    'description',
    'start_at',
    'end_at',
    'duration_minutes',
    'shuffle_questions',
    'shuffle_options',
    'show_result_immediately',
    'passing_score',
    'is_published',
])]
class Exam extends Model
{
    use HasFactory, RecordsActivity;

    protected function casts(): array
    {
        return [
            'start_at' => 'datetime',
            'end_at' => 'datetime',
            'duration_minutes' => 'integer',
            'shuffle_questions' => 'boolean',
            'shuffle_options' => 'boolean',
            'show_result_immediately' => 'boolean',
            'passing_score' => 'integer',
            'is_published' => 'boolean',
        ];
    }

    public function course(): BelongsTo
    {
        return $this->belongsTo(LmsCourse::class, 'course_id');
    }

    public function questionBank(): BelongsTo
    {
        return $this->belongsTo(QuestionBank::class);
    }

    public function classroom(): BelongsTo
    {
        return $this->belongsTo(Classroom::class);
    }

    public function subject(): BelongsTo
    {
        return $this->belongsTo(Subject::class);
    }

    public function academicYear(): BelongsTo
    {
        return $this->belongsTo(AcademicYear::class);
    }

    public function semester(): BelongsTo
    {
        return $this->belongsTo(Semester::class);
    }

    public function author(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function attempts(): HasMany
    {
        return $this->hasMany(ExamAttempt::class);
    }

    public function isWithinSchedule(): bool
    {
        $now = now();

        return $this->is_published && $now->between($this->start_at, $this->end_at);
    }

    public function scheduleStatus(): string
    {
        $now = now();
        if (! $this->is_published) {
            return 'draft';
        }
        if ($now->lt($this->start_at)) {
            return 'upcoming';
        }
        if ($now->gt($this->end_at)) {
            return 'closed';
        }

        return 'ongoing';
    }

    /**
     * Strictly verify that a student is actively enrolled in the exam's classroom and period.
     */
    public function isStudentEligible(Student $student): bool
    {
        return StudentClassEnrollment::query()
            ->where('student_id', $student->id)
            ->where('classroom_id', $this->classroom_id)
            ->where('academic_year_id', $this->academic_year_id)
            ->where('semester_id', $this->semester_id)
            ->where('status', 'aktif')
            ->exists();
    }
}
