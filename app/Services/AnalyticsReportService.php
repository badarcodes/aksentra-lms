<?php

namespace App\Services;

use App\Models\Classroom;
use App\Models\ExamAttempt;
use App\Models\FinalGrade;
use App\Models\LmsCourse;
use App\Models\LmsSubmission;
use App\Models\StudentAttendance;

class AnalyticsReportService
{
    /**
     * Build structured report data (title, columns, rows) for UI and PDF/Excel export.
     *
     * @param  array<string, mixed>  $filters
     * @return array{title: string, subtitle: string, columns: array<int, string>, rows: array<int, array<int, string|int|float>>}
     */
    public function buildReport(string $type, array $filters = []): array
    {
        return match ($type) {
            'attendance' => $this->attendanceReport($filters),
            'grading' => $this->gradingReport($filters),
            'learning' => $this->learningActivityReport($filters),
            default => $this->academicReport($filters),
        };
    }

    /**
     * @param  array<string, mixed>  $filters
     * @return array{title: string, subtitle: string, columns: array<int, string>, rows: array<int, array<int, string|int|float>>}
     */
    private function academicReport(array $filters): array
    {
        $classrooms = Classroom::query()
            ->with(['academicYear', 'curriculum', 'homeroomAssignments.teacher'])
            ->withCount([
                'enrollments as active_students_count' => fn ($q) => $q->where('status', 'aktif'),
                'teachingAssignments as subjects_count',
            ])
            ->when(! empty($filters['academic_year_id']), fn ($q) => $q->where('academic_year_id', $filters['academic_year_id']))
            ->when(! empty($filters['classroom_id']), fn ($q) => $q->where('id', $filters['classroom_id']))
            ->orderBy('grade_level')
            ->orderBy('name')
            ->get();

        $rows = $classrooms->map(function (Classroom $c): array {
            $occupancy = $c->capacity > 0 ? round(($c->active_students_count / $c->capacity) * 100, 1).'%' : '0%';
            $homeroom = $c->homeroomAssignments->first()?->teacher?->full_name ?? 'Belum ditetapkan';

            return [
                $c->code,
                $c->name,
                $c->grade_level,
                $c->academicYear?->name ?? '—',
                $c->curriculum?->name ?? '—',
                $homeroom,
                $c->active_students_count.' / '.$c->capacity.' ('.$occupancy.')',
                $c->subjects_count.' mapel',
            ];
        })->all();

        return [
            'title' => 'Laporan Data Akademik & Rombongan Belajar',
            'subtitle' => 'Ringkasan kelas, kurikulum, wali kelas, dan distribusi siswa aktif AKSENTRA.',
            'columns' => ['Kode', 'Kelas', 'Tingkat', 'Tahun Ajaran', 'Kurikulum', 'Wali Kelas', 'Siswa / Kapasitas', 'Mapel'],
            'rows' => $rows,
        ];
    }

    /**
     * @param  array<string, mixed>  $filters
     * @return array{title: string, subtitle: string, columns: array<int, string>, rows: array<int, array<int, string|int|float>>}
     */
    private function attendanceReport(array $filters): array
    {
        $records = StudentAttendance::query()
            ->with(['student', 'classroom'])
            ->when(! empty($filters['classroom_id']), fn ($q) => $q->where('classroom_id', $filters['classroom_id']))
            ->when(! empty($filters['academic_year_id']), fn ($q) => $q->where('academic_year_id', $filters['academic_year_id']))
            ->when(! empty($filters['semester_id']), fn ($q) => $q->where('semester_id', $filters['semester_id']))
            ->when(! empty($filters['start_date']), fn ($q) => $q->whereDate('attendance_date', '>=', $filters['start_date']))
            ->when(! empty($filters['end_date']), fn ($q) => $q->whereDate('attendance_date', '<=', $filters['end_date']))
            ->get()
            ->groupBy('student_id');

        $rows = $records->map(function ($items): array {
            $first = $items->first();
            $total = $items->count();
            $hadir = $items->where('status', 'hadir')->count();
            $rate = $total > 0 ? round(($hadir / $total) * 100, 1).'%' : '0%';

            return [
                $first->student?->nis ?? '—',
                $first->student?->full_name ?? '—',
                $first->classroom?->name ?? '—',
                $hadir,
                $items->where('status', 'sakit')->count(),
                $items->where('status', 'izin')->count(),
                $items->where('status', 'alfa')->count(),
                $rate,
            ];
        })->values()->all();

        return [
            'title' => 'Laporan Rekapitulasi Absensi Siswa',
            'subtitle' => 'Rekap kehadiran (Hadir, Sakit, Izin, Alfa) beserta persentase kehadiran.',
            'columns' => ['NIS', 'Nama Siswa', 'Kelas', 'Hadir', 'Sakit', 'Izin', 'Alfa', 'Kehadiran'],
            'rows' => $rows,
        ];
    }

