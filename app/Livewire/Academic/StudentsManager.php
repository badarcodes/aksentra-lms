<?php

namespace App\Livewire\Academic;

use App\Models\Student;
use Illuminate\Database\QueryException;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('layouts.app')]
#[Title('Data Siswa')]
class StudentsManager extends Component
{
    use WithPagination;

    public string $search = '';

    public string $statusFilter = '';

    public string $genderFilter = '';

    public string $admissionYearFilter = '';

    public bool $showFormModal = false;

    public bool $showDetailModal = false;

    public bool $showDeleteModal = false;

    public ?int $editingId = null;

    public ?int $deletingId = null;

    public ?Student $detailStudent = null;

    // Form fields
    public string $nis = '';

    public string $nisn = '';

    public string $full_name = '';

    public string $gender = 'L';

    public string $birth_place = '';

    public string $birth_date = '';

    public string $religion = 'Islam';

    public string $address = '';

    public string $city = '';

    public string $postal_code = '';

    public string $phone = '';

    public string $email = '';

    public string $admission_year = '';

    public string $status = 'aktif';

    // Parent / Guardian fields
    public string $father_name = '';

    public string $father_occupation = '';

    public string $father_phone = '';

    public string $mother_name = '';

    public string $mother_occupation = '';

    public string $mother_phone = '';

    public string $guardian_name = '';

    public string $guardian_phone = '';

    public string $parent_address = '';

    public function updatedSearch(): void
    {
        $this->resetPage();
    }

    public function updatedStatusFilter(): void
    {
        $this->resetPage();
    }

    public function updatedGenderFilter(): void
    {
        $this->resetPage();
    }

    public function updatedAdmissionYearFilter(): void
    {
        $this->resetPage();
    }

    public function resetFilters(): void
    {
        $this->reset(['search', 'statusFilter', 'genderFilter', 'admissionYearFilter']);
        $this->resetPage();
    }

    public function openCreate(): void
    {
        $this->resetForm();
        $this->admission_year = (string) date('Y');
        $this->showFormModal = true;
    }

    public function openEdit(int $id): void
    {
        $student = Student::query()->findOrFail($id);
        $this->editingId = $student->id;
        $this->nis = $student->nis;
        $this->nisn = $student->nisn;
        $this->full_name = $student->full_name;
        $this->gender = $student->gender;
        $this->birth_place = (string) $student->birth_place;
        $this->birth_date = $student->birth_date?->format('Y-m-d') ?? '';
        $this->religion = (string) $student->religion;
        $this->address = (string) $student->address;
        $this->city = (string) $student->city;
        $this->postal_code = (string) $student->postal_code;
        $this->phone = (string) $student->phone;
        $this->email = (string) $student->email;
        $this->admission_year = $student->admission_year ? (string) $student->admission_year : '';
        $this->status = $student->status;
        $this->father_name = (string) $student->father_name;
        $this->father_occupation = (string) $student->father_occupation;
        $this->father_phone = (string) $student->father_phone;
        $this->mother_name = (string) $student->mother_name;
        $this->mother_occupation = (string) $student->mother_occupation;
        $this->mother_phone = (string) $student->mother_phone;
        $this->guardian_name = (string) $student->guardian_name;
        $this->guardian_phone = (string) $student->guardian_phone;
        $this->parent_address = (string) $student->parent_address;

        $this->resetValidation();
        $this->showFormModal = true;
    }

    public function showDetail(int $id): void
    {
        $this->detailStudent = Student::query()
            ->with(['enrollments.classroom', 'enrollments.academicYear', 'enrollments.semester', 'academicHistories.academicYear', 'academicHistories.semester'])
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
        $this->detailStudent = null;
        $this->deletingId = null;
        $this->resetValidation();
    }

