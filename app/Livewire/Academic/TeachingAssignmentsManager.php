<?php

namespace App\Livewire\Academic;

use App\Models\AcademicYear;
use App\Models\Classroom;
use App\Models\Curriculum;
use App\Models\Semester;
use App\Models\Staff;
use App\Models\Subject;
use App\Models\TeachingAssignment;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('layouts.app')]
#[Title('Penempatan Guru pada Mapel & Kelas')]
class TeachingAssignmentsManager extends Component
{
    use WithPagination;

    public string $search = '';

    public string $academicYearFilter = '';

    public string $semesterFilter = '';

    public string $classroomFilter = '';

    public bool $showFormModal = false;

    public bool $showDetailModal = false;

    public bool $showDeleteModal = false;

    public ?int $editingId = null;

    public ?int $deletingId = null;

    public ?TeachingAssignment $detailAssignment = null;

    public string $staff_id = '';

    public string $subject_id = '';

    public string $classroom_id = '';

    public string $academic_year_id = '';

    public string $semester_id = '';

    public string $curriculum_id = '';

    public int $hours_per_week = 2;

    public bool $is_active = true;

    public string $notes = '';

    public function updatedSearch(): void
    {
        $this->resetPage();
    }

    public function updatedAcademicYearFilter(): void
    {
        $this->resetPage();
    }

    public function updatedSemesterFilter(): void
    {
        $this->resetPage();
    }

    public function updatedClassroomFilter(): void
    {
        $this->resetPage();
    }

    public function resetFilters(): void
    {
        $this->reset(['search', 'academicYearFilter', 'semesterFilter', 'classroomFilter']);
        $this->resetPage();
    }

    public function openCreate(): void
    {
        $this->reset(['editingId', 'staff_id', 'subject_id', 'classroom_id', 'notes']);
        $this->academic_year_id = (string) (AcademicYear::query()->where('is_active', true)->value('id') ?? '');
        $this->semester_id = (string) (Semester::query()->where('is_active', true)->value('id') ?? '');
        $this->curriculum_id = (string) (Curriculum::query()->where('is_active', true)->value('id') ?? '');
        $this->hours_per_week = 2;
        $this->is_active = true;
        $this->resetValidation();
        $this->showFormModal = true;
    }

    public function openEdit(int $id): void
    {
        $item = TeachingAssignment::query()->findOrFail($id);
        $this->editingId = $item->id;
        $this->staff_id = (string) $item->staff_id;
        $this->subject_id = (string) $item->subject_id;
        $this->classroom_id = (string) $item->classroom_id;
        $this->academic_year_id = (string) $item->academic_year_id;
        $this->semester_id = (string) $item->semester_id;
        $this->curriculum_id = (string) ($item->curriculum_id ?? '');
        $this->hours_per_week = $item->hours_per_week;
        $this->is_active = $item->is_active;
        $this->notes = (string) $item->notes;
        $this->resetValidation();
        $this->showFormModal = true;
    }

    public function showDetail(int $id): void
    {
        $this->detailAssignment = TeachingAssignment::query()
            ->with(['teacher', 'subject', 'classroom', 'academicYear', 'semester', 'curriculum'])
            ->findOrFail($id);
        $this->showDetailModal = true;
    }

    public function confirmDelete(int $id): void
    {
        $this->deletingId = $id;
        $this->showDeleteModal = true;
    }

    public function closeModals(): void
    {
        $this->showFormModal = false;
        $this->showDetailModal = false;
        $this->showDeleteModal = false;
        $this->detailAssignment = null;
        $this->deletingId = null;
        $this->resetValidation();
    }

    public function save(): void
    {
        $validated = $this->validate([
            'staff_id' => ['required', 'exists:staff,id'],
            'subject_id' => [
                'required', 'exists:subjects,id',
                Rule::unique('teaching_assignments', 'subject_id')
                    ->where('classroom_id', $this->classroom_id)
                    ->where('academic_year_id', $this->academic_year_id)
                    ->where('semester_id', $this->semester_id)
                    ->ignore($this->editingId),
            ],
            'classroom_id' => ['required', 'exists:classrooms,id'],
            'academic_year_id' => ['required', 'exists:academic_years,id'],
            'semester_id' => ['required', 'exists:semesters,id'],
            'curriculum_id' => ['nullable', 'exists:curricula,id'],
            'hours_per_week' => ['required', 'integer', 'min:1', 'max:40'],
            'is_active' => ['boolean'],
            'notes' => ['nullable', 'string', 'max:500'],
        ], [
            'subject_id.unique' => 'Mata pelajaran ini sudah memiliki guru pengajar pada kelas, tahun ajaran, dan semester yang sama.',
        ]);

        $validated['curriculum_id'] = $validated['curriculum_id'] ?: null;
        $validated['notes'] = $validated['notes'] ?: null;
        $validated['is_active'] = $this->is_active;

        if ($this->editingId) {
            TeachingAssignment::query()->findOrFail($this->editingId)->update($validated);
            session()->flash('success', 'Penempatan guru mengajar berhasil diperbarui.');
        } else {
            TeachingAssignment::query()->create($validated);
            session()->flash('success', 'Penempatan guru mengajar berhasil ditambahkan.');
        }

        $this->closeModals();
    }

    public function delete(): void
    {
        if (! $this->deletingId) {
            return;
        }

        TeachingAssignment::query()->findOrFail($this->deletingId)->delete();
        session()->flash('success', 'Penempatan guru mengajar berhasil dihapus.');
        $this->closeModals();
    }

    public function render(): View
    {
        $assignments = TeachingAssignment::query()
            ->with(['teacher', 'subject', 'classroom', 'academicYear', 'semester', 'curriculum'])
            ->when($this->search !== '', function ($q) {
                $term = '%'.$this->search.'%';
                $q->whereHas('teacher', fn ($tq) => $tq->where('full_name', 'like', $term))
                    ->orWhereHas('subject', fn ($sq) => $sq->where('name', 'like', $term)->orWhere('code', 'like', $term))
                    ->orWhereHas('classroom', fn ($cq) => $cq->where('name', 'like', $term));
            })
            ->when($this->academicYearFilter !== '', fn ($q) => $q->where('academic_year_id', $this->academicYearFilter))
            ->when($this->semesterFilter !== '', fn ($q) => $q->where('semester_id', $this->semesterFilter))
            ->when($this->classroomFilter !== '', fn ($q) => $q->where('classroom_id', $this->classroomFilter))
            ->latest('id')
            ->paginate(10);

        return view('livewire.academic.teaching-assignments-manager', [
            'assignments' => $assignments,
            'teachers' => Staff::query()->where('staff_type', 'guru')->where('is_active', true)->orderBy('full_name')->get(),
            'subjects' => Subject::query()->where('is_active', true)->orderBy('name')->get(),
            'classrooms' => Classroom::query()->with('academicYear')->orderBy('grade_level')->orderBy('name')->get(),
            'academicYears' => AcademicYear::query()->orderByDesc('start_date')->get(),
            'semesters' => Semester::query()->orderByDesc('start_date')->get(),
            'curricula' => Curriculum::query()->orderBy('name')->get(),
        ]);
    }
}
