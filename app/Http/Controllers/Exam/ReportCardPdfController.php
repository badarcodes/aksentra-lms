<?php

namespace App\Http\Controllers\Exam;

use App\Http\Controllers\Controller;
use App\Models\FinalGrade;
use App\Models\HomeroomAssignment;
use App\Models\ReportCard;
use App\Models\Role;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

class ReportCardPdfController extends Controller
{
    public function preview(Request $request, ReportCard $reportCard): Response
    {
        $this->authorizeAccess($request, $reportCard);

        return $this->buildPdf($reportCard)->stream($this->filename($reportCard));
    }

    public function download(Request $request, ReportCard $reportCard): Response
    {
        $this->authorizeAccess($request, $reportCard);

        return $this->buildPdf($reportCard)->download($this->filename($reportCard));
    }

    private function authorizeAccess(Request $request, ReportCard $reportCard): void
    {
        $user = $request->user();
        abort_unless($user, 403);

        $isManager = $user->isSuperAdmin()
            || $user->hasRole(Role::ACADEMIC_ADMIN)
            || $user->hasRole(Role::PRINCIPAL)
            || $user->hasPermission('assignments.grade');

        if ($isManager) {
            return;
        }

        // Parent linked to this student can download published report card
        if ($user->hasRole(Role::PARENT)) {
            $isLinkedChild = $user->children()->where('students.id', $reportCard->student_id)->exists();
            abort_unless($isLinkedChild && $reportCard->is_published, 403, 'Anda hanya dapat mengakses rapor anak yang terhubung dengan akun Anda.');

            return;
        }

        $studentId = $user->studentProfile?->id;
        abort_unless(
            $studentId && $reportCard->student_id === $studentId && $reportCard->is_published,
            403,
            'Anda tidak memiliki akses untuk mengunduh rapor ini.'
        );
    }

    private function buildPdf(ReportCard $reportCard)
    {
        $reportCard->load(['student', 'classroom', 'academicYear', 'semester']);

        $grades = FinalGrade::query()
            ->with('subject')
            ->where('student_id', $reportCard->student_id)
            ->where('academic_year_id', $reportCard->academic_year_id)
            ->where('semester_id', $reportCard->semester_id)
            ->orderBy('subject_id')
            ->get();

        $homeroom = HomeroomAssignment::query()
            ->with('teacher')
            ->where('classroom_id', $reportCard->classroom_id)
            ->where('academic_year_id', $reportCard->academic_year_id)
            ->where('semester_id', $reportCard->semester_id)
            ->first();

        return Pdf::loadView('reports.report-card-pdf', [
            'reportCard' => $reportCard,
            'grades' => $grades,
            'homeroom' => $homeroom,
        ])->setPaper('a4', 'portrait');
    }

    private function filename(ReportCard $reportCard): string
    {
        return 'Rapor-AKSENTRA-'.($reportCard->student?->nis ?? $reportCard->id).'-'.$reportCard->report_number.'.pdf';
    }
}
