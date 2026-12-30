<?php

namespace App\Livewire\Exam;

use App\Models\Question;
use App\Models\QuestionBank;
use App\Models\Subject;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('layouts.app')]
#[Title('Bank Soal')]
class QuestionBankManager extends Component
{
    use WithPagination;

    public string $search = '';

    public string $subjectFilter = '';

    public string $categoryFilter = '';

    // Bank modal
    public bool $showBankModal = false;

    public bool $showDeleteBankModal = false;

    public ?int $editingBankId = null;

    public ?int $deletingBankId = null;

    public string $subject_id = '';

    public string $title = '';

    public string $category = 'Kuis';

    public string $grade_level = 'X';

    public string $description = '';

    public bool $is_active = true;

    // Questions modal for a selected bank
    public bool $showQuestionsModal = false;

    public ?int $activeBankId = null;

    public ?int $editingQuestionId = null;

    public string $q_type = 'multiple_choice';

    public string $q_text = '';

    public string $option_a = '';

    public string $option_b = '';

    public string $option_c = '';

    public string $option_d = '';

    public string $q_correct_option = 'A';

    public int $q_points = 10;

    public string $q_difficulty = 'medium';

    public string $q_explanation = '';

    public function updatedSearch(): void
    {
        $this->resetPage();
    }

    public function updatedSubjectFilter(): void
    {
        $this->resetPage();
    }

    public function updatedCategoryFilter(): void
    {
        $this->resetPage();
    }

    public function openCreateBank(): void
    {
        $this->reset(['editingBankId', 'subject_id', 'title', 'description']);
        $this->category = 'Kuis';
        $this->grade_level = 'X';
        $this->is_active = true;
        $this->resetValidation();
        $this->showBankModal = true;
    }

    public function openEditBank(int $id): void
    {
        $bank = QuestionBank::query()->findOrFail($id);
        $this->editingBankId = $bank->id;
        $this->subject_id = (string) $bank->subject_id;
        $this->title = $bank->title;
        $this->category = $bank->category;
        $this->grade_level = (string) $bank->grade_level;
        $this->description = (string) $bank->description;
        $this->is_active = $bank->is_active;
        $this->resetValidation();
        $this->showBankModal = true;
    }

    public function saveBank(): void
    {
        $validated = $this->validate([
            'subject_id' => ['required', 'exists:subjects,id'],
            'title' => ['required', 'string', 'max:180'],
            'category' => ['required', 'string', 'max:80'],
            'grade_level' => ['nullable', 'string', 'max:30'],
            'description' => ['nullable', 'string', 'max:1000'],
            'is_active' => ['boolean'],
        ]);

        $payload = [
            'subject_id' => $validated['subject_id'],
            'title' => $validated['title'],
            'category' => $validated['category'],
            'grade_level' => $validated['grade_level'] ?: null,
            'description' => $validated['description'] ?: null,
            'is_active' => $this->is_active,
        ];

        if ($this->editingBankId) {
            QuestionBank::query()->findOrFail($this->editingBankId)->update($payload);
            session()->flash('success', 'Bank soal berhasil diperbarui.');
        } else {
            $payload['created_by'] = Auth::id();
            QuestionBank::query()->create($payload);
            session()->flash('success', 'Bank soal baru berhasil dibuat.');
        }

        $this->closeModals();
    }

    public function confirmDeleteBank(int $id): void
    {
        $this->deletingBankId = $id;
        $this->showDeleteBankModal = true;
    }

    public function deleteBank(): void
    {
        if (! $this->deletingBankId) {
            return;
        }

        try {
            QuestionBank::query()->findOrFail($this->deletingBankId)->delete();
            session()->flash('success', 'Bank soal berhasil dihapus.');
        } catch (QueryException) {
            session()->flash('error', 'Bank soal tidak dapat dihapus karena sedang digunakan oleh jadwal ujian.');
        }

        $this->closeModals();
    }

    // --- Question Management inside Bank ---
    public function openQuestions(int $bankId): void
    {
        $this->activeBankId = $bankId;
        $this->resetQuestionForm();
        $this->showQuestionsModal = true;
    }

    public function editQuestion(int $questionId): void
    {
        $q = Question::query()->where('question_bank_id', $this->activeBankId)->findOrFail($questionId);
        $this->editingQuestionId = $q->id;
        $this->q_type = $q->type;
        $this->q_text = $q->question_text;
        $this->q_points = $q->points;
        $this->q_difficulty = $q->difficulty;
        $this->q_explanation = (string) $q->explanation;
        $this->q_correct_option = (string) ($q->correct_option ?? 'A');

        $opts = collect($q->options ?? [])->keyBy('key');
        $this->option_a = (string) ($opts->get('A')['text'] ?? '');
        $this->option_b = (string) ($opts->get('B')['text'] ?? '');
        $this->option_c = (string) ($opts->get('C')['text'] ?? '');
        $this->option_d = (string) ($opts->get('D')['text'] ?? '');
        $this->resetValidation();
    }

