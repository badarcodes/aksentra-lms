<?php

namespace App\Models;

use App\Models\Concerns\RecordsActivity;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'student_id',
    'subject_id',
    'classroom_id',
    'academic_year_id',
    'semester_id',
    'assignment_score',
    'quiz_score',
    'midterm_score',
    'final_exam_score',
    'final_score',
    'predicate',
    'is_passed',
    'teacher_notes',
])]
class FinalGrade extends Model
{
    use HasFactory, RecordsActivity;

    protected function casts(): array
    {
        return [
            'assignment_score' => 'decimal:2',
            'quiz_score' => 'decimal:2',
            'midterm_score' => 'decimal:2',
            'final_exam_score' => 'decimal:2',
            'final_score' => 'decimal:2',
            'is_passed' => 'boolean',
        ];
    }

    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class);
    }

    public function subject(): BelongsTo
    {
        return $this->belongsTo(Subject::class);
    }

    public function classroom(): BelongsTo
    {
        return $this->belongsTo(Classroom::class);
    }

    public function academicYear(): BelongsTo
    {
        return $this->belongsTo(AcademicYear::class);
    }

    public function semester(): BelongsTo
    {
        return $this->belongsTo(Semester::class);
    }
}
