<?php

namespace Database\Seeders;

use App\Models\LmsAssignment;
use App\Models\LmsComment;
use App\Models\LmsCourse;
use App\Models\LmsDiscussion;
use App\Models\LmsDiscussionReply;
use App\Models\LmsMaterial;
use App\Models\LmsMaterialProgress;
use App\Models\LmsNotification;
use App\Models\Staff;
use App\Models\Student;
use App\Models\TeachingAssignment;
use App\Models\User;
use App\Services\StudentAccountService;
use Illuminate\Database\Seeder;

class LmsSeeder extends Seeder
{
    public function run(): void
    {
        // Hubungkan akun demo dosen & mahasiswa dengan data akademik Staff & Student
        $teacherUser = User::query()->where('email', 'dosen@aksentra.ac.id')->first();
        $studentUser = User::query()->where('email', 'mahasiswa@aksentra.ac.id')->first();
        $adminUser = User::query()->where('email', 'admin@aksentra.ac.id')->first();

        $hendra = Staff::query()->where('employee_number', '198405122010011001')->first();
        if ($teacherUser && $hendra && ! $hendra->user_id) {
            $hendra->update(['user_id' => $teacherUser->id]);
        }

        $nadia = Student::query()->where('nis', '20260001')->first();
        if ($studentUser && $nadia && ! $nadia->user_id) {
            $nadia->update(['user_id' => $studentUser->id]);
        }

        // Pastikan seluruh siswa lain juga memiliki akun masing-masing (NIS + password awal 123456) yang dibuat oleh Super Admin
        if ($adminUser) {
            app(StudentAccountService::class)->provisionMissingForAllStudents($adminUser, StudentAccountService::DEFAULT_PASSWORD);
        }

        $colors = ['indigo', 'sky', 'teal', 'slate'];
        $teachingAssignments = TeachingAssignment::query()
            ->with(['subject', 'classroom', 'teacher', 'academicYear', 'semester'])
            ->get();

        $courses = [];
        foreach ($teachingAssignments as $index => $ta) {
            $code = strtoupper($ta->subject->code.'-'.$ta->classroom->code);
            $courses[$ta->id] = LmsCourse::query()->updateOrCreate(
                ['teaching_assignment_id' => $ta->id],
                [
                    'classroom_id' => $ta->classroom_id,
                    'subject_id' => $ta->subject_id,
                    'staff_id' => $ta->staff_id,
                    'academic_year_id' => $ta->academic_year_id,
                    'semester_id' => $ta->semester_id,
                    'code' => $code,
                    'title' => $ta->subject->name.' — '.$ta->classroom->name,
                    'description' => 'Kelas pembelajaran daring untuk mata pelajaran '.$ta->subject->name.' kelas '.$ta->classroom->name.' ('.$ta->semester->name.').',
                    'cover_color' => $colors[$index % count($colors)],
                    'is_active' => true,
                ]
            );
        }

        $primaryCourse = collect($courses)->first();
        $authorId = $teacherUser?->id ?? $adminUser?->id;

        if (! $primaryCourse || ! $authorId) {
            return;
        }

        // Seed Materi terstruktur per Bab & Pertemuan
        $mat1 = LmsMaterial::query()->updateOrCreate(
            ['course_id' => $primaryCourse->id, 'chapter_number' => 1, 'meeting_number' => 1, 'title' => 'Konsep Eksponen dan Sifat-Sifatnya'],
            [
                'created_by' => $authorId,
                'chapter_title' => 'Eksponen dan Logaritma',
                'meeting_title' => 'Pengenalan Bilangan Berpangkat',
                'content_type' => 'pdf',
                'description' => 'Pelajari definisi bilangan berpangkat bulat positif, negatif, dan nol beserta contoh soal dasar.',
                'is_published' => true,
                'published_at' => now()->subDays(5),
            ]
        );

        $mat2 = LmsMaterial::query()->updateOrCreate(
            ['course_id' => $primaryCourse->id, 'chapter_number' => 1, 'meeting_number' => 2, 'title' => 'Video Pembahasan Persamaan Eksponen'],
            [
                'created_by' => $authorId,
                'chapter_title' => 'Eksponen dan Logaritma',
                'meeting_title' => 'Latihan Persamaan Eksponen',
                'content_type' => 'video',
                'description' => 'Simak video pembahasan langkah demi langkah penyelesaian persamaan eksponen sederhana.',
                'video_url' => 'https://www.youtube.com/watch?v=dQw4w9WgXcQ',
                'is_published' => true,
                'published_at' => now()->subDays(3),
            ]
        );

        LmsMaterial::query()->updateOrCreate(
            ['course_id' => $primaryCourse->id, 'chapter_number' => 2, 'meeting_number' => 3, 'title' => 'Slide Pengantar Logaritma'],
            [
                'created_by' => $authorId,
                'chapter_title' => 'Eksponen dan Logaritma',
                'meeting_title' => 'Hubungan Eksponen & Logaritma',
                'content_type' => 'powerpoint',
                'description' => 'Materi presentasi mengenai sifat-sifat dasar logaritma dan penerapannya.',
                'is_published' => true,
                'published_at' => now()->subDay(),
            ]
        );

        // Tandai 1 materi sudah dipelajari untuk Nadia agar progres terlihat nyata
        if ($nadia) {
            LmsMaterialProgress::query()->updateOrCreate(
                ['material_id' => $mat1->id, 'student_id' => $nadia->id],
                ['is_completed' => true, 'completed_at' => now()->subDays(2)]
            );
        }

        // Seed Tugas
        $assignment = LmsAssignment::query()->updateOrCreate(
            ['course_id' => $primaryCourse->id, 'title' => 'Tugas 1: Latihan Soal Eksponen'],
            [
                'created_by' => $authorId,
                'description' => 'Kerjakan 5 soal latihan penyederhanaan bentuk pangkat dan unggah jawaban dalam format PDF atau Word.',
                'due_at' => now()->addDays(5)->setTime(23, 59),
                'max_score' => 100,
                'allow_late_submission' => true,
                'is_published' => true,
            ]
        );

        // Seed Komentar pada Materi & Tugas
        if ($studentUser) {
            LmsComment::query()->firstOrCreate([
                'commentable_type' => LmsMaterial::class,
                'commentable_id' => $mat1->id,
                'user_id' => $studentUser->id,
                'body' => 'Terima kasih Pak, contoh soal nomor 3 sangat membantu memahami sifat pangkat negatif.',
            ]);

            LmsComment::query()->firstOrCreate([
                'commentable_type' => LmsAssignment::class,
                'commentable_id' => $assignment->id,
                'user_id' => $studentUser->id,
                'body' => 'Pak, apakah jawaban boleh ditulis tangan lalu dipindai menjadi PDF?',
            ]);
        }

        // Seed Forum Diskusi
        $discussion = LmsDiscussion::query()->firstOrCreate(
            ['course_id' => $primaryCourse->id, 'title' => 'Tanya Jawab Bab 1: Eksponen dan Logaritma'],
            [
                'user_id' => $authorId,
                'body' => 'Silakan ajukan pertanyaan terkait materi Bab 1 di utas diskusi ini agar dapat dibahas bersama.',
                'is_pinned' => true,
            ]
        );

        if ($studentUser) {
            LmsDiscussionReply::query()->firstOrCreate([
                'discussion_id' => $discussion->id,
                'user_id' => $studentUser->id,
                'body' => 'Selamat pagi Pak, untuk soal latihan pertemuan 2 apakah akan dibahas di kelas minggu depan?',
            ]);
        }

        // Seed Notifikasi untuk Siswa
        if ($studentUser) {
            LmsNotification::query()->firstOrCreate([
                'user_id' => $studentUser->id,
                'course_id' => $primaryCourse->id,
                'type' => 'material_published',
                'title' => 'Materi Baru: '.$mat2->title,
                'message' => 'Guru telah menambahkan materi baru pada kelas '.$primaryCourse->title.'.',
                'action_url' => '/lms/courses/'.$primaryCourse->id,
            ]);

            LmsNotification::query()->firstOrCreate([
                'user_id' => $studentUser->id,
                'course_id' => $primaryCourse->id,
                'type' => 'assignment_created',
                'title' => 'Tugas Baru: '.$assignment->title,
                'message' => 'Batas waktu pengumpulan: '.$assignment->due_at->format('d M Y H:i').'.',
                'action_url' => '/lms/courses/'.$primaryCourse->id.'?tab=assignments',
            ]);
        }
    }
}
