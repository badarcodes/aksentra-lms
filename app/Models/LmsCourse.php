<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable([
    'teaching_assignment_id',
    'classroom_id',
    'subject_id',
    'staff_id',
    'academic_year_id',
    'semester_id',
    'code',
    'title',
    'description',
    'cover_color',
    'is_active',
])]
class LmsCourse extends Model
{
    use HasFactory;

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
        ];
    }

    public function teachingAssignment(): BelongsTo
    {
        return $this->belongsTo(TeachingAssignment::class);
    }

    public function classroom(): BelongsTo
    {
        return $this->belongsTo(Classroom::class);
    }

    public function subject(): BelongsTo
    {
        return $this->belongsTo(Subject::class);
    }

    public function teacher(): BelongsTo
    {
        return $this->belongsTo(Staff::class, 'staff_id');
    }

    public function academicYear(): BelongsTo
    {
        return $this->belongsTo(AcademicYear::class);
    }

    public function semester(): BelongsTo
    {
        return $this->belongsTo(Semester::class);
    }

    public function materials(): HasMany
    {
        return $this->hasMany(LmsMaterial::class, 'course_id')
            ->orderBy('chapter_number')
            ->orderBy('meeting_number')
            ->orderBy('id');
    }

    public function assignments(): HasMany
    {
        return $this->hasMany(LmsAssignment::class, 'course_id')->orderBy('due_at');
    }

    public function discussions(): HasMany
    {
        return $this->hasMany(LmsDiscussion::class, 'course_id')
            ->orderByDesc('is_pinned')
            ->latest();
    }

    /**
     * Enrolled students for this course's classroom and academic period.
     */
    public function enrolledStudents()
    {
        return Student::query()
            ->whereHas('enrollments', function ($q) {
                $q->where('classroom_id', $this->classroom_id)
                    ->where('academic_year_id', $this->academic_year_id)
                    ->where('semester_id', $this->semester_id)
                    ->where('status', 'aktif');
            })
            ->with('user')
            ->orderBy('full_name')
            ->get();
    }

    /**
     * Calculate learning progress percentage for a specific student.
     *
     * @return array{completed: int, total: int, percentage: int}
     */
    public function studentProgress(Student $student): array
    {
        $publishedIds = $this->materials()
            ->where('is_published', true)
            ->pluck('id');

        $total = $publishedIds->count();
        if ($total === 0) {
            return ['completed' => 0, 'total' => 0, 'percentage' => 0];
        }

        $completed = LmsMaterialProgress::query()
            ->whereIn('material_id', $publishedIds)
            ->where('student_id', $student->id)
            ->where('is_completed', true)
            ->count();

        return [
            'completed' => $completed,
            'total' => $total,
            'percentage' => (int) round(($completed / $total) * 100),
        ];
    }

    /**
     * Verify whether a given user can access this online course.
     */
    public function isAccessibleBy(User $user): bool
    {
        if ($user->isSuperAdmin() || $user->hasRole(Role::ACADEMIC_ADMIN)) {
            return true;
        }

        if ($user->hasPermission('courses.manage')) {
            $staff = $user->staffProfile;
            if (! $staff) {
                return true;
            }

            return $this->staff_id === $staff->id;
        }

        $student = $user->studentProfile;
        if (! $student) {
            return false;
        }

        return StudentClassEnrollment::query()
            ->where('student_id', $student->id)
            ->where('classroom_id', $this->classroom_id)
            ->where('academic_year_id', $this->academic_year_id)
            ->where('semester_id', $this->semester_id)
            ->where('status', 'aktif')
            ->exists();
    }
}
