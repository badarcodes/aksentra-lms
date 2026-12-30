<?php

namespace App\Services;

use App\Models\Announcement;
use App\Models\Exam;
use App\Models\LmsAssignment;
use App\Models\LmsCourse;
use App\Models\LmsMaterial;
use App\Models\LmsNotification;
use App\Models\LmsSubmission;
use App\Models\Role;
use App\Models\Student;
use App\Models\User;

class LmsNotificationService
{
    public function notifyMaterialPublished(LmsMaterial $material): void
    {
        if (! $material->is_published) {
            return;
        }

        $course = $material->course;
        $this->notifyEnrolledStudents(
            course: $course,
            type: 'material_published',
            title: 'Materi Baru: '.$material->title,
            message: "Bab {$material->chapter_number} Pertemuan {$material->meeting_number} telah tersedia di {$course->title}.",
            actionUrl: route('lms.courses.show', $course),
        );
    }

    public function notifyAssignmentCreated(LmsAssignment $assignment): void
    {
        if (! $assignment->is_published) {
            return;
        }

        $course = $assignment->course;
        $this->notifyEnrolledStudents(
            course: $course,
            type: 'assignment_created',
            title: 'Tugas Baru: '.$assignment->title,
            message: 'Batas waktu: '.$assignment->due_at->format('d M Y H:i').' pada kelas '.$course->title.'.',
            actionUrl: route('lms.courses.show', ['course' => $course, 'tab' => 'assignments']),
        );
    }

    public function notifySubmissionGraded(LmsSubmission $submission): void
    {
        $studentUser = $submission->student?->user;
        if (! $studentUser) {
            return;
        }

        $assignment = $submission->assignment;
        $course = $assignment->course;

        LmsNotification::query()->create([
            'user_id' => $studentUser->id,
            'course_id' => $course->id,
            'type' => 'submission_graded',
            'title' => 'Nilai Tugas: '.$assignment->title,
            'message' => "Tugas Anda telah dinilai ({$submission->score} / {$assignment->max_score}).",
            'action_url' => route('lms.courses.show', ['course' => $course, 'tab' => 'assignments']),
        ]);
    }

    public function notifyExamScheduled(Exam $exam): void
    {
        if (! $exam->is_published) {
            return;
        }

        $students = Student::query()
            ->whereHas('enrollments', function ($q) use ($exam) {
                $q->where('classroom_id', $exam->classroom_id)
                    ->where('academic_year_id', $exam->academic_year_id)
                    ->where('semester_id', $exam->semester_id)
                    ->where('status', 'aktif');
            })
            ->with(['user', 'parents'])
            ->get();

        foreach ($students as $student) {
            if ($student->user_id) {
                LmsNotification::query()->create([
                    'user_id' => $student->user_id,
                    'course_id' => $exam->course_id,
                    'type' => 'exam_scheduled',
                    'title' => 'Jadwal Ujian: '.$exam->title,
                    'message' => 'Mulai '.$exam->start_at->format('d M Y H:i').' (Durasi '.$exam->duration_minutes.' menit).',
                    'action_url' => route('exams.index'),
                ]);
            }

            foreach ($student->parents as $parent) {
                LmsNotification::query()->create([
                    'user_id' => $parent->id,
                    'course_id' => $exam->course_id,
                    'type' => 'exam_scheduled',
                    'title' => 'Info Ujian Anak: '.$exam->title,
                    'message' => $student->full_name.' memiliki jadwal ujian mulai '.$exam->start_at->format('d M Y H:i').'.',
                    'action_url' => route('parent.portal'),
                ]);
            }
        }
    }

    public function notifyAnnouncementPublished(Announcement $announcement): void
    {
        $roleSlugs = match ($announcement->target_audience) {
            'guru' => [Role::INSTRUCTOR],
            'siswa' => [Role::STUDENT],
            'orang_tua' => [Role::PARENT],
            default => [Role::SUPER_ADMIN, Role::ACADEMIC_ADMIN, Role::PRINCIPAL, Role::INSTRUCTOR, Role::STUDENT, Role::PARENT],
        };

        $recipients = User::query()
            ->where('is_active', true)
            ->whereHas('roles', fn ($q) => $q->whereIn('slug', $roleSlugs))
            ->get(['id']);

        foreach ($recipients as $recipient) {
            LmsNotification::query()->create([
                'user_id' => $recipient->id,
                'type' => 'announcement',
                'title' => 'Pengumuman: '.$announcement->title,
                'message' => str($announcement->content)->limit(140)->toString(),
                'action_url' => route('announcements.index'),
            ]);
        }
    }

    private function notifyEnrolledStudents(
        LmsCourse $course,
        string $type,
        string $title,
        string $message,
        string $actionUrl,
    ): void {
        $students = $course->enrolledStudents();

        foreach ($students as $student) {
            if (! $student->user_id) {
                continue;
            }

            LmsNotification::query()->create([
                'user_id' => $student->user_id,
                'course_id' => $course->id,
                'type' => $type,
                'title' => $title,
                'message' => $message,
                'action_url' => $actionUrl,
            ]);
        }
    }
}
