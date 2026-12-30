<?php

namespace App\Livewire\Academic;

use App\Models\AcademicYear;
use App\Models\Classroom;
use App\Models\Semester;
use App\Models\Student;
use App\Models\StudentClassEnrollment;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('layouts.app')]
#[Title('Pembagian Siswa ke Kelas')]
class StudentEnrollmentsManager extends Component
{
    use WithPagination;

    public string $search = '';

    public string $academicYearFilter = '';

    public string $semesterFilter = '';

    public string $classroomFilter = '';

    public string $statusFilter = '';

    public bool $showFormModal = false;

    public bool $showDetailModal = false;

    public bool $showDeleteModal = false;

    public ?int $editingId = null;

    public ?int $deletingId = null;

    public ?StudentClassEnrollment $detailEnrollment = null;

    public string $student_id = '';

    public string $classroom_id = '';

    public string $academic_year_id = '';

    public string $semester_id = '';

    public string $enrolled_at = '';

    public string $status = 'aktif';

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

    public function updatedStatusFilter(): void
    {
        $this->resetPage();
    }

    public function resetFilters(): void
    {
        $this->reset(['search', 'academicYearFilter', 'semesterFilter', 'classroomFilter', 'statusFilter']);
        $this->resetPage();
    }

    public function openCreate(): void
    {
        $this->reset(['editingId', 'student_id', 'classroom_id', 'notes']);
        $this->academic_year_id = (string) (AcademicYear::query()->where('is_active', true)->value('id') ?? '');
        $this->semester_id = (string) (Semester::query()->where('is_active', true)->value('id') ?? '');
        $this->enrolled_at = date('Y-m-d');
        $this->status = 'aktif';
        $this->resetValidation();
        $this->showFormModal = true;
    }

    public function openEdit(int $id): void
    {
        $item = StudentClassEnrollment::query()->findOrFail($id);
        $this->editingId = $item->id;
        $this->student_id = (string) $item->student_id;
        $this->classroom_id = (string) $item->classroom_id;
        $this->academic_year_id = (string) $item->academic_year_id;
        $this->semester_id = (string) $item->semester_id;
        $this->enrolled_at = $item->enrolled_at?->format('Y-m-d') ?? '';
        $this->status = $item->status;
        $this->notes = (string) $item->notes;
        $this->resetValidation();
        $this->showFormModal = true;
    }

    public function showDetail(int $id): void
    {
        $this->detailEnrollment = StudentClassEnrollment::query()
            ->with(['student', 'classroom', 'academicYear', 'semester'])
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
        $this->detailEnrollment = null;
        $this->deletingId = null;
        $this->resetValidation();
    }

    public function save(): void
    {
        $validated = $this->validate([
            'student_id' => [
                'required', 'exists:students,id',
                Rule::unique('student_class_enrollments', 'student_id')
                    ->where('academic_year_id', $this->academic_year_id)
                    ->where('semester_id', $this->semester_id)
                    ->ignore($this->editingId),
            ],
            'classroom_id' => ['required', 'exists:classrooms,id'],
            'academic_year_id' => ['required', 'exists:academic_years,id'],
            'semester_id' => ['required', 'exists:semesters,id'],
            'enrolled_at' => ['nullable', 'date'],
            'status' => ['required', Rule::in(['aktif', 'pindah', 'lulus', 'keluar'])],
            'notes' => ['nullable', 'string', 'max:500'],
        ], [
            'student_id.unique' => 'Siswa ini sudah terdaftar di kelas lain pada tahun ajaran dan semester yang sama.',
        ]);

        // Cek kapasitas kelas jika status aktif
        if ($validated['status'] === 'aktif') {
            $classroom = Classroom::query()->findOrFail($validated['classroom_id']);
            $currentCount = StudentClassEnrollment::query()
                ->where('classroom_id', $classroom->id)
                ->where('academic_year_id', $validated['academic_year_id'])
                ->where('semester_id', $validated['semester_id'])
                ->where('status', 'aktif')
                ->when($this->editingId, fn ($q) => $q->where('id', '!=', $this->editingId))
                ->count();

            if ($currentCount >= $classroom->capacity) {
                $this->addError('classroom_id', "Kapasitas kelas {$classroom->name} ({$classroom->capacity} siswa) sudah penuh.");

                return;
            }
        }

        $validated['enrolled_at'] = $validated['enrolled_at'] ?: null;
        $validated['notes'] = $validated['notes'] ?: null;

        if ($this->editingId) {
            StudentClassEnrollment::query()->findOrFail($this->editingId)->update($validated);
            session()->flash('success', 'Pembagian kelas siswa berhasil diperbarui.');
        } else {
            StudentClassEnrollment::query()->create($validated);
            session()->flash('success', 'Siswa berhasil ditempatkan ke kelas.');
        }

        $this->closeModals();
    }

    public function delete(): void
    {
        if (! $this->deletingId) {
            return;
        }

        StudentClassEnrollment::query()->findOrFail($this->deletingId)->delete();
        session()->flash('success', 'Data pembagian kelas siswa berhasil dihapus.');
        $this->closeModals();
    }

    public function render(): View
    {
        $enrollments = StudentClassEnrollment::query()
            ->with(['student', 'classroom', 'academicYear', 'semester'])
            ->when($this->search !== '', function ($q) {
                $term = '%'.$this->search.'%';
                $q->whereHas('student', fn ($sq) => $sq->where('full_name', 'like', $term)->orWhere('nis', 'like', $term))
                    ->orWhereHas('classroom', fn ($cq) => $cq->where('name', 'like', $term));
            })
            ->when($this->academicYearFilter !== '', fn ($q) => $q->where('academic_year_id', $this->academicYearFilter))
            ->when($this->semesterFilter !== '', fn ($q) => $q->where('semester_id', $this->semesterFilter))
            ->when($this->classroomFilter !== '', fn ($q) => $q->where('classroom_id', $this->classroomFilter))
            ->when($this->statusFilter !== '', fn ($q) => $q->where('status', $this->statusFilter))
            ->latest('id')
            ->paginate(10);

        return view('livewire.academic.student-enrollments-manager', [
            'enrollments' => $enrollments,
            'students' => Student::query()->orderBy('full_name')->get(),
            'classrooms' => Classroom::query()->with('academicYear')->orderBy('grade_level')->orderBy('name')->get(),
            'academicYears' => AcademicYear::query()->orderByDesc('start_date')->get(),
            'semesters' => Semester::query()->with('academicYear')->orderByDesc('start_date')->get(),
        ]);
    }
}
