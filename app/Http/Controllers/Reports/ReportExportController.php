<?php

namespace App\Http\Controllers\Reports;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Services\AnalyticsReportService;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ReportExportController extends Controller
{
    public function exportPdf(Request $request, string $type, AnalyticsReportService $service): Response
    {
        $report = $service->buildReport($type, $request->only(['academic_year_id', 'semester_id', 'classroom_id', 'start_date', 'end_date']));

        ActivityLog::record(
            action: 'export_pdf',
            module: 'Reports',
            description: 'Mengekspor PDF: '.$report['title'],
        );

        $filename = 'AKSENTRA-Laporan-'.$type.'-'.now()->format('Ymd-His').'.pdf';

        return Pdf::loadView('reports.export-pdf', [
            'report' => $report,
            'generatedAt' => now()->format('d M Y H:i'),
            'generatedBy' => $request->user()?->name ?? 'Sistem',
        ])->setPaper('a4', 'landscape')->download($filename);
    }

    public function exportExcel(Request $request, string $type, AnalyticsReportService $service): StreamedResponse
    {
        $report = $service->buildReport($type, $request->only(['academic_year_id', 'semester_id', 'classroom_id', 'start_date', 'end_date']));

        ActivityLog::record(
            action: 'export_excel',
            module: 'Reports',
            description: 'Mengekspor Excel: '.$report['title'],
        );

        $filename = 'AKSENTRA-Laporan-'.$type.'-'.now()->format('Ymd-His').'.xls';

        return response()->streamDownload(function () use ($report): void {
            echo "\xEF\xBB\xBF";
            echo '<html><head><meta charset="utf-8"><style>table{border-collapse:collapse;font-family:Arial,sans-serif;font-size:12px;}th,td{border:1px solid #cbd5e1;padding:6px 10px;}th{background:#0f172a;color:#ffffff;font-weight:bold;}</style></head><body>';
            echo '<h3>'.e($report['title']).'</h3>';
            echo '<p>'.e($report['subtitle']).' — Dicetak: '.now()->format('d M Y H:i').'</p>';
            echo '<table><thead><tr>';
            foreach ($report['columns'] as $col) {
                echo '<th>'.e($col).'</th>';
            }
            echo '</tr></thead><tbody>';
            foreach ($report['rows'] as $row) {
                echo '<tr>';
                foreach ($row as $cell) {
                    echo '<td>'.e((string) $cell).'</td>';
                }
                echo '</tr>';
            }
            echo '</tbody></table></body></html>';
        }, $filename, [
            'Content-Type' => 'application/vnd.ms-excel; charset=UTF-8',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }
}
