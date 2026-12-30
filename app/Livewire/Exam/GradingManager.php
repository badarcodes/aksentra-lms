<?php

namespace App\Livewire\Exam;

use App\Models\AcademicYear;
use App\Models\Classroom;
use App\Models\FinalGrade;
use App\Models\GradeWeight;
use App\Models\Semester;
use App\Models\Subject;
use App\Services\GradeCalculationService;
use Illuminate\View\View;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('layouts.app')]
#[Title('Penilaian & Pengolahan Nilai Akhir')]
class GradingManager extends Component
{
    use WithPagination;

    public string $activeTab = 'grades'; // grades | weights

    public string $academic_year_id = '';

    public string $semester_id = '';

    public string $classroom_id = '';

    public string $subject_id = '';

    // Weight configuration form
    public string $weight_subject_id = '';

    public int $assignment_weight = 30;

    public int $quiz_weight = 20;

    public int $midterm_weight = 25;

    public int $final_exam_weight = 25;

    public function mount(): void
    {
        $this->academic_year_id = (string) (AcademicYear::query()->where('is_active', true)->value('id') ?? '');
        $this->semester_id = (string) (Semester::query()->where('is_active', true)->value('id') ?? '');
        $this->classroom_id = (string) (Classroom::query()->orderBy('id')->value('id') ?? '');
        $this->subject_id = (string) (Subject::query()->orderBy('id')->value('id') ?? '');
    }

    public function saveWeight(): void
    {
        $this->validate([
            'academic_year_id' => ['required', 'exists:academic_years,id'],
            'semester_id' => ['required', 'exists:semesters,id'],
            'weight_subject_id' => ['nullable', 'exists:subjects,id'],
            'assignment_weight' => ['required', 'integer', 'min:0', 'max:100'],
            'quiz_weight' => ['required', 'integer', 'min:0', 'max:100'],
            'midterm_weight' => ['required', 'integer', 'min:0', 'max:100'],
            'final_exam_weight' => ['required', 'integer', 'min:0', 'max:100'],
        ]);

        $total = $this->assignment_weight + $this->quiz_weight + $this->midterm_weight + $this->final_exam_weight;
        if ($total !== 100) {
            $this->addError('assignment_weight', "Total bobot harus tepat 100% (saat ini {$total}%).");

            return;
        }

        GradeWeight::query()->updateOrCreate(
            [
                'academic_year_id' => $this->academic_year_id,
                'semester_id' => $this->semester_id,
                'subject_id' => $this->weight_subject_id ?: null,
            ],
            [
                'assignment_weight' => $this->assignment_weight,
                'quiz_weight' => $this->quiz_weight,
                'midterm_weight' => $this->midterm_weight,
                'final_exam_weight' => $this->final_exam_weight,
            ]
        );

        session()->flash('success', 'Komponen dan bobot penilaian berhasil disimpan.');
    }

    public function processGrades(GradeCalculationService $calculator): void
    {
        $this->validate([
            'academic_year_id' => ['required', 'exists:academic_years,id'],
            'semester_id' => ['required', 'exists:semesters,id'],
            'classroom_id' => ['required', 'exists:classrooms,id'],
            'subject_id' => ['required', 'exists:subjects,id'],
        ]);

        $classroom = Classroom::query()->findOrFail($this->classroom_id);
        $subject = Subject::query()->findOrFail($this->subject_id);

        $count = $calculator->processClassSubjectGrades(
            $classroom,
            $subject,
            (int) $this->academic_year_id,
            (int) $this->semester_id
        );

        session()->flash('success', "Nilai akhir untuk {$count} siswa pada {$classroom->name} ({$subject->name}) berhasil dihitung & diperbarui.");
    }

    public function render(): View
    {
        $grades = FinalGrade::query()
            ->with(['student', 'subject', 'classroom'])
            ->when($this->academic_year_id !== '', fn ($q) => $q->where('academic_year_id', $this->academic_year_id))
            ->when($this->semester_id !== '', fn ($q) => $q->where('semester_id', $this->semester_id))
            ->when($this->classroom_id !== '', fn ($q) => $q->where('classroom_id', $this->classroom_id))
            ->when($this->subject_id !== '', fn ($q) => $q->where('subject_id', $this->subject_id))
            ->orderByDesc('final_score')
            ->paginate(15);

        $weights = GradeWeight::query()
            ->with(['academicYear', 'semester', 'subject'])
            ->latest('id')
            ->get();

        return view('livewire.exam.grading-manager', [
            'grades' => $grades,
            'weights' => $weights,
            'academicYears' => AcademicYear::query()->orderByDesc('start_date')->get(),
            'semesters' => Semester::query()->orderByDesc('start_date')->get(),
            'classrooms' => Classroom::query()->orderBy('grade_level')->orderBy('name')->get(),
            'subjects' => Subject::query()->where('is_active', true)->orderBy('name')->get(),
        ]);
    }
}
