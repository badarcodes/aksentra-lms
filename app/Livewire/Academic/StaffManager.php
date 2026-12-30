<?php

namespace App\Livewire\Academic;

use App\Models\Staff;
use Illuminate\Database\QueryException;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('layouts.app')]
#[Title('Guru & Tenaga Kependidikan')]
class StaffManager extends Component
{
    use WithPagination;

    public string $search = '';

    public string $staffTypeFilter = '';

    public string $employmentFilter = '';

    public string $activeFilter = '';

    public bool $showFormModal = false;

    public bool $showDetailModal = false;

    public bool $showDeleteModal = false;

    public ?int $editingId = null;

    public ?int $deletingId = null;

    public ?Staff $detailStaff = null;

    // Form fields
    public string $employee_number = '';

    public string $nuptk = '';

    public string $full_name = '';

    public string $gender = 'L';

    public string $birth_place = '';

    public string $birth_date = '';

    public string $staff_type = 'guru';

    public string $position = '';

    public string $specialization = '';

    public string $last_education = '';

    public string $employment_status = 'tetap';

    public string $phone = '';

    public string $email = '';

    public string $address = '';

    public string $join_date = '';

    public bool $is_active = true;

    public function updatedSearch(): void
    {
        $this->resetPage();
    }

    public function updatedStaffTypeFilter(): void
    {
        $this->resetPage();
    }

    public function updatedEmploymentFilter(): void
    {
        $this->resetPage();
    }

    public function updatedActiveFilter(): void
    {
        $this->resetPage();
    }

    public function resetFilters(): void
    {
        $this->reset(['search', 'staffTypeFilter', 'employmentFilter', 'activeFilter']);
        $this->resetPage();
    }

    public function openCreate(): void
    {
        $this->resetForm();
        $this->showFormModal = true;
    }

    public function openEdit(int $id): void
    {
        $staff = Staff::query()->findOrFail($id);
        $this->editingId = $staff->id;
        $this->employee_number = $staff->employee_number;
        $this->nuptk = (string) $staff->nuptk;
        $this->full_name = $staff->full_name;
        $this->gender = $staff->gender;
        $this->birth_place = (string) $staff->birth_place;
        $this->birth_date = $staff->birth_date?->format('Y-m-d') ?? '';
        $this->staff_type = $staff->staff_type;
        $this->position = (string) $staff->position;
        $this->specialization = (string) $staff->specialization;
        $this->last_education = (string) $staff->last_education;
        $this->employment_status = $staff->employment_status;
        $this->phone = (string) $staff->phone;
        $this->email = (string) $staff->email;
        $this->address = (string) $staff->address;
        $this->join_date = $staff->join_date?->format('Y-m-d') ?? '';
        $this->is_active = $staff->is_active;

        $this->resetValidation();
        $this->showFormModal = true;
    }

    public function showDetail(int $id): void
    {
        $this->detailStaff = Staff::query()
            ->with(['teachingAssignments.subject', 'teachingAssignments.classroom', 'homeroomAssignments.classroom'])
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
        $this->detailStaff = null;
        $this->deletingId = null;
        $this->resetValidation();
    }

    public function save(): void
    {
        $validated = $this->validate([
            'employee_number' => ['required', 'string', 'max:50', Rule::unique('staff', 'employee_number')->ignore($this->editingId)],
            'nuptk' => ['nullable', 'string', 'max:50', Rule::unique('staff', 'nuptk')->ignore($this->editingId)],
            'full_name' => ['required', 'string', 'max:150'],
            'gender' => ['required', Rule::in(['L', 'P'])],
            'birth_place' => ['nullable', 'string', 'max:100'],
            'birth_date' => ['nullable', 'date'],
            'staff_type' => ['required', Rule::in(['guru', 'tendik'])],
            'position' => ['nullable', 'string', 'max:100'],
            'specialization' => ['nullable', 'string', 'max:120'],
            'last_education' => ['nullable', 'string', 'max:80'],
            'employment_status' => ['required', Rule::in(['pns', 'pppk', 'gty', 'honorer', 'tetap', 'kontrak'])],
            'phone' => ['nullable', 'string', 'max:30'],
            'email' => ['nullable', 'email', 'max:150', Rule::unique('staff', 'email')->ignore($this->editingId)],
            'address' => ['nullable', 'string', 'max:500'],
            'join_date' => ['nullable', 'date'],
            'is_active' => ['boolean'],
        ], [
            'employee_number.unique' => 'NIP / Kode Pegawai sudah terdaftar.',
            'nuptk.unique' => 'NUPTK sudah terdaftar.',
            'email.unique' => 'Email sudah terdaftar pada pegawai lain.',
        ]);

        $payload = collect($validated)->map(fn ($value) => $value === '' ? null : $value)->all();
        $payload['is_active'] = $this->is_active;

        if ($this->editingId) {
            Staff::query()->findOrFail($this->editingId)->update($payload);
            session()->flash('success', 'Data guru / tenaga kependidikan berhasil diperbarui.');
        } else {
            Staff::query()->create($payload);
            session()->flash('success', 'Data guru / tenaga kependidikan baru berhasil ditambahkan.');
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
            Staff::query()->findOrFail($this->deletingId)->delete();
            session()->flash('success', 'Data pegawai berhasil dihapus.');
        } catch (QueryException) {
            session()->flash('error', 'Data tidak dapat dihapus karena masih terhubung dengan penempatan mengajar atau wali kelas.');
        }

        $this->closeModals();
    }

    private function resetForm(): void
    {
        $this->reset([
            'editingId', 'employee_number', 'nuptk', 'full_name', 'birth_place',
            'birth_date', 'position', 'specialization', 'last_education',
            'phone', 'email', 'address', 'join_date',
        ]);
        $this->gender = 'L';
        $this->staff_type = 'guru';
        $this->employment_status = 'tetap';
        $this->is_active = true;
        $this->resetValidation();
    }

    public function render(): View
    {
        $staffList = Staff::query()
            ->when($this->search !== '', function ($query) {
                $term = '%'.$this->search.'%';
                $query->where(function ($q) use ($term) {
                    $q->where('employee_number', 'like', $term)
                        ->orWhere('nuptk', 'like', $term)
                        ->orWhere('full_name', 'like', $term)
                        ->orWhere('position', 'like', $term)
                        ->orWhere('specialization', 'like', $term)
                        ->orWhere('email', 'like', $term);
                });
            })
            ->when($this->staffTypeFilter !== '', fn ($q) => $q->where('staff_type', $this->staffTypeFilter))
            ->when($this->employmentFilter !== '', fn ($q) => $q->where('employment_status', $this->employmentFilter))
            ->when($this->activeFilter !== '', fn ($q) => $q->where('is_active', $this->activeFilter === '1'))
            ->orderBy('full_name')
            ->paginate(10);

        return view('livewire.academic.staff-manager', [
            'staffList' => $staffList,
        ]);
    }
}
