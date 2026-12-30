<?php

namespace App\Livewire\Lms;

use App\Models\LmsCourse;
use App\Models\LmsDiscussion;
use App\Models\LmsDiscussionReply;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;
use Livewire\Component;

class CourseDiscussions extends Component
{
    public LmsCourse $course;

    public bool $canManage = false;

    public string $title = '';

    public string $body = '';

    /** @var array<int, string> */
    public array $replyInputs = [];

    public function createDiscussion(): void
    {
        $validated = $this->validate([
            'title' => ['required', 'string', 'max:180'],
            'body' => ['required', 'string', 'max:3000'],
        ]);

        LmsDiscussion::query()->create([
            'course_id' => $this->course->id,
            'user_id' => Auth::id(),
            'title' => $validated['title'],
            'body' => $validated['body'],
        ]);

        $this->reset(['title', 'body']);
        session()->flash('success', 'Topik diskusi berhasil dibuat.');
    }

    public function addReply(int $discussionId): void
    {
        $body = trim($this->replyInputs[$discussionId] ?? '');
        if ($body === '') {
            return;
        }

        $discussion = LmsDiscussion::query()->where('course_id', $this->course->id)->findOrFail($discussionId);
        if ($discussion->is_locked && ! $this->canManage) {
            return;
        }

        LmsDiscussionReply::query()->create([
            'discussion_id' => $discussion->id,
            'user_id' => Auth::id(),
            'body' => $body,
        ]);

        $this->replyInputs[$discussionId] = '';
    }

    public function togglePin(int $discussionId): void
    {
        abort_unless($this->canManage, 403);
        $discussion = LmsDiscussion::query()->where('course_id', $this->course->id)->findOrFail($discussionId);
        $discussion->update(['is_pinned' => ! $discussion->is_pinned]);
    }

    public function deleteDiscussion(int $discussionId): void
    {
        $discussion = LmsDiscussion::query()->where('course_id', $this->course->id)->findOrFail($discussionId);
        abort_unless($this->canManage || $discussion->user_id === Auth::id(), 403);
        $discussion->delete();
        session()->flash('success', 'Topik diskusi berhasil dihapus.');
    }

    public function render(): View
    {
        $discussions = $this->course->discussions()
            ->with(['author.roles', 'replies.author.roles'])
            ->get();

        return view('livewire.lms.course-discussions', [
            'discussions' => $discussions,
        ]);
    }
}
