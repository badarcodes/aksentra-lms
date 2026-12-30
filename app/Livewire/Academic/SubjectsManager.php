<?php

namespace App\Livewire\Academic;

use App\Models\Subject;
use Illuminate\Database\QueryException;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('layouts.app')]
#[Title('Mata Pelajaran')]
class SubjectsManager extends Component
{
    use WithPagination;

    public string $search = '';

    public string $categoryFilter = '';

    public string $gradeFilter = '';

    public bool $showFormModal = false;

    public bool $showDetailModal = false;

    public bool $showDeleteModal = false;

    public ?int $editingId = null;

    public ?int $deletingId = null;

    public ?Subject $detailSubject = null;

    public string $code = '';

    public string $name = '';

    public string $category = 'Wajib';

    public string $grade_level = 'X';

    public int $minimum_passing_score = 75;

    public int $hours_per_week = 2;

    public string $description = '';

    public bool $is_active = true;

    public function updatedSearch(): void
    {
        $this->resetPage();
    }

    public function updatedCategoryFilter(): void
    {
        $this->resetPage();
    }

    public function updatedGradeFilter(): void
    {
        $this->resetPage();
    }

    public function resetFilters(): void
    {
        $this->reset(['search', 'categoryFilter', 'gradeFilter']);
        $this->resetPage();
    }

    public function openCreate(): void
    {
        $this->resetForm();
        $this->showFormModal = true;
    }

    public function openEdit(int $id): void
    {
        $subject = Subject::query()->findOrFail($id);
        $this->editingId = $subject->id;
        $this->code = $subject->code;
        $this->name = $subject->name;
        $this->category = $subject->category;
        $this->grade_level = (string) $subject->grade_level;
        $this->minimum_passing_score = $subject->minimum_passing_score;
        $this->hours_per_week = $subject->hours_per_week;
        $this->description = (string) $subject->description;
        $this->is_active = $subject->is_active;

        $this->resetValidation();
        $this->showFormModal = true;
    }

    public function showDetail(int $id): void
    {
        $this->detailSubject = Subject::query()
            ->with(['curricula', 'teachingAssignments.teacher', 'teachingAssignments.classroom'])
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
        $this->detailSubject = null;
        $this->deletingId = null;
        $this->resetValidation();
    }

    public function save(): void
    {
        $validated = $this->validate([
            'code' => ['required', 'string', 'max:30', Rule::unique('subjects', 'code')->ignore($this->editingId)],
            'name' => [
                'required', 'string', 'max:150',
                Rule::unique('subjects', 'name')
                    ->where(fn ($query) => $query->where('grade_level', $this->grade_level ?: null))
                    ->ignore($this->editingId),
            ],
            'category' => ['required', 'string', 'max:60'],
            'grade_level' => ['nullable', 'string', 'max:30'],
            'minimum_passing_score' => ['required', 'integer', 'min:0', 'max:100'],
            'hours_per_week' => ['required', 'integer', 'min:1', 'max:40'],
            'description' => ['nullable', 'string', 'max:500'],
            'is_active' => ['boolean'],
        ], [
            'code.unique' => 'Kode mata pelajaran sudah digunakan.',
            'name.unique' => 'Mata pelajaran dengan nama dan tingkat yang sama sudah terdaftar.',
        ]);

        $validated['grade_level'] = $validated['grade_level'] ?: null;
        $validated['description'] = $validated['description'] ?: null;
        $validated['is_active'] = $this->is_active;

        if ($this->editingId) {
            Subject::query()->findOrFail($this->editingId)->update($validated);
            session()->flash('success', 'Data mata pelajaran berhasil diperbarui.');
        } else {
            Subject::query()->create($validated);
            session()->flash('success', 'Mata pelajaran baru berhasil ditambahkan.');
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
            Subject::query()->findOrFail($this->deletingId)->delete();
            session()->flash('success', 'Mata pelajaran berhasil dihapus.');
        } catch (QueryException) {
            session()->flash('error', 'Mata pelajaran tidak dapat dihapus karena masih terhubung dengan kurikulum atau penugasan guru.');
        }

        $this->closeModals();
    }

    private function resetForm(): void
    {
        $this->reset(['editingId', 'code', 'name', 'description']);
        $this->category = 'Wajib';
        $this->grade_level = 'X';
        $this->minimum_passing_score = 75;
        $this->hours_per_week = 2;
        $this->is_active = true;
        $this->resetValidation();
    }

    public function render(): View
    {
        $subjects = Subject::query()
            ->withCount(['curricula', 'teachingAssignments'])
            ->when($this->search !== '', function ($query) {
                $term = '%'.$this->search.'%';
                $query->where(fn ($q) => $q->where('code', 'like', $term)->orWhere('name', 'like', $term));
            })
            ->when($this->categoryFilter !== '', fn ($q) => $q->where('category', $this->categoryFilter))
            ->when($this->gradeFilter !== '', fn ($q) => $q->where('grade_level', $this->gradeFilter))
            ->orderBy('grade_level')
            ->orderBy('name')
            ->paginate(10);

        return view('livewire.academic.subjects-manager', [
            'subjects' => $subjects,
        ]);
    }
}