    public function save(): void
    {
        $validated = $this->validate([
            'nis' => ['required', 'string', 'max:30', Rule::unique('students', 'nis')->ignore($this->editingId)],
            'nisn' => ['required', 'string', 'max:30', Rule::unique('students', 'nisn')->ignore($this->editingId)],
            'full_name' => ['required', 'string', 'max:150'],
            'gender' => ['required', Rule::in(['L', 'P'])],
            'birth_place' => ['nullable', 'string', 'max:100'],
            'birth_date' => ['nullable', 'date'],
            'religion' => ['nullable', 'string', 'max:40'],
            'address' => ['nullable', 'string', 'max:500'],
            'city' => ['nullable', 'string', 'max:100'],
            'postal_code' => ['nullable', 'string', 'max:15'],
            'phone' => ['nullable', 'string', 'max:30'],
            'email' => ['nullable', 'email', 'max:150', Rule::unique('students', 'email')->ignore($this->editingId)],
            'admission_year' => ['nullable', 'integer', 'min:2000', 'max:2100'],
            'status' => ['required', Rule::in(['aktif', 'lulus', 'mutasi', 'nonaktif'])],
            'father_name' => ['nullable', 'string', 'max:150'],
            'father_occupation' => ['nullable', 'string', 'max:100'],
            'father_phone' => ['nullable', 'string', 'max:30'],
            'mother_name' => ['nullable', 'string', 'max:150'],
            'mother_occupation' => ['nullable', 'string', 'max:100'],
            'mother_phone' => ['nullable', 'string', 'max:30'],
            'guardian_name' => ['nullable', 'string', 'max:150'],
            'guardian_phone' => ['nullable', 'string', 'max:30'],
            'parent_address' => ['nullable', 'string', 'max:500'],
        ], [
            'nis.unique' => 'NIS sudah terdaftar pada siswa lain.',
            'nisn.unique' => 'NISN sudah terdaftar pada siswa lain.',
            'email.unique' => 'Email sudah digunakan oleh siswa lain.',
        ]);

        $payload = collect($validated)->map(fn ($value) => $value === '' ? null : $value)->all();

        if ($this->editingId) {
            Student::query()->findOrFail($this->editingId)->update($payload);
            session()->flash('success', 'Data siswa berhasil diperbarui.');
        } else {
            Student::query()->create($payload);
            session()->flash('success', 'Data siswa baru berhasil ditambahkan.');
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
            Student::query()->findOrFail($this->deletingId)->delete();
            session()->flash('success', 'Data siswa berhasil dihapus.');
        } catch (QueryException) {
            session()->flash('error', 'Data siswa tidak dapat dihapus karena masih terhubung dengan pembagian kelas atau riwayat akademik.');
        }

        $this->closeModals();
    }

    private function resetForm(): void
    {
        $this->reset([
            'editingId', 'nis', 'nisn', 'full_name', 'birth_place', 'birth_date',
            'address', 'city', 'postal_code', 'phone', 'email', 'admission_year',
            'father_name', 'father_occupation', 'father_phone',
            'mother_name', 'mother_occupation', 'mother_phone',
            'guardian_name', 'guardian_phone', 'parent_address',
        ]);
        $this->gender = 'L';
        $this->religion = 'Islam';
        $this->status = 'aktif';
        $this->resetValidation();
    }

    public function render(): View
    {
        $students = Student::query()
            ->when($this->search !== '', function ($query) {
                $term = '%'.$this->search.'%';
                $query->where(function ($q) use ($term) {
                    $q->where('nis', 'like', $term)
                        ->orWhere('nisn', 'like', $term)
                        ->orWhere('full_name', 'like', $term)
                        ->orWhere('email', 'like', $term)
                        ->orWhere('father_name', 'like', $term)
                        ->orWhere('mother_name', 'like', $term);
                });
            })
            ->when($this->statusFilter !== '', fn ($q) => $q->where('status', $this->statusFilter))
            ->when($this->genderFilter !== '', fn ($q) => $q->where('gender', $this->genderFilter))
            ->when($this->admissionYearFilter !== '', fn ($q) => $q->where('admission_year', $this->admissionYearFilter))
            ->orderBy('full_name')
            ->paginate(10);

        $admissionYears = Student::query()
            ->whereNotNull('admission_year')
            ->distinct()
            ->orderByDesc('admission_year')
            ->pluck('admission_year');

        return view('livewire.academic.students-manager', [
            'students' => $students,
            'admissionYears' => $admissionYears,
        ]);
    }
}
