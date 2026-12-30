<?php

namespace App\Livewire\Exam;

use App\Models\AcademicYear;
use App\Models\Classroom;
use App\Models\ReportCard;
use App\Models\Role;
use App\Models\Semester;
use App\Services\GradeCalculationService;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('layouts.app')]
#[Title('Rapor Siswa')]
class ReportCardsManager extends Component
{
    use WithPagination;

    public string $academic_year_id = '';

    public string $semester_id = '';

    public string $classroom_id = '';

    public string $search = '';

    // Edit report card modal
    public bool $showEditModal = false;

    public ?int $editingId = null;

    public int $sick_days = 0;

    public int $permission_days = 0;

    public int $absent_days = 0;

    public string $conduct_grade = 'Baik';

    public string $promotion_status = 'proses';

    public string $homeroom_notes = '';

    public bool $is_published = false;

    public function mount(): void
    {
        $this->academic_year_id = (string) (AcademicYear::query()->where('is_active', true)->value('id') ?? '');
        $this->semester_id = (string) (Semester::query()->where('is_active', true)->value('id') ?? '');
        $this->classroom_id = (string) (Classroom::query()->orderBy('id')->value('id') ?? '');
    }

    public function canManage(): bool
    {
        $user = Auth::user();

        return (bool) ($user && ($user->isSuperAdmin() || $user->hasRole(Role::ACADEMIC_ADMIN) || $user->hasPermission('assignments.grade')));
    }

    public function generateClassReports(GradeCalculationService $calculator): void
    {
        abort_unless($this->canManage(), 403);

        $this->validate([
            'academic_year_id' => ['required', 'exists:academic_years,id'],
            'semester_id' => ['required', 'exists:semesters,id'],
            'classroom_id' => ['required', 'exists:classrooms,id'],
        ]);

        $classroom = Classroom::query()->findOrFail($this->classroom_id);
        $count = $calculator->generateClassReportCards(
            $classroom,
            (int) $this->academic_year_id,
            (int) $this->semester_id
        );

        session()->flash('success', "Rapor untuk {$count} siswa kelas {$classroom->name} berhasil dibuat / diperbarui.");
    }

    public function openEdit(int $id): void
    {
        abort_unless($this->canManage(), 403);
        $rc = ReportCard::query()->findOrFail($id);
        $this->editingId = $rc->id;
        $this->sick_days = $rc->sick_days;
        $this->permission_days = $rc->permission_days;
        $this->absent_days = $rc->absent_days;
        $this->conduct_grade = $rc->conduct_grade;
        $this->promotion_status = $rc->promotion_status;
        $this->homeroom_notes = (string) $rc->homeroom_notes;
        $this->is_published = $rc->is_published;
        $this->resetValidation();
        $this->showEditModal = true;
    }

    public function saveEdit(): void
    {
        abort_unless($this->canManage(), 403);

        $validated = $this->validate([
            'sick_days' => ['required', 'integer', 'min:0', 'max:200'],
            'permission_days' => ['required', 'integer', 'min:0', 'max:200'],
            'absent_days' => ['required', 'integer', 'min:0', 'max:200'],
            'conduct_grade' => ['required', 'string', 'max:20'],
            'promotion_status' => ['required', Rule::in(['proses', 'naik_kelas', 'tinggal_kelas', 'lulus'])],
            'homeroom_notes' => ['nullable', 'string', 'max:1000'],
            'is_published' => ['boolean'],
        ]);

        ReportCard::query()->findOrFail($this->editingId)->update($validated);
        session()->flash('success', 'Data rapor siswa berhasil diperbarui.');
        $this->closeModals();
    }

    public function closeModals(): void
    {
        $this->showEditModal = false;
        $this->editingId = null;
        $this->resetValidation();
    }

    public function render(): View
    {
        $user = Auth::user();
        $isManager = $this->canManage();
        $studentProfile = $user?->studentProfile;

        $query = ReportCard::query()
            ->with(['student', 'classroom', 'academicYear', 'semester']);

        if (! $isManager) {
            $query->where('is_published', true);
            if ($studentProfile) {
                $query->where('student_id', $studentProfile->id);
            } else {
                $query->whereRaw('1 = 0');
            }
        } else {
            $query
                ->when($this->academic_year_id !== '', fn ($q) => $q->where('academic_year_id', $this->academic_year_id))
                ->when($this->semester_id !== '', fn ($q) => $q->where('semester_id', $this->semester_id))
                ->when($this->classroom_id !== '', fn ($q) => $q->where('classroom_id', $this->classroom_id));
        }

        $reportCards = $query
            ->when($this->search !== '', function ($q) {
                $term = '%'.$this->search.'%';
                $q->whereHas('student', fn ($sq) => $sq->where('full_name', 'like', $term)->orWhere('nis', 'like', $term));
            })
            ->orderBy('rank_in_class')
            ->paginate(10);

        return view('livewire.exam.report-cards-manager', [
            'isManager' => $isManager,
            'reportCards' => $reportCards,
            'academicYears' => AcademicYear::query()->orderByDesc('start_date')->get(),
            'semesters' => Semester::query()->orderByDesc('start_date')->get(),
            'classrooms' => Classroom::query()->orderBy('grade_level')->orderBy('name')->get(),
        ]);
    }
}
