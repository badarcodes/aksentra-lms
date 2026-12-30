<?php

namespace App\Livewire\Calendar;

use App\Models\AcademicEvent;
use App\Models\AcademicYear;
use App\Models\Exam;
use App\Models\Semester;
use Carbon\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('layouts.app')]
#[Title('Kalender Akademik')]
class AcademicCalendar extends Component
{
    public int $year;

    public int $month;

    public string $selectedDate = '';

    public string $categoryFilter = '';

    public string $search = '';

    // Event CRUD modal
    public bool $showFormModal = false;

    public bool $showDeleteModal = false;

    public ?int $editingId = null;

    public ?int $deletingId = null;

    public string $title = '';

    public string $category = 'kegiatan';

    public string $start_date = '';

    public string $end_date = '';

    public string $location = '';

    public string $description = '';

    public bool $is_holiday = false;

    public function mount(): void
    {
        $now = now();
        $this->year = (int) $now->year;
        $this->month = (int) $now->month;
        $this->selectedDate = $now->toDateString();
    }

    public function canManage(): bool
    {
        $user = Auth::user();

        return (bool) ($user && ($user->isSuperAdmin() || $user->hasPermission('calendar.manage')));
    }

    public function previousMonth(): void
    {
        $date = Carbon::create($this->year, $this->month, 1)->subMonth();
        $this->year = $date->year;
        $this->month = $date->month;
    }

    public function nextMonth(): void
    {
        $date = Carbon::create($this->year, $this->month, 1)->addMonth();
        $this->year = $date->year;
        $this->month = $date->month;
    }

    public function goToToday(): void
    {
        $now = now();
        $this->year = $now->year;
        $this->month = $now->month;
        $this->selectedDate = $now->toDateString();
    }

    public function selectDate(string $date): void
    {
        $this->selectedDate = $date;
    }

    public function openCreate(): void
    {
        abort_unless($this->canManage(), 403);
        $this->reset(['editingId', 'title', 'location', 'description']);
        $this->category = 'kegiatan';
        $this->start_date = $this->selectedDate ?: now()->toDateString();
        $this->end_date = $this->start_date;
        $this->is_holiday = false;
        $this->resetValidation();
        $this->showFormModal = true;
    }

    public function openEdit(int $id): void
    {
        abort_unless($this->canManage(), 403);
        $ev = AcademicEvent::query()->findOrFail($id);
        $this->editingId = $ev->id;
        $this->title = $ev->title;
        $this->category = $ev->category;
        $this->start_date = $ev->start_date->format('Y-m-d');
        $this->end_date = $ev->end_date->format('Y-m-d');
        $this->location = (string) $ev->location;
        $this->description = (string) $ev->description;
        $this->is_holiday = $ev->is_holiday;
        $this->resetValidation();
        $this->showFormModal = true;
    }

