<?php

namespace App\Livewire\Lms;

use App\Models\LmsAssignment;
use App\Models\LmsComment;
use App\Models\LmsCourse;
use App\Models\LmsSubmission;
use App\Services\LmsNotificationService;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use Livewire\Component;
use Livewire\WithFileUploads;

class CourseAssignments extends Component
{
    use WithFileUploads;

    public LmsCourse $course;

    public bool $canManage = false;

    // Teacher assignment CRUD modal
    public bool $showFormModal = false;

    public bool $showDeleteModal = false;

    public ?int $editingId = null;

    public ?int $deletingId = null;

    public string $title = '';

    public string $description = '';

    public string $due_at = '';

    public int $max_score = 100;

    public bool $allow_late_submission = true;

    public bool $is_published = true;

    public $attachment = null;

    // Student submission modal
    public bool $showSubmitModal = false;

    public ?int $submittingAssignmentId = null;

    public string $submission_text = '';

    public $submission_file = null;

    // Teacher grading modal
    public bool $showSubmissionsModal = false;

    public ?int $inspectingAssignmentId = null;

    /** @var array<int, string> */
    public array $gradeScores = [];

    /** @var array<int, string> */
    public array $gradeFeedbacks = [];

    /** @var array<int, string> */
    public array $commentInputs = [];

    public function openCreate(): void
    {
        abort_unless($this->canManage, 403);
        $this->reset(['editingId', 'title', 'description', 'attachment']);
        $this->due_at = now()->addDays(7)->format('Y-m-d\TH:i');
        $this->max_score = 100;
        $this->allow_late_submission = true;
        $this->is_published = true;
        $this->resetValidation();
        $this->showFormModal = true;
    }

    public function openEdit(int $id): void
    {
        abort_unless($this->canManage, 403);
        $assignment = LmsAssignment::query()->where('course_id', $this->course->id)->findOrFail($id);
        $this->editingId = $assignment->id;
        $this->title = $assignment->title;
        $this->description = (string) $assignment->description;
        $this->due_at = $assignment->due_at->format('Y-m-d\TH:i');
        $this->max_score = $assignment->max_score;
        $this->allow_late_submission = $assignment->allow_late_submission;
        $this->is_published = $assignment->is_published;
        $this->attachment = null;
        $this->resetValidation();
        $this->showFormModal = true;
    }

    public function saveAssignment(LmsNotificationService $notifier): void
    {
        abort_unless($this->canManage, 403);

        $validated = $this->validate([
            'title' => ['required', 'string', 'max:180'],
            'description' => ['nullable', 'string', 'max:3000'],
            'due_at' => ['required', 'date'],
            'max_score' => ['required', 'integer', 'min:1', 'max:1000'],
            'allow_late_submission' => ['boolean'],
            'is_published' => ['boolean'],
            'attachment' => ['nullable', 'file', 'mimes:pdf,doc,docx,ppt,pptx,jpg,jpeg,png,webp,zip', 'max:10240'],
        ], [
            'attachment.mimes' => 'Format lampiran tugas tidak didukung (PDF, Word, PPT, Gambar, ZIP).',
            'attachment.max' => 'Ukuran lampiran maksimal 10 MB.',
        ]);

        $payload = [
            'course_id' => $this->course->id,
            'title' => $validated['title'],
            'description' => $validated['description'] ?: null,
            'due_at' => $validated['due_at'],
            'max_score' => $validated['max_score'],
            'allow_late_submission' => $this->allow_late_submission,
            'is_published' => $this->is_published,
        ];

        $existing = $this->editingId
            ? LmsAssignment::query()->where('course_id', $this->course->id)->findOrFail($this->editingId)
            : null;

        if ($this->attachment) {
            if ($existing?->attachment_path) {
                Storage::disk('local')->delete($existing->attachment_path);
            }
            $payload['attachment_path'] = $this->attachment->store('lms/assignments/'.$this->course->id, 'local');
            $payload['attachment_name'] = $this->attachment->getClientOriginalName();
            $payload['attachment_mime'] = $this->attachment->getMimeType();
            $payload['attachment_size'] = $this->attachment->getSize();
        }

        if ($existing) {
            $existing->update($payload);
            session()->flash('success', 'Tugas berhasil diperbarui.');
        } else {
            $payload['created_by'] = Auth::id();
            $assignment = LmsAssignment::query()->create($payload);
            $notifier->notifyAssignmentCreated($assignment);
            session()->flash('success', 'Tugas baru berhasil dibuat & notifikasi dikirim ke siswa.');
        }

        $this->closeModals();
    }

    public function confirmDelete(int $id): void
    {
        abort_unless($this->canManage, 403);
        $this->deletingId = $id;
        $this->showDeleteModal = true;
    }

    public function deleteAssignment(): void
    {
        abort_unless($this->canManage, 403);
        if (! $this->deletingId) {
            return;
        }

        $assignment = LmsAssignment::query()->where('course_id', $this->course->id)->findOrFail($this->deletingId);
        if ($assignment->attachment_path) {
            Storage::disk('local')->delete($assignment->attachment_path);
        }
        $assignment->delete();

        session()->flash('success', 'Tugas berhasil dihapus.');
        $this->closeModals();
    }

    // --- Student Submission ---
    public function openSubmitModal(int $assignmentId): void
    {
        $student = Auth::user()?->studentProfile;
        abort_unless($student, 403, 'Hanya akun siswa yang dapat mengumpulkan tugas.');

        $assignment = LmsAssignment::query()->where('course_id', $this->course->id)->findOrFail($assignmentId);
        $existing = LmsSubmission::query()
            ->where('assignment_id', $assignment->id)
            ->where('student_id', $student->id)
            ->first();

        $this->submittingAssignmentId = $assignment->id;
        $this->submission_text = (string) ($existing?->submission_text ?? '');
        $this->submission_file = null;
        $this->resetValidation();
        $this->showSubmitModal = true;
    }

