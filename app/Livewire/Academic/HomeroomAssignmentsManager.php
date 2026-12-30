<?php

namespace App\Livewire\Academic;

use App\Models\AcademicYear;
use App\Models\Classroom;
use App\Models\HomeroomAssignment;
use App\Models\Semester;
use App\Models\Staff;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('layouts.app')]
#[Title('Pengelolaan Wali Kelas')]
class HomeroomAssignmentsManager extends Component
{
    use WithPagination;

    public string $search = '';

    public string $academicYearFilter = '';

    public string $semesterFilter = '';

    public bool $showFormModal = false;

    public bool $showDetailModal = false;

    public bool $showDeleteModal = false;

    public ?int $editingId = null;

    public ?int $deletingId = null;

    public ?HomeroomAssignment $detailHomeroom = null;

    public string $classroom_id = '';

    public string $staff_id = '';

    public string $academic_year_id = '';

    public string $semester_id = '';

    public string $assigned_at = '';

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

    public function resetFilters(): void
    {
        $this->reset(['search', 'academicYearFilter', 'semesterFilter']);
        $this->resetPage();
    }

    public function openCreate(): void
    {
        $this->reset(['editingId', 'classroom_id', 'staff_id', 'notes']);
        $this->academic_year_id = (string) (AcademicYear::query()->where('is_active', true)->value('id') ?? '');
        $this->semester_id = (string) (Semester::query()->where('is_active', true)->value('id') ?? '');
        $this->assigned_at = date('Y-m-d');
        $this->is_active = true;
        $this->resetValidation();
        $this->showFormModal = true;
    }

    public function openEdit(int $id): void
    {
        $item = HomeroomAssignment::query()->findOrFail($id);
        $this->editingId = $item->id;
        $this->classroom_id = (string) $item->classroom_id;
        $this->staff_id = (string) $item->staff_id;
        $this->academic_year_id = (string) $item->academic_year_id;
        $this->semester_id = (string) $item->semester_id;
        $this->assigned_at = $item->assigned_at?->format('Y-m-d') ?? '';
        $this->is_active = $item->is_active;
        $this->notes = (string) $item->notes;
        $this->resetValidation();
        $this->showFormModal = true;
    }

    public function showDetail(int $id): void
    {
        $this->detailHomeroom = HomeroomAssignment::query()
            ->with(['classroom', 'teacher', 'academicYear', 'semester'])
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
        $this->detailHomeroom = null;
        $this->deletingId = null;
        $this->resetValidation();
    }

    public function save(): void
    {
        $validated = $this->validate([
            'classroom_id' => [
                'required', 'exists:classrooms,id',
                Rule::unique('homeroom_assignments', 'classroom_id')
                    ->where('academic_year_id', $this->academic_year_id)
                    ->where('semester_id', $this->semester_id)
                    ->ignore($this->editingId),
            ],
            'staff_id' => ['required', 'exists:staff,id'],
            'academic_year_id' => ['required', 'exists:academic_years,id'],
            'semester_id' => ['required', 'exists:semesters,id'],
            'assigned_at' => ['nullable', 'date'],
            'is_active' => ['boolean'],
            'notes' => ['nullable', 'string', 'max:500'],
        ], [
            'classroom_id.unique' => 'Kelas ini sudah memiliki wali kelas pada tahun ajaran dan semester yang dipilih.',
        ]);

        $validated['assigned_at'] = $validated['assigned_at'] ?: null;
        $validated['notes'] = $validated['notes'] ?: null;
        $validated['is_active'] = $this->is_active;

        if ($this->editingId) {
            HomeroomAssignment::query()->findOrFail($this->editingId)->update($validated);
            session()->flash('success', 'Data wali kelas berhasil diperbarui.');
        } else {
            HomeroomAssignment::query()->create($validated);
            session()->flash('success', 'Wali kelas berhasil ditetapkan.');
        }

        $this->closeModals();
    }

    public function delete(): void
    {
        if (! $this->deletingId) {
            return;
        }

        HomeroomAssignment::query()->findOrFail($this->deletingId)->delete();
        session()->flash('success', 'Penetapan wali kelas berhasil dihapus.');
        $this->closeModals();
    }

    public function render(): View
    {
        $homerooms = HomeroomAssignment::query()
            ->with(['classroom', 'teacher', 'academicYear', 'semester'])
            ->when($this->search !== '', function ($q) {
                $term = '%'.$this->search.'%';
                $q->whereHas('teacher', fn ($tq) => $tq->where('full_name', 'like', $term))
                    ->orWhereHas('classroom', fn ($cq) => $cq->where('name', 'like', $term));
            })
            ->when($this->academicYearFilter !== '', fn ($q) => $q->where('academic_year_id', $this->academicYearFilter))
            ->when($this->semesterFilter !== '', fn ($q) => $q->where('semester_id', $this->semesterFilter))
            ->latest('id')
            ->paginate(10);

        return view('livewire.academic.homeroom-assignments-manager', [
            'homerooms' => $homerooms,
            'teachers' => Staff::query()->where('staff_type', 'guru')->where('is_active', true)->orderBy('full_name')->get(),
            'classrooms' => Classroom::query()->with('academicYear')->orderBy('grade_level')->orderBy('name')->get(),
            'academicYears' => AcademicYear::query()->orderByDesc('start_date')->get(),
            'semesters' => Semester::query()->orderByDesc('start_date')->get(),
        ]);
    }
}
