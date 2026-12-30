<?php

namespace App\Livewire\Admin;

use App\Models\ActivityLog;
use Illuminate\View\View;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('layouts.app')]
#[Title('Log Aktivitas & Riwayat Perubahan')]
class ActivityLogsManager extends Component
{
    use WithPagination;

    public string $search = '';

    public string $moduleFilter = '';

    public string $actionFilter = '';

    public string $dateFilter = '';

    public bool $showDiffModal = false;

    public ?ActivityLog $selectedLog = null;

    public function updatedSearch(): void
    {
        $this->resetPage();
    }

    public function updatedModuleFilter(): void
    {
        $this->resetPage();
    }

    public function updatedActionFilter(): void
    {
        $this->resetPage();
    }

    public function updatedDateFilter(): void
    {
        $this->resetPage();
    }

    public function inspectLog(int $id): void
    {
        $this->selectedLog = ActivityLog::query()->with('user')->findOrFail($id);
        $this->showDiffModal = true;
    }

    public function closeModals(): void
    {
        $this->showDiffModal = false;
        $this->selectedLog = null;
    }

    public function render(): View
    {
        $logs = ActivityLog::query()
            ->with('user:id,name,email')
            ->when($this->search !== '', function ($q) {
                $term = '%'.$this->search.'%';
                $q->where('description', 'like', $term)
                    ->orWhereHas('user', fn ($uq) => $uq->where('name', 'like', $term)->orWhere('email', 'like', $term));
            })
            ->when($this->moduleFilter !== '', fn ($q) => $q->where('module', $this->moduleFilter))
            ->when($this->actionFilter !== '', fn ($q) => $q->where('action', $this->actionFilter))
            ->when($this->dateFilter !== '', fn ($q) => $q->whereDate('created_at', $this->dateFilter))
            ->latest('created_at')
            ->latest('id')
            ->paginate(15);

        $modules = ActivityLog::query()->distinct()->orderBy('module')->pluck('module');
        $actions = ActivityLog::query()->distinct()->orderBy('action')->pluck('action');

        return view('livewire.admin.activity-logs-manager', [
            'logs' => $logs,
            'modules' => $modules,
            'actions' => $actions,
        ]);
    }
}