    public function submitAssignment(): void
    {
        $student = Auth::user()?->studentProfile;
        abort_unless($student, 403);

        $assignment = LmsAssignment::query()->where('course_id', $this->course->id)->findOrFail($this->submittingAssignmentId);

        if ($assignment->isPastDue() && ! $assignment->allow_late_submission) {
            $this->addError('submission_text', 'Batas waktu pengumpulan tugas telah berakhir.');

            return;
        }

        $this->validate([
            'submission_text' => ['nullable', 'string', 'max:5000', 'required_without:submission_file'],
            'submission_file' => ['nullable', 'file', 'mimes:pdf,doc,docx,ppt,pptx,jpg,jpeg,png,webp,zip', 'max:10240'],
        ], [
            'submission_text.required_without' => 'Harap tulis jawaban teks atau unggah berkas tugas.',
            'submission_file.mimes' => 'Format berkas tugas tidak valid (PDF, Word, PPT, Gambar, ZIP).',
            'submission_file.max' => 'Ukuran berkas maksimal 10 MB.',
        ]);

        $existing = LmsSubmission::query()
            ->where('assignment_id', $assignment->id)
            ->where('student_id', $student->id)
            ->first();

        $isLate = $assignment->isPastDue();
        $payload = [
            'submission_text' => $this->submission_text ?: null,
            'submitted_at' => now(),
            'is_late' => $isLate,
            'status' => $isLate ? 'late' : 'submitted',
        ];

        if ($this->submission_file) {
            if ($existing?->file_path) {
                Storage::disk('local')->delete($existing->file_path);
            }
            $payload['file_path'] = $this->submission_file->store('lms/submissions/'.$assignment->id, 'local');
            $payload['file_name'] = $this->submission_file->getClientOriginalName();
            $payload['file_mime'] = $this->submission_file->getMimeType();
            $payload['file_size'] = $this->submission_file->getSize();
        }

        LmsSubmission::query()->updateOrCreate(
            ['assignment_id' => $assignment->id, 'student_id' => $student->id],
            $payload
        );

        session()->flash('success', 'Tugas berhasil dikumpulkan.');
        $this->closeModals();
    }

    // --- Teacher Grading ---
    public function openSubmissionsModal(int $assignmentId): void
    {
        abort_unless($this->canManage, 403);
        $this->inspectingAssignmentId = $assignmentId;

        $submissions = LmsSubmission::query()
            ->where('assignment_id', $assignmentId)
            ->get();

        $this->gradeScores = [];
        $this->gradeFeedbacks = [];
        foreach ($submissions as $sub) {
            $this->gradeScores[$sub->id] = $sub->score !== null ? (string) $sub->score : '';
            $this->gradeFeedbacks[$sub->id] = (string) ($sub->feedback ?? '');
        }

        $this->showSubmissionsModal = true;
    }

    public function gradeSubmission(int $submissionId, LmsNotificationService $notifier): void
    {
        abort_unless($this->canManage, 403);

        $submission = LmsSubmission::query()
            ->with(['assignment', 'student.user'])
            ->findOrFail($submissionId);

        $score = $this->gradeScores[$submissionId] ?? null;
        $max = $submission->assignment->max_score;

        if ($score === null || $score === '' || ! is_numeric($score) || $score < 0 || $score > $max) {
            $this->addError('gradeScores.'.$submissionId, "Nilai harus antara 0 hingga {$max}.");

            return;
        }

        $submission->update([
            'score' => (float) $score,
            'feedback' => trim($this->gradeFeedbacks[$submissionId] ?? '') ?: null,
            'graded_by' => Auth::id(),
            'graded_at' => now(),
            'status' => 'graded',
        ]);

        $notifier->notifySubmissionGraded($submission);
        session()->flash('success', 'Nilai untuk '.$submission->student?->full_name.' berhasil disimpan.');
    }

    // --- Comments on Assignment ---
    public function addComment(int $assignmentId): void
    {
        $body = trim($this->commentInputs[$assignmentId] ?? '');
        if ($body === '') {
            return;
        }

        $assignment = LmsAssignment::query()->where('course_id', $this->course->id)->findOrFail($assignmentId);

        LmsComment::query()->create([
            'commentable_type' => LmsAssignment::class,
            'commentable_id' => $assignment->id,
            'user_id' => Auth::id(),
            'body' => $body,
        ]);

        $this->commentInputs[$assignmentId] = '';
    }

    public function closeModals(): void
    {
        $this->showFormModal = false;
        $this->showDeleteModal = false;
        $this->showSubmitModal = false;
        $this->showSubmissionsModal = false;
        $this->deletingId = null;
        $this->submittingAssignmentId = null;
        $this->inspectingAssignmentId = null;
        $this->attachment = null;
        $this->submission_file = null;
        $this->resetValidation();
    }

    public function render(): View
    {
        $student = Auth::user()?->studentProfile;

        $assignments = $this->course->assignments()
            ->with(['comments.author', 'submissions.student'])
            ->withCount('submissions')
            ->when(! $this->canManage, fn ($q) => $q->where('is_published', true))
            ->get();

        $inspectingAssignment = $this->inspectingAssignmentId
            ? LmsAssignment::query()->with(['submissions.student'])->find($this->inspectingAssignmentId)
            : null;

        return view('livewire.lms.course-assignments', [
            'assignments' => $assignments,
            'studentProfile' => $student,
            'inspectingAssignment' => $inspectingAssignment,
            'enrolledCount' => $this->course->enrolledStudents()->count(),
        ]);
    }
}
