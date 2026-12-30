<?php

namespace App\Models;

use App\Models\Concerns\RecordsActivity;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'student_id',
    'classroom_id',
    'academic_year_id',
    'semester_id',
    'report_number',
    'average_score',
    'rank_in_class',
    'sick_days',
    'permission_days',
    'absent_days',
    'conduct_grade',
    'promotion_status',
    'homeroom_notes',
    'issued_at',
    'is_published',
])]
class ReportCard extends Model
{
    use HasFactory, RecordsActivity;

    protected function casts(): array
    {
        return [
            'average_score' => 'decimal:2',
            'rank_in_class' => 'integer',
            'sick_days' => 'integer',
            'permission_days' => 'integer',
            'absent_days' => 'integer',
            'issued_at' => 'date',
            'is_published' => 'boolean',
        ];
    }

    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class);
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
