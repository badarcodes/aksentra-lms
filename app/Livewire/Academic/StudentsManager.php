<?php

namespace App\Livewire\Academic;

use App\Models\Student;
use App\Services\StudentAccountService;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\Auth;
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

    public bool $showAccountModal = false;

    public ?int $editingId = null;

    public ?int $deletingId = null;

    public ?int $accountStudentId = null;

    public ?Student $detailStudent = null;

    // Account provisioning fields (Super Admin only)
    public bool $create_account_on_store = true;

    public string $account_username = '';

    public string $account_email = '';

    public string $account_password = '';

    public bool $account_is_active = true;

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
        $this->showAccountModal = false;
        $this->detailStudent = null;
        $this->deletingId = null;
        $this->accountStudentId = null;
        $this->reset(['account_username', 'account_email', 'account_password']);
        $this->resetValidation();
    }

    public function save(StudentAccountService $accountService): void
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
            $student = Student::query()->create($payload);
            $actor = Auth::user();

            if ($actor && $actor->isSuperAdmin() && $this->create_account_on_store) {
                $user = $accountService->provisionForStudent(
                    $student,
                    $actor,
                    $this->account_password !== '' ? $this->account_password : null,
                    $this->account_username !== '' ? $this->account_username : null,
                );
                session()->flash('success', "Data siswa berhasil ditambahkan beserta akun login ({$user->username} / {$user->email}).");
            } else {
                session()->flash('success', 'Data siswa baru berhasil ditambahkan.');
            }
        }

        $this->closeModals();
        $this->resetForm();
    }

    public function openAccountModal(int $studentId): void
    {
        $actor = Auth::user();
        abort_unless($actor && $actor->isSuperAdmin(), 403, 'Hanya Super Admin yang berhak mengelola akun siswa.');

        $student = Student::query()->with('user')->findOrFail($studentId);
        $this->accountStudentId = $student->id;
        $this->account_username = $student->user?->username ?? $student->nis;
        $this->account_email = $student->user?->email ?? ($student->email ?: strtolower($student->nis).'@student.aksentra.ac.id');
        $this->account_password = $student->user ? '' : StudentAccountService::DEFAULT_PASSWORD;
        $this->account_is_active = $student->user?->is_active ?? true;
        $this->resetValidation();
        $this->showAccountModal = true;
    }

    public function provisionAccount(StudentAccountService $accountService): void
    {
        $actor = Auth::user();
        abort_unless($actor && $actor->isSuperAdmin(), 403, 'Hanya Super Admin yang berhak mengelola akun siswa.');

        $student = Student::query()->with('user')->findOrFail($this->accountStudentId);

        if (! $student->user) {
            $this->validate([
                'account_username' => ['required', 'string', 'max:60', Rule::unique('users', 'username')],
                'account_email' => ['required', 'email', 'max:150', Rule::unique('users', 'email')],
                'account_password' => ['required', 'string', 'min:6'],
            ], [
                'account_username.unique' => 'Username sudah digunakan akun lain.',
                'account_email.unique' => 'Email sudah digunakan akun lain.',
            ]);

            $user = $accountService->provisionForStudent(
                $student,
                $actor,
                $this->account_password,
                $this->account_username,
                $this->account_email
            );

            session()->flash('success', "Akun siswa {$student->full_name} berhasil dibuat (Login NIS: {$user->username}).");
        } else {
            $this->validate([
                'account_username' => ['required', 'string', 'max:60', Rule::unique('users', 'username')->ignore($student->user->id)],
                'account_email' => ['required', 'email', 'max:150', Rule::unique('users', 'email')->ignore($student->user->id)],
                'account_password' => ['nullable', 'string', 'min:6'],
                'account_is_active' => ['boolean'],
            ], [
                'account_username.unique' => 'Username sudah digunakan akun lain.',
                'account_email.unique' => 'Email sudah digunakan akun lain.',
            ]);

            $accountService->updateAccount(
                $student,
                $actor,
                $this->account_username,
                $this->account_email,
                $this->account_password !== '' ? $this->account_password : null,
                $this->account_is_active
            );

            session()->flash('success', "Akun login siswa {$student->full_name} berhasil diperbarui.");
        }

        $this->closeModals();
    }

    public function resetToDefaultPassword(int $studentId, StudentAccountService $accountService): void
    {
        $actor = Auth::user();
        abort_unless($actor && $actor->isSuperAdmin(), 403, 'Hanya Super Admin yang berhak mereset kata sandi akun siswa.');

        $student = Student::query()->with('user')->findOrFail($studentId);
        $accountService->resetPassword($student, $actor, StudentAccountService::DEFAULT_PASSWORD);
        session()->flash('success', "Kata sandi akun siswa {$student->full_name} berhasil direset ke default (123456).");
    }

    public function toggleStudentAccountActive(int $studentId, StudentAccountService $accountService): void
    {
        $actor = Auth::user();
        abort_unless($actor && $actor->isSuperAdmin(), 403, 'Hanya Super Admin yang berhak mengubah status akun siswa.');

        $student = Student::query()->with('user')->findOrFail($studentId);
        $isActive = $accountService->toggleActive($student, $actor);
        $this->account_is_active = $isActive;

        session()->flash('success', 'Akun login siswa '.$student->full_name.' kini '.($isActive ? 'Aktif' : 'Nonaktif').'.');
    }

    public function provisionAllMissingAccounts(StudentAccountService $accountService): void
    {
        $actor = Auth::user();
        abort_unless($actor && $actor->isSuperAdmin(), 403, 'Hanya Super Admin yang berhak membuat akun siswa.');

        $count = $accountService->provisionMissingForAllStudents($actor, StudentAccountService::DEFAULT_PASSWORD);
        session()->flash('success', "Berhasil membuatkan akun login untuk {$count} siswa (login pakai NIS, sandi awal 123456).");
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
            ->with('user')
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

        $accountStudent = $this->accountStudentId
            ? Student::query()->with('user')->find($this->accountStudentId)
            : null;

        return view('livewire.academic.students-manager', [
            'students' => $students,
            'admissionYears' => $admissionYears,
            'isSuperAdmin' => (bool) Auth::user()?->isSuperAdmin(),
            'missingAccountCount' => Student::query()->whereNull('user_id')->count(),
            'accountStudent' => $accountStudent,
        ]);
    }
}
