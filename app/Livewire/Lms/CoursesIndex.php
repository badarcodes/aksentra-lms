<?php

namespace App\Livewire\Lms;

use App\Models\AcademicYear;
use App\Models\LmsCourse;
use App\Models\Role;
use App\Models\Semester;
use App\Models\StudentClassEnrollment;
use App\Models\TeachingAssignment;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('layouts.app')]
#[Title('Kelas Online (LMS)')]
class CoursesIndex extends Component
{
    use WithPagination;

    public string $search = '';

    public string $academicYearFilter = '';

    public string $semesterFilter = '';

    public bool $showFormModal = false;

    public bool $showDeleteModal = false;

    public ?int $editingId = null;

    public ?int $deletingId = null;

    public string $teaching_assignment_id = '';

    public string $code = '';

    public string $title = '';

    public string $description = '';

    public string $cover_color = 'indigo';

    public bool $is_active = true;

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

    public function canManageCourses(): bool
    {
        $user = Auth::user();

        return (bool) ($user && ($user->isSuperAdmin() || $user->hasRole(Role::ACADEMIC_ADMIN) || $user->hasPermission('courses.manage')));
    }

    public function updatedTeachingAssignmentId(string $value): void
    {
        if (! $value || $this->editingId) {
            return;
        }

        $ta = TeachingAssignment::query()->with(['subject', 'classroom', 'semester'])->find($value);
        if ($ta) {
            $this->code = strtoupper($ta->subject->code.'-'.$ta->classroom->code);
            $this->title = $ta->subject->name.' — '.$ta->classroom->name;
            $this->description = 'Kelas pembelajaran daring untuk '.$ta->subject->name.' kelas '.$ta->classroom->name.' ('.$ta->semester->name.').';
        }
    }

    public function openCreate(): void
    {
        abort_unless($this->canManageCourses(), 403);
        $this->reset(['editingId', 'teaching_assignment_id', 'code', 'title', 'description']);
        $this->cover_color = 'indigo';
        $this->is_active = true;
        $this->resetValidation();
        $this->showFormModal = true;
    }

    public function openEdit(int $id): void
    {
        abort_unless($this->canManageCourses(), 403);
        $course = LmsCourse::query()->findOrFail($id);
        $this->editingId = $course->id;
        $this->teaching_assignment_id = (string) $course->teaching_assignment_id;
        $this->code = $course->code;
        $this->title = $course->title;
        $this->description = (string) $course->description;
        $this->cover_color = $course->cover_color;
        $this->is_active = $course->is_active;
        $this->resetValidation();
        $this->showFormModal = true;
    }

    public function confirmDelete(int $id): void
    {
        abort_unless($this->canManageCourses(), 403);
        $this->deletingId = $id;
        $this->showDeleteModal = true;
    }

    public function closeModals(): void
    {
        $this->showFormModal = false;
        $this->showDeleteModal = false;
        $this->deletingId = null;
        $this->resetValidation();
    }

    public function save(): void
    {
        abort_unless($this->canManageCourses(), 403);

        $validated = $this->validate([
            'teaching_assignment_id' => [
                'required', 'exists:teaching_assignments,id',
                Rule::unique('lms_courses', 'teaching_assignment_id')->ignore($this->editingId),
            ],
            'code' => ['required', 'string', 'max:40', Rule::unique('lms_courses', 'code')->ignore($this->editingId)],
            'title' => ['required', 'string', 'max:180'],
            'description' => ['nullable', 'string', 'max:1000'],
            'cover_color' => ['required', Rule::in(['indigo', 'sky', 'teal', 'slate'])],
            'is_active' => ['boolean'],
        ], [
            'teaching_assignment_id.unique' => 'Penempatan guru untuk mapel & kelas ini sudah memiliki kelas online LMS.',
            'code.unique' => 'Kode kelas online sudah digunakan.',
        ]);

        $ta = TeachingAssignment::query()->findOrFail($validated['teaching_assignment_id']);

        $payload = [
            'teaching_assignment_id' => $ta->id,
            'classroom_id' => $ta->classroom_id,
            'subject_id' => $ta->subject_id,
            'staff_id' => $ta->staff_id,
            'academic_year_id' => $ta->academic_year_id,
            'semester_id' => $ta->semester_id,
            'code' => $validated['code'],
            'title' => $validated['title'],
            'description' => $validated['description'] ?: null,
            'cover_color' => $validated['cover_color'],
            'is_active' => $this->is_active,
        ];

        if ($this->editingId) {
            LmsCourse::query()->findOrFail($this->editingId)->update($payload);
            session()->flash('success', 'Kelas online berhasil diperbarui.');
        } else {
            LmsCourse::query()->create($payload);
            session()->flash('success', 'Kelas online baru berhasil dibuat.');
        }

        $this->closeModals();
    }

