<?php

namespace App\Livewire\Academic;

use App\Models\AcademicYear;
use App\Models\Classroom;
use App\Models\Curriculum;
use Illuminate\Database\QueryException;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('layouts.app')]
#[Title('Kelas & Rombongan Belajar')]
class ClassroomsManager extends Component
{
    use WithPagination;

    public string $search = '';

    public string $academicYearFilter = '';

    public string $gradeFilter = '';

    public bool $showFormModal = false;

    public bool $showDetailModal = false;

    public bool $showDeleteModal = false;

    public ?int $editingId = null;

    public ?int $deletingId = null;

    public ?Classroom $detailClassroom = null;

    public string $academic_year_id = '';

    public string $curriculum_id = '';

    public string $code = '';

    public string $name = '';

    public string $grade_level = 'X';

    public string $major = '';

    public string $room_name = '';

    public int $capacity = 36;

    public bool $is_active = true;

    public function updatedSearch(): void
    {
        $this->resetPage();
    }

    public function updatedAcademicYearFilter(): void
    {
        $this->resetPage();
    }

    public function updatedGradeFilter(): void
    {
        $this->resetPage();
    }

    public function resetFilters(): void
    {
        $this->reset(['search', 'academicYearFilter', 'gradeFilter']);
        $this->resetPage();
    }

    public function openCreate(): void
    {
        $this->resetForm();
        $this->academic_year_id = (string) (AcademicYear::query()->where('is_active', true)->value('id') ?? '');
        $this->curriculum_id = (string) (Curriculum::query()->where('is_active', true)->value('id') ?? '');
        $this->showFormModal = true;
    }

    public function openEdit(int $id): void
    {
        $classroom = Classroom::query()->findOrFail($id);
        $this->editingId = $classroom->id;
        $this->academic_year_id = (string) $classroom->academic_year_id;
        $this->curriculum_id = (string) ($classroom->curriculum_id ?? '');
        $this->code = $classroom->code;
        $this->name = $classroom->name;
        $this->grade_level = $classroom->grade_level;
        $this->major = (string) $classroom->major;
        $this->room_name = (string) $classroom->room_name;
        $this->capacity = $classroom->capacity;
        $this->is_active = $classroom->is_active;

        $this->resetValidation();
        $this->showFormModal = true;
    }

    public function showDetail(int $id): void
    {
        $this->detailClassroom = Classroom::query()
            ->with(['academicYear', 'curriculum', 'enrollments.student', 'homeroomAssignments.teacher'])
            ->withCount('enrollments')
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
        $this->detailClassroom = null;
        $this->deletingId = null;
        $this->resetValidation();
    }

    public function save(): void
    {
        $validated = $this->validate([
            'academic_year_id' => ['required', 'exists:academic_years,id'],
            'curriculum_id' => ['nullable', 'exists:curricula,id'],
            'code' => [
                'required', 'string', 'max:30',
                Rule::unique('classrooms', 'code')
                    ->where('academic_year_id', $this->academic_year_id)
                    ->ignore($this->editingId),
            ],
            'name' => [
                'required', 'string', 'max:100',
                Rule::unique('classrooms', 'name')
                    ->where('academic_year_id', $this->academic_year_id)
                    ->ignore($this->editingId),
            ],
            'grade_level' => ['required', 'string', 'max:30'],
            'major' => ['nullable', 'string', 'max:100'],
            'room_name' => ['nullable', 'string', 'max:60'],
            'capacity' => ['required', 'integer', 'min:1', 'max:200'],
            'is_active' => ['boolean'],
        ], [
            'code.unique' => 'Kode kelas sudah digunakan pada tahun ajaran tersebut.',
            'name.unique' => 'Nama kelas sudah digunakan pada tahun ajaran tersebut.',
        ]);

        $validated['curriculum_id'] = $validated['curriculum_id'] ?: null;
        $validated['is_active'] = $this->is_active;

        if ($this->editingId) {
            Classroom::query()->findOrFail($this->editingId)->update($validated);
            session()->flash('success', 'Data kelas & rombongan belajar berhasil diperbarui.');
        } else {
            Classroom::query()->create($validated);
            session()->flash('success', 'Kelas & rombongan belajar baru berhasil ditambahkan.');
        }

        $this->closeModals();
        $this->resetForm();
    }

    public function delete(): void
    {
        if (! $this->deletingId) {
            return;
        }

        try {
            Classroom::query()->findOrFail($this->deletingId)->delete();
            session()->flash('success', 'Data kelas berhasil dihapus.');
        } catch (QueryException) {
            session()->flash('error', 'Kelas tidak dapat dihapus karena masih memiliki siswa, guru pengajar, atau wali kelas.');
        }

        $this->closeModals();
    }

    private function resetForm(): void
    {
        $this->reset(['editingId', 'academic_year_id', 'curriculum_id', 'code', 'name', 'major', 'room_name']);
        $this->grade_level = 'X';
        $this->capacity = 36;
        $this->is_active = true;
        $this->resetValidation();
    }

    public function render(): View
    {
        $classrooms = Classroom::query()
            ->with(['academicYear', 'curriculum'])
            ->withCount('enrollments')
            ->when($this->search !== '', function ($query) {
                $term = '%'.$this->search.'%';
                $query->where(function ($q) use ($term) {
                    $q->where('code', 'like', $term)
                        ->orWhere('name', 'like', $term)
                        ->orWhere('major', 'like', $term)
                        ->orWhere('room_name', 'like', $term);
                });
            })
            ->when($this->academicYearFilter !== '', fn ($q) => $q->where('academic_year_id', $this->academicYearFilter))
            ->when($this->gradeFilter !== '', fn ($q) => $q->where('grade_level', $this->gradeFilter))
            ->orderBy('grade_level')
            ->orderBy('name')
            ->paginate(10);

        return view('livewire.academic.classrooms-manager', [
            'classrooms' => $classrooms,
            'academicYears' => AcademicYear::query()->orderByDesc('start_date')->get(),
            'curricula' => Curriculum::query()->orderBy('name')->get(),
        ]);
    }
}
