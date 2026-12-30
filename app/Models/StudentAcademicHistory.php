<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'student_id',
    'academic_year_id',
    'semester_id',
    'classroom_id',
    'status',
    'average_score',
    'attendance_rate',
    'rank_in_class',
    'homeroom_notes',
    'recorded_at',
])]
class StudentAcademicHistory extends Model
{
    use HasFactory;

    protected function casts(): array
    {
        return [
            'average_score' => 'decimal:2',
            'attendance_rate' => 'decimal:2',
            'rank_in_class' => 'integer',
            'recorded_at' => 'date',
        ];
    }

    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class);
    }

    public function academicYear(): BelongsTo
    {
        return $this->belongsTo(AcademicYear::class);
    }

    public function semester(): BelongsTo
    {
        return $this->belongsTo(Semester::class);
    }

    public function classroom(): BelongsTo
    {
        return $this->belongsTo(Classroom::class);
    }
}
