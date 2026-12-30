<?php

namespace App\Livewire\Academic;

use App\Models\AcademicYear;
use App\Models\Semester;
use Illuminate\Database\QueryException;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('layouts.app')]
#[Title('Tahun Ajaran & Semester')]
class AcademicYearsManager extends Component
{
    use WithPagination;

    public string $activeTab = 'years'; // years | semesters

    public string $search = '';

    public string $statusFilter = '';

    public string $yearFilter = '';

    public bool $showYearModal = false;

    public bool $showSemesterModal = false;

    public bool $showDetailModal = false;

    public bool $showDeleteModal = false;

    public ?int $editingId = null;

    public ?int $deletingId = null;

    public string $deleteType = 'year';

    public ?AcademicYear $detailYear = null;

    public ?Semester $detailSemester = null;

    // AcademicYear form
    public string $code = '';

    public string $name = '';

    public string $start_date = '';

    public string $end_date = '';

    public bool $is_active = false;

    public string $description = '';

    // Semester form
    public string $semester_academic_year_id = '';

    public string $semester_name = '';

    public string $semester_type = 'ganjil';

    public string $semester_start_date = '';

    public string $semester_end_date = '';

    public bool $semester_is_active = false;

    public function switchTab(string $tab): void
    {
        $this->activeTab = $tab;
        $this->reset(['search', 'statusFilter', 'yearFilter']);
        $this->resetPage();
    }

    public function updatedSearch(): void
    {
        $this->resetPage();
    }

    public function updatedStatusFilter(): void
    {
        $this->resetPage();
    }

    public function updatedYearFilter(): void
    {
        $this->resetPage();
    }

    // --- Year CRUD ---
    public function openCreateYear(): void
    {
        $this->reset(['editingId', 'code', 'name', 'start_date', 'end_date', 'description']);
        $this->is_active = false;
        $this->resetValidation();
        $this->showYearModal = true;
    }

    public function openEditYear(int $id): void
    {
        $year = AcademicYear::query()->findOrFail($id);
        $this->editingId = $year->id;
        $this->code = $year->code;
        $this->name = $year->name;
        $this->start_date = $year->start_date->format('Y-m-d');
        $this->end_date = $year->end_date->format('Y-m-d');
        $this->is_active = $year->is_active;
        $this->description = (string) $year->description;
        $this->resetValidation();
        $this->showYearModal = true;
    }

    public function saveYear(): void
    {
        $validated = $this->validate([
            'code' => ['required', 'string', 'max:30', Rule::unique('academic_years', 'code')->ignore($this->editingId)],
            'name' => ['required', 'string', 'max:100', Rule::unique('academic_years', 'name')->ignore($this->editingId)],
            'start_date' => ['required', 'date'],
            'end_date' => ['required', 'date', 'after:start_date'],
            'is_active' => ['boolean'],
            'description' => ['nullable', 'string', 'max:500'],
        ], [
            'code.unique' => 'Kode tahun ajaran sudah terdaftar.',
            'name.unique' => 'Nama tahun ajaran sudah terdaftar.',
            'end_date.after' => 'Tanggal selesai harus lebih besar dari tanggal mulai.',
        ]);

        if ($this->is_active) {
            AcademicYear::query()->update(['is_active' => false]);
        }

        if ($this->editingId) {
            AcademicYear::query()->findOrFail($this->editingId)->update($validated);
            session()->flash('success', 'Tahun ajaran berhasil diperbarui.');
        } else {
            AcademicYear::query()->create($validated);
            session()->flash('success', 'Tahun ajaran baru berhasil ditambahkan.');
        }

        $this->closeModals();
    }

    public function showYearDetail(int $id): void
    {
        $this->detailYear = AcademicYear::query()->with('semesters')->withCount(['classrooms', 'enrollments'])->findOrFail($id);
        $this->detailSemester = null;
        $this->showDetailModal = true;
    }

    // --- Semester CRUD ---
    public function openCreateSemester(): void
    {
        $this->reset(['editingId', 'semester_name', 'semester_start_date', 'semester_end_date']);
        $this->semester_academic_year_id = (string) (AcademicYear::query()->where('is_active', true)->value('id') ?? '');
        $this->semester_type = 'ganjil';
        $this->semester_is_active = false;
        $this->resetValidation();
        $this->showSemesterModal = true;
    }

    public function openEditSemester(int $id): void
    {
        $sem = Semester::query()->findOrFail($id);
        $this->editingId = $sem->id;
        $this->semester_academic_year_id = (string) $sem->academic_year_id;
        $this->semester_name = $sem->name;
        $this->semester_type = $sem->type;
        $this->semester_start_date = $sem->start_date->format('Y-m-d');
        $this->semester_end_date = $sem->end_date->format('Y-m-d');
        $this->semester_is_active = $sem->is_active;
        $this->resetValidation();
        $this->showSemesterModal = true;
    }

