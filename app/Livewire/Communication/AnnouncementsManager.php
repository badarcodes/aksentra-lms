<?php

namespace App\Livewire\Communication;

use App\Models\AcademicYear;
use App\Models\Announcement;
use App\Models\Role;
use App\Services\LmsNotificationService;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('layouts.app')]
#[Title('Pengumuman Sekolah')]
class AnnouncementsManager extends Component
{
    use WithPagination;

    public string $search = '';

    public string $categoryFilter = '';

    public string $audienceFilter = '';

    public bool $showFormModal = false;

    public bool $showDeleteModal = false;

    public ?int $editingId = null;

    public ?int $deletingId = null;

    public string $title = '';

    public string $content = '';

    public string $category = 'umum';

    public string $target_audience = 'semua';

    public bool $is_pinned = false;

    public function canManage(): bool
    {
        $user = Auth::user();

        return (bool) ($user && ($user->isSuperAdmin() || $user->hasPermission('announcements.manage')));
    }

    public function openCreate(): void
    {
        abort_unless($this->canManage(), 403);
        $this->reset(['editingId', 'title', 'content']);
        $this->category = 'umum';
        $this->target_audience = 'semua';
        $this->is_pinned = false;
        $this->resetValidation();
        $this->showFormModal = true;
    }

    public function openEdit(int $id): void
    {
        abort_unless($this->canManage(), 403);
        $ann = Announcement::query()->findOrFail($id);
        $this->editingId = $ann->id;
        $this->title = $ann->title;
        $this->content = $ann->content;
        $this->category = $ann->category;
        $this->target_audience = $ann->target_audience;
        $this->is_pinned = $ann->is_pinned;
        $this->resetValidation();
        $this->showFormModal = true;
    }

    public function save(LmsNotificationService $notifier): void
    {
        abort_unless($this->canManage(), 403);

        $validated = $this->validate([
            'title' => ['required', 'string', 'max:180'],
            'content' => ['required', 'string', 'max:5000'],
            'category' => ['required', Rule::in(['umum', 'akademik', 'ujian', 'kegiatan', 'penting'])],
            'target_audience' => ['required', Rule::in(['semua', 'guru', 'siswa', 'orang_tua'])],
            'is_pinned' => ['boolean'],
        ]);

        $payload = array_merge($validated, [
            'academic_year_id' => AcademicYear::query()->where('is_active', true)->value('id'),
            'published_at' => now(),
        ]);

        if ($this->editingId) {
            Announcement::query()->findOrFail($this->editingId)->update($payload);
            session()->flash('success', 'Pengumuman berhasil diperbarui.');
        } else {
            $payload['created_by'] = Auth::id();
            $announcement = Announcement::query()->create($payload);
            $notifier->notifyAnnouncementPublished($announcement);
            session()->flash('success', 'Pengumuman berhasil dipublikasikan & notifikasi dikirim.');
        }

        $this->closeModals();
    }

    public function confirmDelete(int $id): void
    {
        abort_unless($this->canManage(), 403);
        $this->deletingId = $id;
        $this->showDeleteModal = true;
    }

    public function delete(): void
    {
        abort_unless($this->canManage(), 403);
        if ($this->deletingId) {
            Announcement::query()->findOrFail($this->deletingId)->delete();
            session()->flash('success', 'Pengumuman berhasil dihapus.');
        }
        $this->closeModals();
    }

    public function closeModals(): void
    {
        $this->showFormModal = false;
        $this->showDeleteModal = false;
        $this->deletingId = null;
        $this->resetValidation();
    }

    public function render(): View
    {
        $user = Auth::user();
        $canManage = $this->canManage();

        $query = Announcement::query()->with('author');

        if (! $canManage && $user) {
            $allowedAudiences = ['semua'];
            if ($user->hasRole(Role::INSTRUCTOR)) {
                $allowedAudiences[] = 'guru';
            }
            if ($user->hasRole(Role::STUDENT)) {
                $allowedAudiences[] = 'siswa';
            }
            if ($user->hasRole(Role::PARENT)) {
                $allowedAudiences[] = 'orang_tua';
            }
            $query->whereIn('target_audience', $allowedAudiences);
        }

        $announcements = $query
            ->when($this->search !== '', fn ($q) => $q->where('title', 'like', '%'.$this->search.'%')->orWhere('content', 'like', '%'.$this->search.'%'))
            ->when($this->categoryFilter !== '', fn ($q) => $q->where('category', $this->categoryFilter))
            ->when($canManage && $this->audienceFilter !== '', fn ($q) => $q->where('target_audience', $this->audienceFilter))
            ->orderByDesc('is_pinned')
            ->latest('published_at')
            ->paginate(10);

        return view('livewire.communication.announcements-manager', [
            'canManage' => $canManage,
            'announcements' => $announcements,
        ]);
    }
}