    public function save(): void
    {
        abort_unless($this->canManage(), 403);

        $validated = $this->validate([
            'title' => ['required', 'string', 'max:180'],
            'category' => ['required', Rule::in(['ujian', 'kegiatan', 'libur', 'akademik'])],
            'start_date' => ['required', 'date'],
            'end_date' => ['required', 'date', 'after_or_equal:start_date'],
            'location' => ['nullable', 'string', 'max:150'],
            'description' => ['nullable', 'string', 'max:1000'],
            'is_holiday' => ['boolean'],
        ]);

        $activeYearId = AcademicYear::query()->where('is_active', true)->value('id')
            ?? AcademicYear::query()->value('id');
        $activeSemesterId = Semester::query()->where('is_active', true)->value('id');

        $payload = array_merge($validated, [
            'academic_year_id' => $activeYearId,
            'semester_id' => $activeSemesterId,
            'location' => $validated['location'] ?: null,
            'description' => $validated['description'] ?: null,
            'is_holiday' => $validated['category'] === 'libur' ? true : $this->is_holiday,
            'is_published' => true,
        ]);

        if ($this->editingId) {
            AcademicEvent::query()->findOrFail($this->editingId)->update($payload);
            session()->flash('success', 'Agenda kalender akademik berhasil diperbarui.');
        } else {
            $payload['created_by'] = Auth::id();
            AcademicEvent::query()->create($payload);
            session()->flash('success', 'Agenda baru berhasil ditambahkan ke kalender akademik.');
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
            AcademicEvent::query()->findOrFail($this->deletingId)->delete();
            session()->flash('success', 'Agenda kalender berhasil dihapus.');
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
        $monthStart = Carbon::create($this->year, $this->month, 1)->startOfMonth();
        $monthEnd = $monthStart->copy()->endOfMonth();

        // Calendar grid from Monday of first week to Sunday of last week
        $gridStart = $monthStart->copy()->startOfWeek(Carbon::MONDAY);
        $gridEnd = $monthEnd->copy()->endOfWeek(Carbon::SUNDAY);

        $events = AcademicEvent::query()
            ->where('is_published', true)
            ->whereDate('start_date', '<=', $gridEnd)
            ->whereDate('end_date', '>=', $gridStart)
            ->when($this->categoryFilter !== '', fn ($q) => $q->where('category', $this->categoryFilter))
            ->when($this->search !== '', fn ($q) => $q->where('title', 'like', '%'.$this->search.'%'))
            ->orderBy('start_date')
            ->get();

        // Merge published exam schedules into calendar items when filter allows 'ujian'
        $examEvents = collect();
        if ($this->categoryFilter === '' || $this->categoryFilter === 'ujian') {
            $examEvents = Exam::query()
                ->with(['subject', 'classroom'])
                ->where('is_published', true)
                ->whereDate('start_at', '<=', $gridEnd)
                ->whereDate('end_at', '>=', $gridStart)
                ->when($this->search !== '', fn ($q) => $q->where('title', 'like', '%'.$this->search.'%'))
                ->get()
                ->map(fn (Exam $ex) => (object) [
                    'id' => null,
                    'title' => '[Ujian] '.$ex->title.' ('.$ex->classroom?->name.')',
                    'category' => 'ujian',
                    'start_date' => $ex->start_at->copy()->startOfDay(),
                    'end_date' => $ex->end_at->copy()->startOfDay(),
                    'location' => $ex->subject?->name,
                    'description' => 'Durasi '.$ex->duration_minutes.' menit · Jadwal: '.$ex->start_at->format('d M H:i').' – '.$ex->end_at->format('d M H:i'),
                    'is_holiday' => false,
                    'is_exam' => true,
                ]);
        }

        $allItems = $events->map(fn (AcademicEvent $e) => (object) [
            'id' => $e->id,
            'title' => $e->title,
            'category' => $e->category,
            'start_date' => $e->start_date,
            'end_date' => $e->end_date,
            'location' => $e->location,
            'description' => $e->description,
            'is_holiday' => $e->is_holiday,
            'is_exam' => false,
        ])->concat($examEvents);

        $days = [];
        $cursor = $gridStart->copy();
        while ($cursor->lte($gridEnd)) {
            $dateStr = $cursor->toDateString();
            $dayItems = $allItems->filter(fn ($item) => $cursor->between($item->start_date, $item->end_date))->values();
            $days[] = [
                'date' => $dateStr,
                'day' => $cursor->day,
                'in_month' => $cursor->month === $this->month,
                'is_today' => $dateStr === now()->toDateString(),
                'items' => $dayItems,
            ];
            $cursor->addDay();
        }

        $selectedCarbon = Carbon::parse($this->selectedDate ?: now()->toDateString());
        $selectedDayItems = $allItems->filter(fn ($item) => $selectedCarbon->between($item->start_date, $item->end_date))->values();

        return view('livewire.calendar.academic-calendar', [
            'canManage' => $this->canManage(),
            'monthLabel' => $monthStart->translatedFormat('F Y'),
            'days' => $days,
            'selectedDayItems' => $selectedDayItems,
            'allMonthItems' => $allItems->sortBy('start_date')->values(),
        ]);
    }
}