    public function saveSemester(): void
    {
        $validated = $this->validate([
            'semester_academic_year_id' => ['required', 'exists:academic_years,id'],
            'semester_name' => ['required', 'string', 'max:100'],
            'semester_type' => [
                'required', Rule::in(['ganjil', 'genap']),
                Rule::unique('semesters', 'type')
                    ->where('academic_year_id', $this->semester_academic_year_id)
                    ->ignore($this->editingId),
            ],
            'semester_start_date' => ['required', 'date'],
            'semester_end_date' => ['required', 'date', 'after:semester_start_date'],
            'semester_is_active' => ['boolean'],
        ], [
            'semester_type.unique' => 'Semester dengan jenis ini sudah ada pada tahun ajaran yang dipilih.',
            'semester_end_date.after' => 'Tanggal selesai semester harus setelah tanggal mulai.',
        ]);

        if ($this->semester_is_active) {
            Semester::query()->update(['is_active' => false]);
        }

        $payload = [
            'academic_year_id' => $validated['semester_academic_year_id'],
            'name' => $validated['semester_name'],
            'type' => $validated['semester_type'],
            'start_date' => $validated['semester_start_date'],
            'end_date' => $validated['semester_end_date'],
            'is_active' => $this->semester_is_active,
        ];

        if ($this->editingId) {
            Semester::query()->findOrFail($this->editingId)->update($payload);
            session()->flash('success', 'Data semester berhasil diperbarui.');
        } else {
            Semester::query()->create($payload);
            session()->flash('success', 'Semester baru berhasil ditambahkan.');
        }

        $this->closeModals();
    }

    public function showSemesterDetail(int $id): void
    {
        $this->detailSemester = Semester::query()->with('academicYear')->withCount(['enrollments', 'teachingAssignments'])->findOrFail($id);
        $this->detailYear = null;
        $this->showDetailModal = true;
    }

    public function confirmDeleteYear(int $id): void
    {
        $this->deletingId = $id;
        $this->deleteType = 'year';
        $this->showDeleteModal = true;
    }

    public function confirmDeleteSemester(int $id): void
    {
        $this->deletingId = $id;
        $this->deleteType = 'semester';
        $this->showDeleteModal = true;
    }

    public function delete(): void
    {
        if (! $this->deletingId) {
            return;
        }

        try {
            if ($this->deleteType === 'year') {
                AcademicYear::query()->findOrFail($this->deletingId)->delete();
                session()->flash('success', 'Tahun ajaran berhasil dihapus.');
            } else {
                Semester::query()->findOrFail($this->deletingId)->delete();
                session()->flash('success', 'Semester berhasil dihapus.');
            }
        } catch (QueryException) {
            session()->flash('error', 'Data tidak dapat dihapus karena masih digunakan oleh semester, kelas, atau data akademik lain.');
        }

        $this->closeModals();
    }

    public function closeModals(): void
    {
        $this->showYearModal = false;
        $this->showSemesterModal = false;
        $this->showDetailModal = false;
        $this->showDeleteModal = false;
        $this->detailYear = null;
        $this->detailSemester = null;
        $this->deletingId = null;
        $this->resetValidation();
    }

    public function render(): View
    {
        $academicYears = AcademicYear::query()
            ->withCount(['semesters', 'classrooms'])
            ->when($this->activeTab === 'years' && $this->search !== '', function ($q) {
                $term = '%'.$this->search.'%';
                $q->where(fn ($sub) => $sub->where('code', 'like', $term)->orWhere('name', 'like', $term));
            })
            ->when($this->activeTab === 'years' && $this->statusFilter !== '', fn ($q) => $q->where('is_active', $this->statusFilter === '1'))
            ->orderByDesc('start_date')
            ->paginate(10, ['*'], 'yearsPage');

        $semesters = Semester::query()
            ->with('academicYear')
            ->withCount(['enrollments', 'teachingAssignments'])
            ->when($this->activeTab === 'semesters' && $this->search !== '', fn ($q) => $q->where('name', 'like', '%'.$this->search.'%'))
            ->when($this->activeTab === 'semesters' && $this->yearFilter !== '', fn ($q) => $q->where('academic_year_id', $this->yearFilter))
            ->when($this->activeTab === 'semesters' && $this->statusFilter !== '', fn ($q) => $q->where('is_active', $this->statusFilter === '1'))
            ->orderByDesc('start_date')
            ->paginate(10, ['*'], 'semestersPage');

        return view('livewire.academic.academic-years-manager', [
            'academicYears' => $academicYears,
            'semesters' => $semesters,
            'allYears' => AcademicYear::query()->orderByDesc('start_date')->get(),
        ]);
    }
}
