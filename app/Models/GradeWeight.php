<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'academic_year_id',
    'semester_id',
    'subject_id',
    'assignment_weight',
    'quiz_weight',
    'midterm_weight',
    'final_exam_weight',
])]
class GradeWeight extends Model
{
    use HasFactory;

    protected function casts(): array
    {
        return [
            'assignment_weight' => 'integer',
            'quiz_weight' => 'integer',
            'midterm_weight' => 'integer',
            'final_exam_weight' => 'integer',
        ];
    }

    public function academicYear(): BelongsTo
    {
        return $this->belongsTo(AcademicYear::class);
    }

    public function semester(): BelongsTo
    {
        return $this->belongsTo(Semester::class);
    }

    public function subject(): BelongsTo
    {
        return $this->belongsTo(Subject::class);
    }
}
