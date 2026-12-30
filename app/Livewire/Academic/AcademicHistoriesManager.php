<?php

namespace App\Livewire\Academic;

use App\Models\AcademicYear;
use App\Models\Classroom;
use App\Models\Semester;
use App\Models\Student;
use App\Models\StudentAcademicHistory;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('layouts.app')]
#[Title('Riwayat Akademik Siswa')]
class AcademicHistoriesManager extends Component
{
    use WithPagination;

    public string $search = '';

    public string $academicYearFilter = '';

    public string $semesterFilter = '';

    public string $statusFilter = '';

    public bool $showFormModal = false;

    public bool $showDetailModal = false;

    public bool $showDeleteModal = false;

    public ?int $editingId = null;

    public ?int $deletingId = null;

    public ?StudentAcademicHistory $detailHistory = null;

    public string $student_id = '';

    public string $academic_year_id = '';

    public string $semester_id = '';

    public string $classroom_id = '';

    public string $status = 'aktif';

    public string $average_score = '';

    public string $attendance_rate = '';

    public string $rank_in_class = '';

    public string $homeroom_notes = '';

    public string $recorded_at = '';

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

    public function updatedStatusFilter(): void
    {
        $this->resetPage();
    }

    public function resetFilters(): void
    {
        $this->reset(['search', 'academicYearFilter', 'semesterFilter', 'statusFilter']);
        $this->resetPage();
    }

    public function openCreate(): void
    {
        $this->reset([
            'editingId', 'student_id', 'classroom_id',
            'average_score', 'attendance_rate', 'rank_in_class', 'homeroom_notes',
        ]);
        $this->academic_year_id = (string) (AcademicYear::query()->where('is_active', true)->value('id') ?? '');
        $this->semester_id = (string) (Semester::query()->where('is_active', true)->value('id') ?? '');
        $this->status = 'aktif';
        $this->recorded_at = date('Y-m-d');
        $this->resetValidation();
        $this->showFormModal = true;
    }

    public function openEdit(int $id): void
    {
        $item = StudentAcademicHistory::query()->findOrFail($id);
        $this->editingId = $item->id;
        $this->student_id = (string) $item->student_id;
        $this->academic_year_id = (string) $item->academic_year_id;
        $this->semester_id = (string) $item->semester_id;
        $this->classroom_id = (string) ($item->classroom_id ?? '');
        $this->status = $item->status;
        $this->average_score = $item->average_score !== null ? (string) $item->average_score : '';
        $this->attendance_rate = $item->attendance_rate !== null ? (string) $item->attendance_rate : '';
        $this->rank_in_class = $item->rank_in_class !== null ? (string) $item->rank_in_class : '';
        $this->homeroom_notes = (string) $item->homeroom_notes;
        $this->recorded_at = $item->recorded_at?->format('Y-m-d') ?? '';
        $this->resetValidation();
        $this->showFormModal = true;
    }

    public function showDetail(int $id): void
    {
        $this->detailHistory = StudentAcademicHistory::query()
            ->with(['student', 'academicYear', 'semester', 'classroom'])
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
        $this->detailHistory = null;
        $this->deletingId = null;
        $this->resetValidation();
    }

    public function save(): void
    {
        $validated = $this->validate([
            'student_id' => [
                'required', 'exists:students,id',
                Rule::unique('student_academic_histories', 'student_id')
                    ->where('academic_year_id', $this->academic_year_id)
                    ->where('semester_id', $this->semester_id)
                    ->ignore($this->editingId),
            ],
            'academic_year_id' => ['required', 'exists:academic_years,id'],
            'semester_id' => ['required', 'exists:semesters,id'],
            'classroom_id' => ['nullable', 'exists:classrooms,id'],
            'status' => ['required', Rule::in(['aktif', 'naik_kelas', 'tinggal_kelas', 'lulus', 'mutasi_masuk', 'mutasi_keluar'])],
            'average_score' => ['nullable', 'numeric', 'min:0', 'max:100'],
            'attendance_rate' => ['nullable', 'numeric', 'min:0', 'max:100'],
            'rank_in_class' => ['nullable', 'integer', 'min:1', 'max:500'],
            'homeroom_notes' => ['nullable', 'string', 'max:1000'],
            'recorded_at' => ['nullable', 'date'],
        ], [
            'student_id.unique' => 'Riwayat akademik untuk siswa pada tahun ajaran dan semester ini sudah tercatat.',
        ]);

        $payload = collect($validated)->map(fn ($v) => $v === '' ? null : $v)->all();

        if ($this->editingId) {
            StudentAcademicHistory::query()->findOrFail($this->editingId)->update($payload);
            session()->flash('success', 'Riwayat akademik siswa berhasil diperbarui.');
        } else {
            StudentAcademicHistory::query()->create($payload);
            session()->flash('success', 'Riwayat akademik siswa berhasil ditambahkan.');
        }

        $this->closeModals();
    }

    public function delete(): void
    {
        if (! $this->deletingId) {
            return;
        }

        StudentAcademicHistory::query()->findOrFail($this->deletingId)->delete();
        session()->flash('success', 'Riwayat akademik siswa berhasil dihapus.');
        $this->closeModals();
    }

    public function render(): View
    {
        $histories = StudentAcademicHistory::query()
            ->with(['student', 'academicYear', 'semester', 'classroom'])
            ->when($this->search !== '', function ($q) {
                $term = '%'.$this->search.'%';
                $q->whereHas('student', fn ($sq) => $sq->where('full_name', 'like', $term)->orWhere('nis', 'like', $term))
                    ->orWhere('homeroom_notes', 'like', $term);
            })
            ->when($this->academicYearFilter !== '', fn ($q) => $q->where('academic_year_id', $this->academicYearFilter))
            ->when($this->semesterFilter !== '', fn ($q) => $q->where('semester_id', $this->semesterFilter))
            ->when($this->statusFilter !== '', fn ($q) => $q->where('status', $this->statusFilter))
            ->latest('recorded_at')
            ->latest('id')
            ->paginate(10);

        return view('livewire.academic.academic-histories-manager', [
            'histories' => $histories,
            'students' => Student::query()->orderBy('full_name')->get(),
            'classrooms' => Classroom::query()->with('academicYear')->orderBy('grade_level')->orderBy('name')->get(),
            'academicYears' => AcademicYear::query()->orderByDesc('start_date')->get(),
            'semesters' => Semester::query()->orderByDesc('start_date')->get(),
        ]);
    }
}
