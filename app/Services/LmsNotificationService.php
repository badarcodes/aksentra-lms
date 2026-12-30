<?php

namespace App\Services;

use App\Models\LmsAssignment;
use App\Models\LmsCourse;
use App\Models\LmsMaterial;
use App\Models\LmsNotification;
use App\Models\LmsSubmission;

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
