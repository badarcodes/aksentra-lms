<?php

namespace App\Livewire\Reports;

use App\Models\AcademicYear;
use App\Models\Classroom;
use App\Models\Semester;
use App\Services\AnalyticsReportService;
use Illuminate\View\View;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('layouts.app')]
#[Title('Pusat Laporan & Ekspor')]
class AnalyticsReportsCenter extends Component
{
    public string $activeReport = 'academic'; // academic | attendance | grading | learning

    public string $academic_year_id = '';

    public string $semester_id = '';

    public string $classroom_id = '';

    public string $start_date = '';

    public string $end_date = '';

    public function mount(): void
    {
        $this->academic_year_id = (string) (AcademicYear::query()->where('is_active', true)->value('id') ?? '');
        $this->semester_id = (string) (Semester::query()->where('is_active', true)->value('id') ?? '');
        $this->start_date = now()->startOfMonth()->toDateString();
        $this->end_date = now()->endOfMonth()->toDateString();
    }

    public function render(AnalyticsReportService $service): View
    {
        $filters = [
            'academic_year_id' => $this->academic_year_id,
            'semester_id' => $this->semester_id,
            'classroom_id' => $this->classroom_id,
            'start_date' => $this->start_date,
            'end_date' => $this->end_date,
        ];

        $report = $service->buildReport($this->activeReport, $filters);
        $queryParams = array_filter($filters, fn ($v) => $v !== '');

        return view('livewire.reports.analytics-reports-center', [
            'report' => $report,
            'pdfUrl' => route('reports.export.pdf', array_merge(['type' => $this->activeReport], $queryParams)),
            'excelUrl' => route('reports.export.excel', array_merge(['type' => $this->activeReport], $queryParams)),
            'academicYears' => AcademicYear::query()->orderByDesc('start_date')->get(),
            'semesters' => Semester::query()->orderByDesc('start_date')->get(),
            'classrooms' => Classroom::query()->orderBy('grade_level')->orderBy('name')->get(),
        ]);
    }
}
