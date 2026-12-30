<?php

namespace App\Livewire\Lms;

use App\Models\LmsComment;
use App\Models\LmsCourse;
use App\Models\LmsMaterial;
use App\Models\LmsMaterialProgress;
use App\Services\LmsNotificationService;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Livewire\Component;
use Livewire\WithFileUploads;

class CourseMaterials extends Component
{
    use WithFileUploads;

    public LmsCourse $course;

    public bool $canManage = false;

    public string $search = '';

    public string $typeFilter = '';

    public bool $showFormModal = false;

    public bool $showDeleteModal = false;

    public ?int $editingId = null;

    public ?int $deletingId = null;

    // Form fields
    public int $chapter_number = 1;

    public string $chapter_title = '';

    public int $meeting_number = 1;

    public string $meeting_title = '';

    public string $title = '';

    public string $content_type = 'pdf';

    public string $description = '';

    public string $video_url = '';

    public bool $is_published = true;

    public $file = null;

    /** @var array<int, string> */
    public array $commentInputs = [];

    public function openCreate(): void
    {
        abort_unless($this->canManage, 403);
        $this->reset(['editingId', 'chapter_title', 'meeting_title', 'title', 'description', 'video_url', 'file']);
        $last = $this->course->materials()->reorder('chapter_number', 'desc')->orderByDesc('meeting_number')->first();
        $this->chapter_number = $last ? $last->chapter_number : 1;
        $this->chapter_title = $last ? $last->chapter_title : 'Bab 1';
        $this->meeting_number = $last ? ($last->meeting_number + 1) : 1;
        $this->content_type = 'pdf';
        $this->is_published = true;
        $this->resetValidation();
        $this->showFormModal = true;
    }

    public function openEdit(int $id): void
    {
        abort_unless($this->canManage, 403);
        $material = LmsMaterial::query()->where('course_id', $this->course->id)->findOrFail($id);
        $this->editingId = $material->id;
        $this->chapter_number = $material->chapter_number;
        $this->chapter_title = $material->chapter_title;
        $this->meeting_number = $material->meeting_number;
        $this->meeting_title = (string) $material->meeting_title;
        $this->title = $material->title;
        $this->content_type = $material->content_type;
        $this->description = (string) $material->description;
        $this->video_url = (string) $material->video_url;
        $this->is_published = $material->is_published;
        $this->file = null;
        $this->resetValidation();
        $this->showFormModal = true;
    }

    public function confirmDelete(int $id): void
    {
        abort_unless($this->canManage, 403);
        $this->deletingId = $id;
        $this->showDeleteModal = true;
    }

    public function closeModals(): void
    {
        $this->showFormModal = false;
        $this->showDeleteModal = false;
        $this->deletingId = null;
        $this->file = null;
        $this->resetValidation();
    }

