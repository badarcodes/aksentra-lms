<?php

namespace App\Livewire\Lms;

use App\Models\LmsCourse;
use App\Models\LmsMaterialProgress;
use App\Models\LmsSubmission;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;
use Livewire\Component;

class CourseProgress extends Component
{
    public LmsCourse $course;

    public bool $canManage = false;

    public function render(): View
    {
        $publishedMaterials = $this->course->materials()->where('is_published', true)->get();
        $publishedAssignments = $this->course->assignments()->where('is_published', true)->get();
        $totalMaterials = $publishedMaterials->count();
        $totalAssignments = $publishedAssignments->count();

        if ($this->canManage) {
            $students = $this->course->enrolledStudents();
            $rows = $students->map(function ($student) use ($publishedMaterials, $publishedAssignments, $totalMaterials, $totalAssignments) {
                $completedCount = LmsMaterialProgress::query()
                    ->where('student_id', $student->id)
                    ->whereIn('material_id', $publishedMaterials->pluck('id'))
                    ->where('is_completed', true)
                    ->count();

                $submissions = LmsSubmission::query()
                    ->where('student_id', $student->id)
                    ->whereIn('assignment_id', $publishedAssignments->pluck('id'))
                    ->get();

                $gradedScores = $submissions->whereNotNull('score')->pluck('score');

                return [
                    'student' => $student,
                    'completed_materials' => $completedCount,
                    'total_materials' => $totalMaterials,
                    'percentage' => $totalMaterials > 0 ? (int) round(($completedCount / $totalMaterials) * 100) : 0,
                    'submitted_assignments' => $submissions->count(),
                    'total_assignments' => $totalAssignments,
                    'average_score' => $gradedScores->isNotEmpty() ? round((float) $gradedScores->avg(), 2) : null,
                ];
            });

            return view('livewire.lms.course-progress', [
                'studentRows' => $rows,
                'myMaterials' => collect(),
                'myCompletedIds' => [],
                'myProgress' => null,
            ]);
        }

        $student = Auth::user()?->studentProfile;
        $completedIds = $student
            ? LmsMaterialProgress::query()
                ->where('student_id', $student->id)
                ->whereIn('material_id', $publishedMaterials->pluck('id'))
                ->where('is_completed', true)
                ->pluck('material_id')
                ->all()
            : [];

        $myProgress = $student ? $this->course->studentProgress($student) : ['completed' => 0, 'total' => 0, 'percentage' => 0];

        return view('livewire.lms.course-progress', [
            'studentRows' => collect(),
            'myMaterials' => $publishedMaterials,
            'myCompletedIds' => $completedIds,
            'myProgress' => $myProgress,
        ]);
    }
}
