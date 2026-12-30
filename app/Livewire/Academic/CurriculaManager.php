<?php

namespace App\Livewire\Academic;

use App\Models\Curriculum;
use App\Models\Subject;
use Illuminate\Database\QueryException;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('layouts.app')]
#[Title('Kurikulum')]
class CurriculaManager extends Component
{
    use WithPagination;

    public string $search = '';

    public string $statusFilter = '';

    public bool $showFormModal = false;

    public bool $showDetailModal = false;

    public bool $showDeleteModal = false;

    public ?int $editingId = null;

    public ?int $deletingId = null;

    public ?Curriculum $detailCurriculum = null;

    public string $code = '';

    public string $name = '';

    public int $implementation_year = 2024;

    public string $description = '';

    public bool $is_active = true;

    /** @var array<int, int|string> */
    public array $selectedSubjects = [];

    public function updatedSearch(): void
    {
        $this->resetPage();
    }

    public function updatedStatusFilter(): void
    {
        $this->resetPage();
    }

    public function openCreate(): void
    {
        $this->reset(['editingId', 'code', 'name', 'description', 'selectedSubjects']);
        $this->implementation_year = (int) date('Y');
        $this->is_active = true;
        $this->resetValidation();
        $this->showFormModal = true;
    }

    public function openEdit(int $id): void
    {
        $curriculum = Curriculum::query()->with('subjects:id')->findOrFail($id);
        $this->editingId = $curriculum->id;
        $this->code = $curriculum->code;
        $this->name = $curriculum->name;
        $this->implementation_year = $curriculum->implementation_year;
        $this->description = (string) $curriculum->description;
        $this->is_active = $curriculum->is_active;
        $this->selectedSubjects = $curriculum->subjects->pluck('id')->map(fn ($v) => (string) $v)->all();

        $this->resetValidation();
        $this->showFormModal = true;
    }

    public function showDetail(int $id): void
    {
        $this->detailCurriculum = Curriculum::query()
            ->with(['subjects', 'classrooms'])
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
        $this->detailCurriculum = null;
        $this->deletingId = null;
        $this->resetValidation();
    }

    public function save(): void
    {
        $validated = $this->validate([
            'code' => ['required', 'string', 'max:30', Rule::unique('curricula', 'code')->ignore($this->editingId)],
            'name' => ['required', 'string', 'max:150', Rule::unique('curricula', 'name')->ignore($this->editingId)],
            'implementation_year' => ['required', 'integer', 'min:2000', 'max:2100'],
            'description' => ['nullable', 'string', 'max:500'],
            'is_active' => ['boolean'],
            'selectedSubjects' => ['array'],
            'selectedSubjects.*' => ['exists:subjects,id'],
        ], [
            'code.unique' => 'Kode kurikulum sudah terdaftar.',
            'name.unique' => 'Nama kurikulum sudah terdaftar.',
        ]);

        $payload = [
            'code' => $validated['code'],
            'name' => $validated['name'],
            'implementation_year' => $validated['implementation_year'],
            'description' => $validated['description'] ?: null,
            'is_active' => $this->is_active,
        ];

        $curriculum = $this->editingId
            ? tap(Curriculum::query()->findOrFail($this->editingId))->update($payload)
            : Curriculum::query()->create($payload);

        $syncData = [];
        $subjects = Subject::query()->whereIn('id', $this->selectedSubjects)->get();
        foreach ($subjects as $subject) {
            $syncData[$subject->id] = [
                'grade_level' => $subject->grade_level,
                'hours_per_week' => $subject->hours_per_week,
            ];
        }
        $curriculum->subjects()->sync($syncData);

        session()->flash('success', $this->editingId ? 'Data kurikulum berhasil diperbarui.' : 'Kurikulum baru berhasil ditambahkan.');
        $this->closeModals();
    }

    public function delete(): void
    {
        if (! $this->deletingId) {
            return;
        }

        try {
            Curriculum::query()->findOrFail($this->deletingId)->delete();
            session()->flash('success', 'Data kurikulum berhasil dihapus.');
        } catch (QueryException) {
            session()->flash('error', 'Kurikulum tidak dapat dihapus karena masih digunakan.');
        }

        $this->closeModals();
    }

    public function render(): View
    {
        $curricula = Curriculum::query()
            ->withCount(['subjects', 'classrooms'])
            ->when($this->search !== '', function ($q) {
                $term = '%'.$this->search.'%';
                $q->where(fn ($sub) => $sub->where('code', 'like', $term)->orWhere('name', 'like', $term));
            })
            ->when($this->statusFilter !== '', fn ($q) => $q->where('is_active', $this->statusFilter === '1'))
            ->orderByDesc('implementation_year')
            ->paginate(10);

        return view('livewire.academic.curricula-manager', [
            'curricula' => $curricula,
            'allSubjects' => Subject::query()->where('is_active', true)->orderBy('grade_level')->orderBy('name')->get(),
        ]);
    }
}