    public function delete(): void
    {
        abort_unless($this->canManageCourses(), 403);
        if (! $this->deletingId) {
            return;
        }

        LmsCourse::query()->findOrFail($this->deletingId)->delete();
        session()->flash('success', 'Kelas online berhasil dihapus.');
        $this->closeModals();
    }

    public function render(): View
    {
        $user = Auth::user();
        $isManager = $this->canManageCourses();
        $isAdmin = $user && ($user->isSuperAdmin() || $user->hasRole(Role::ACADEMIC_ADMIN));
        $studentProfile = $user?->studentProfile;
        $staffProfile = $user?->staffProfile;

        $query = LmsCourse::query()
            ->with(['classroom', 'subject', 'teacher', 'academicYear', 'semester'])
            ->withCount([
                'materials as published_materials_count' => fn ($q) => $q->where('is_published', true),
                'assignments as published_assignments_count' => fn ($q) => $q->where('is_published', true),
                'discussions',
            ]);

        if (! $isAdmin) {
            if ($isManager && $staffProfile) {
                $query->where('staff_id', $staffProfile->id);
            } elseif (! $isManager) {
                if ($studentProfile) {
                    $enrollments = StudentClassEnrollment::query()
                        ->where('student_id', $studentProfile->id)
                        ->where('status', 'aktif')
                        ->get(['classroom_id', 'academic_year_id', 'semester_id']);

                    if ($enrollments->isEmpty()) {
                        $query->whereRaw('1 = 0');
                    } else {
                        $query->where(function ($q) use ($enrollments) {
                            foreach ($enrollments as $enr) {
                                $q->orWhere(function ($sub) use ($enr) {
                                    $sub->where('classroom_id', $enr->classroom_id)
                                        ->where('academic_year_id', $enr->academic_year_id)
                                        ->where('semester_id', $enr->semester_id);
                                });
                            }
                        });
                    }
                } else {
                    $query->whereRaw('1 = 0');
                }
            }
        }

        $courses = $query
            ->when($this->search !== '', function ($q) {
                $term = '%'.$this->search.'%';
                $q->where(function ($sub) use ($term) {
                    $sub->where('title', 'like', $term)
                        ->orWhere('code', 'like', $term)
                        ->orWhereHas('subject', fn ($sq) => $sq->where('name', 'like', $term))
                        ->orWhereHas('classroom', fn ($cq) => $cq->where('name', 'like', $term));
                });
            })
            ->when($this->academicYearFilter !== '', fn ($q) => $q->where('academic_year_id', $this->academicYearFilter))
            ->when($this->semesterFilter !== '', fn ($q) => $q->where('semester_id', $this->semesterFilter))
            ->orderByDesc('id')
            ->paginate(9);

        $availableTeachingAssignments = $isManager
            ? TeachingAssignment::query()
                ->with(['subject', 'classroom', 'teacher', 'semester'])
                ->when(! $isAdmin && $staffProfile, fn ($q) => $q->where('staff_id', $staffProfile->id))
                ->orderByDesc('id')
                ->get()
            : collect();

        return view('livewire.lms.courses-index', [
            'courses' => $courses,
            'isManager' => $isManager,
            'studentProfile' => $studentProfile,
            'availableTeachingAssignments' => $availableTeachingAssignments,
            'academicYears' => AcademicYear::query()->orderByDesc('start_date')->get(),
            'semesters' => Semester::query()->orderByDesc('start_date')->get(),
        ]);
    }
}