    /**
     * @param  array<string, mixed>  $filters
     * @return array{title: string, subtitle: string, columns: array<int, string>, rows: array<int, array<int, string|int|float>>}
     */
    private function gradingReport(array $filters): array
    {
        $grades = FinalGrade::query()
            ->with(['student', 'classroom', 'subject'])
            ->when(! empty($filters['academic_year_id']), fn ($q) => $q->where('academic_year_id', $filters['academic_year_id']))
            ->when(! empty($filters['semester_id']), fn ($q) => $q->where('semester_id', $filters['semester_id']))
            ->when(! empty($filters['classroom_id']), fn ($q) => $q->where('classroom_id', $filters['classroom_id']))
            ->orderByDesc('final_score')
            ->get();

        $rows = $grades->map(fn (FinalGrade $g): array => [
            $g->student?->nis ?? '—',
            $g->student?->full_name ?? '—',
            $g->classroom?->name ?? '—',
            $g->subject?->name ?? '—',
            number_format((float) $g->assignment_score, 1),
            number_format((float) $g->quiz_score, 1),
            number_format((float) $g->midterm_score, 1),
            number_format((float) $g->final_exam_score, 1),
            number_format((float) $g->final_score, 2),
            $g->predicate.' ('.($g->is_passed ? 'Tuntas' : 'Belum Tuntas').')',
        ])->all();

        return [
            'title' => 'Laporan Penilaian & Ketuntasan Nilai Akhir',
            'subtitle' => 'Rekap komponen nilai Tugas, Kuis, UTS, UAS, nilai akhir, dan predikat KKM.',
            'columns' => ['NIS', 'Nama Siswa', 'Kelas', 'Mata Pelajaran', 'Tugas', 'Kuis', 'UTS', 'UAS', 'Akhir', 'Status'],
            'rows' => $rows,
        ];
    }

    /**
     * @param  array<string, mixed>  $filters
     * @return array{title: string, subtitle: string, columns: array<int, string>, rows: array<int, array<int, string|int|float>>}
     */
    private function learningActivityReport(array $filters): array
    {
        $courses = LmsCourse::query()
            ->with(['classroom', 'subject', 'teacher'])
            ->withCount(['materials', 'assignments', 'discussions'])
            ->when(! empty($filters['academic_year_id']), fn ($q) => $q->where('academic_year_id', $filters['academic_year_id']))
            ->when(! empty($filters['semester_id']), fn ($q) => $q->where('semester_id', $filters['semester_id']))
            ->when(! empty($filters['classroom_id']), fn ($q) => $q->where('classroom_id', $filters['classroom_id']))
            ->orderBy('title')
            ->get();

        $rows = $courses->map(function (LmsCourse $course): array {
            $submissionCount = LmsSubmission::query()
                ->whereHas('assignment', fn ($q) => $q->where('course_id', $course->id))
                ->count();

            $examAttemptCount = ExamAttempt::query()
                ->whereHas('exam', fn ($q) => $q->where('classroom_id', $course->classroom_id)->where('subject_id', $course->subject_id))
                ->count();

            return [
                $course->code,
                $course->title,
                $course->teacher?->full_name ?? '—',
                $course->materials_count,
                $course->assignments_count,
                $submissionCount,
                $course->discussions_count,
                $examAttemptCount,
            ];
        })->all();

        return [
            'title' => 'Laporan Aktivitas Pembelajaran (LMS & Ujian)',
            'subtitle' => 'Ringkasan publikasi materi, tugas, pengumpulan siswa, diskusi, dan pengerjaan ujian per kelas online.',
            'columns' => ['Kode', 'Kelas Online', 'Pengajar', 'Materi', 'Tugas', 'Pengumpulan', 'Diskusi', 'Ujian'],
            'rows' => $rows,
        ];
    }
}