    public function saveQuestion(): void
    {
        if (! $this->activeBankId) {
            return;
        }

        $rules = [
            'q_type' => ['required', Rule::in(['multiple_choice', 'essay'])],
            'q_text' => ['required', 'string', 'max:3000'],
            'q_points' => ['required', 'integer', 'min:1', 'max:100'],
            'q_difficulty' => ['required', Rule::in(['easy', 'medium', 'hard'])],
            'q_explanation' => ['nullable', 'string', 'max:2000'],
        ];

        if ($this->q_type === 'multiple_choice') {
            $rules['option_a'] = ['required', 'string', 'max:500'];
            $rules['option_b'] = ['required', 'string', 'max:500'];
            $rules['option_c'] = ['required', 'string', 'max:500'];
            $rules['option_d'] = ['required', 'string', 'max:500'];
            $rules['q_correct_option'] = ['required', Rule::in(['A', 'B', 'C', 'D'])];
        }

        $this->validate($rules);

        $payload = [
            'question_bank_id' => $this->activeBankId,
            'type' => $this->q_type,
            'question_text' => $this->q_text,
            'options' => $this->q_type === 'multiple_choice'
                ? [
                    ['key' => 'A', 'text' => $this->option_a],
                    ['key' => 'B', 'text' => $this->option_b],
                    ['key' => 'C', 'text' => $this->option_c],
                    ['key' => 'D', 'text' => $this->option_d],
                ]
                : null,
            'correct_option' => $this->q_type === 'multiple_choice' ? $this->q_correct_option : null,
            'points' => $this->q_points,
            'difficulty' => $this->q_difficulty,
            'explanation' => $this->q_explanation ?: null,
        ];

        if ($this->editingQuestionId) {
            Question::query()->where('question_bank_id', $this->activeBankId)->findOrFail($this->editingQuestionId)->update($payload);
            session()->flash('success', 'Soal berhasil diperbarui.');
        } else {
            Question::query()->create($payload);
            session()->flash('success', 'Soal baru berhasil ditambahkan ke bank soal.');
        }

        $this->resetQuestionForm();
    }

    public function deleteQuestion(int $questionId): void
    {
        Question::query()->where('question_bank_id', $this->activeBankId)->findOrFail($questionId)->delete();
        session()->flash('success', 'Soal berhasil dihapus.');
    }

    public function resetQuestionForm(): void
    {
        $this->reset(['editingQuestionId', 'q_text', 'option_a', 'option_b', 'option_c', 'option_d', 'q_explanation']);
        $this->q_type = 'multiple_choice';
        $this->q_correct_option = 'A';
        $this->q_points = 10;
        $this->q_difficulty = 'medium';
        $this->resetValidation();
    }

    public function closeModals(): void
    {
        $this->showBankModal = false;
        $this->showDeleteBankModal = false;
        $this->showQuestionsModal = false;
        $this->deletingBankId = null;
        $this->activeBankId = null;
        $this->resetValidation();
    }

    public function render(): View
    {
        $banks = QuestionBank::query()
            ->with(['subject', 'author'])
            ->withCount([
                'questions',
                'questions as mc_count' => fn ($q) => $q->where('type', 'multiple_choice'),
                'questions as essay_count' => fn ($q) => $q->where('type', 'essay'),
            ])
            ->when($this->search !== '', function ($q) {
                $term = '%'.$this->search.'%';
                $q->where(fn ($sub) => $sub->where('title', 'like', $term)->orWhere('category', 'like', $term));
            })
            ->when($this->subjectFilter !== '', fn ($q) => $q->where('subject_id', $this->subjectFilter))
            ->when($this->categoryFilter !== '', fn ($q) => $q->where('category', $this->categoryFilter))
            ->latest('id')
            ->paginate(10);

        $activeBank = $this->activeBankId
            ? QuestionBank::query()->with(['subject', 'questions'])->find($this->activeBankId)
            : null;

        return view('livewire.exam.question-bank-manager', [
            'banks' => $banks,
            'activeBank' => $activeBank,
            'subjects' => Subject::query()->where('is_active', true)->orderBy('name')->get(),
        ]);
    }
}
