<?php

namespace App\Livewire\Lms;

use App\Models\LmsCourse;
use App\Models\Role;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Url;
use Livewire\Component;

#[Layout('layouts.app')]
class CourseDetail extends Component
{
    public LmsCourse $course;

    #[Url(as: 'tab')]
    public string $activeTab = 'materials'; // materials | assignments | discussions | progress

    public function mount(LmsCourse $course): void
    {
        $user = Auth::user();
        abort_unless($user && $course->isAccessibleBy($user), 403, 'Anda tidak memiliki akses ke kelas online ini.');

        $this->course = $course->load(['classroom', 'subject', 'teacher', 'academicYear', 'semester']);
    }

    public function setTab(string $tab): void
    {
        if (in_array($tab, ['materials', 'assignments', 'discussions', 'progress'], true)) {
            $this->activeTab = $tab;
        }
    }

    public function render(): View
    {
        $user = Auth::user();
        $canManage = (bool) ($user && ($user->isSuperAdmin() || $user->hasRole(Role::ACADEMIC_ADMIN) || $user->hasPermission('courses.manage')));
        $studentProfile = $user?->studentProfile;
        $progress = (! $canManage && $studentProfile) ? $this->course->studentProgress($studentProfile) : null;

        return view('livewire.lms.course-detail', [
            'canManage' => $canManage,
            'studentProfile' => $studentProfile,
            'progress' => $progress,
        ])->title($this->course->title);
    }
}