    public function save(LmsNotificationService $notifier): void
    {
        abort_unless($this->canManage, 403);

        $fileRule = match ($this->content_type) {
            'pdf' => ['nullable', 'file', 'mimes:pdf', 'max:10240'],
            'word' => ['nullable', 'file', 'mimes:doc,docx', 'max:10240'],
            'powerpoint' => ['nullable', 'file', 'mimes:ppt,pptx', 'max:15360'],
            'image' => ['nullable', 'file', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
            'video' => ['nullable', 'file', 'mimes:mp4,webm,mov', 'max:25600'],
            default => ['nullable', 'file', 'mimes:pdf,doc,docx,ppt,pptx,jpg,jpeg,png,webp', 'max:10240'],
        };

        $validated = $this->validate([
            'chapter_number' => ['required', 'integer', 'min:1', 'max:99'],
            'chapter_title' => ['required', 'string', 'max:160'],
            'meeting_number' => ['required', 'integer', 'min:1', 'max:99'],
            'meeting_title' => ['nullable', 'string', 'max:160'],
            'title' => ['required', 'string', 'max:180'],
            'content_type' => ['required', Rule::in(['pdf', 'word', 'powerpoint', 'image', 'video', 'text'])],
            'description' => ['nullable', 'string', 'max:2000'],
            'video_url' => ['nullable', 'url', 'max:255'],
            'is_published' => ['boolean'],
            'file' => $fileRule,
        ], [
            'file.mimes' => 'Format berkas tidak sesuai dengan jenis materi yang dipilih.',
            'file.max' => 'Ukuran berkas melebihi batas maksimal yang diizinkan.',
        ]);

        $payload = [
            'course_id' => $this->course->id,
            'chapter_number' => $validated['chapter_number'],
            'chapter_title' => $validated['chapter_title'],
            'meeting_number' => $validated['meeting_number'],
            'meeting_title' => $validated['meeting_title'] ?: null,
            'title' => $validated['title'],
            'content_type' => $validated['content_type'],
            'description' => $validated['description'] ?: null,
            'video_url' => $validated['video_url'] ?: null,
            'is_published' => $this->is_published,
            'published_at' => $this->is_published ? now() : null,
        ];

        $existing = $this->editingId
            ? LmsMaterial::query()->where('course_id', $this->course->id)->findOrFail($this->editingId)
            : null;

        if ($this->file) {
            if ($existing?->file_path) {
                Storage::disk('local')->delete($existing->file_path);
            }

            $storedPath = $this->file->store('lms/materials/'.$this->course->id, 'local');
            $payload['file_path'] = $storedPath;
            $payload['file_name'] = $this->file->getClientOriginalName();
            $payload['file_mime'] = $this->file->getMimeType();
            $payload['file_size'] = $this->file->getSize();
        }

        if ($existing) {
            $existing->update($payload);
            session()->flash('success', 'Materi pembelajaran berhasil diperbarui.');
        } else {
            $payload['created_by'] = Auth::id();
            $material = LmsMaterial::query()->create($payload);
            $notifier->notifyMaterialPublished($material);
            session()->flash('success', 'Materi pembelajaran baru berhasil ditambahkan & notifikasi dikirim ke siswa.');
        }

        $this->closeModals();
    }

    public function delete(): void
    {
        abort_unless($this->canManage, 403);
        if (! $this->deletingId) {
            return;
        }

        $material = LmsMaterial::query()->where('course_id', $this->course->id)->findOrFail($this->deletingId);
        if ($material->file_path) {
            Storage::disk('local')->delete($material->file_path);
        }
        $material->delete();

        session()->flash('success', 'Materi pembelajaran berhasil dihapus.');
        $this->closeModals();
    }

    public function toggleCompletion(int $materialId): void
    {
        $student = Auth::user()?->studentProfile;
        if (! $student) {
            return;
        }

        $material = LmsMaterial::query()
            ->where('course_id', $this->course->id)
            ->where('is_published', true)
            ->findOrFail($materialId);

        $progress = LmsMaterialProgress::query()->firstOrNew([
            'material_id' => $material->id,
            'student_id' => $student->id,
        ]);

        $newState = ! $progress->is_completed;
        $progress->is_completed = $newState;
        $progress->completed_at = $newState ? now() : null;
        $progress->save();
    }

    public function addComment(int $materialId): void
    {
        $body = trim($this->commentInputs[$materialId] ?? '');
        if ($body === '') {
            return;
        }

        $material = LmsMaterial::query()->where('course_id', $this->course->id)->findOrFail($materialId);

        LmsComment::query()->create([
            'commentable_type' => LmsMaterial::class,
            'commentable_id' => $material->id,
            'user_id' => Auth::id(),
            'body' => $body,
        ]);

        $this->commentInputs[$materialId] = '';
    }

    public function render(): View
    {
        $student = Auth::user()?->studentProfile;

        $materials = $this->course->materials()
            ->with(['comments.author', 'author'])
            ->when(! $this->canManage, fn ($q) => $q->where('is_published', true))
            ->when($this->search !== '', function ($q) {
                $term = '%'.$this->search.'%';
                $q->where(fn ($sub) => $sub->where('title', 'like', $term)->orWhere('chapter_title', 'like', $term)->orWhere('meeting_title', 'like', $term));
            })
            ->when($this->typeFilter !== '', fn ($q) => $q->where('content_type', $this->typeFilter))
            ->get();

        $completedIds = $student
            ? LmsMaterialProgress::query()
                ->where('student_id', $student->id)
                ->where('is_completed', true)
                ->whereIn('material_id', $materials->pluck('id'))
                ->pluck('material_id')
                ->all()
            : [];

        $groupedByChapter = $materials->groupBy(fn (LmsMaterial $m) => "Bab {$m->chapter_number}: {$m->chapter_title}");

        return view('livewire.lms.course-materials', [
            'groupedByChapter' => $groupedByChapter,
            'completedIds' => $completedIds,
            'studentProfile' => $student,
        ]);
    }
}
