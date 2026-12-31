<?php

namespace Database\Seeders;

use App\Models\AcademicYear;
use App\Models\Classroom;
use App\Models\Exam;
use App\Models\FinalGrade;
use App\Models\GradeWeight;
use App\Models\LmsCourse;
use App\Models\Question;
use App\Models\QuestionBank;
use App\Models\ReportCard;
use App\Models\Semester;
use App\Models\Student;
use App\Models\Subject;
use App\Models\User;
use Illuminate\Database\Seeder;

class ExamAndGradingSeeder extends Seeder
{
    public function run(): void
    {
        $teacher = User::query()->where('email', 'guru@aksentra.sch.id')->first()
            ?? User::query()->first();
        $activeYear = AcademicYear::query()->where('is_active', true)->first();
        $activeSemester = Semester::query()->where('is_active', true)->first();
        $math = Subject::query()->where('code', 'MTK-10')->first();
        $classX1 = Classroom::query()->where('code', 'X-A-26')->first();
        $course = LmsCourse::query()->where('classroom_id', $classX1?->id)->where('subject_id', $math?->id)->first();

        if (! $teacher || ! $activeYear || ! $activeSemester || ! $math || ! $classX1) {
            return;
        }

        // 1. Default Grade Weight (30% Tugas, 20% Kuis, 25% UTS, 25% UAS)
        GradeWeight::query()->updateOrCreate(
            [
                'academic_year_id' => $activeYear->id,
                'semester_id' => $activeSemester->id,
                'subject_id' => null,
            ],
            [
                'assignment_weight' => 30,
                'quiz_weight' => 20,
                'midterm_weight' => 25,
                'final_exam_weight' => 25,
            ]
        );

        // 2. Bank Soal Matematika
        $bank = QuestionBank::query()->updateOrCreate(
            ['subject_id' => $math->id, 'title' => 'Bank Soal Eksponen & Logaritma'],
            [
                'created_by' => $teacher->id,
                'category' => 'Kuis',
                'grade_level' => 'X',
                'description' => 'Kumpulan soal pilihan ganda dan esai untuk evaluasi Bab 1 Matematika Kelas X.',
                'is_active' => true,
            ]
        );

        $questionsData = [
            [
                'type' => 'multiple_choice',
                'question_text' => 'Hasil dari 2^3 × 2^4 adalah ...',
                'options' => [
                    ['key' => 'A', 'text' => '64'],
                    ['key' => 'B', 'text' => '128'],
                    ['key' => 'C', 'text' => '256'],
                    ['key' => 'D', 'text' => '32'],
                ],
                'correct_option' => 'B',
                'points' => 25,
                'difficulty' => 'easy',
                'explanation' => '2^3 × 2^4 = 2^(3+4) = 2^7 = 128.',
            ],
            [
                'type' => 'multiple_choice',
                'question_text' => 'Nilai dari 5^0 + 3^2 adalah ...',
                'options' => [
                    ['key' => 'A', 'text' => '9'],
                    ['key' => 'B', 'text' => '10'],
                    ['key' => 'C', 'text' => '14'],
                    ['key' => 'D', 'text' => '15'],
                ],
                'correct_option' => 'B',
                'points' => 25,
                'difficulty' => 'easy',
                'explanation' => '5^0 = 1 dan 3^2 = 9, sehingga 1 + 9 = 10.',
            ],
            [
                'type' => 'multiple_choice',
                'question_text' => 'Nilai dari ^2log(16) adalah ...',
                'options' => [
                    ['key' => 'A', 'text' => '2'],
                    ['key' => 'B', 'text' => '3'],
                    ['key' => 'C', 'text' => '4'],
                    ['key' => 'D', 'text' => '8'],
                ],
                'correct_option' => 'C',
                'points' => 25,
                'difficulty' => 'medium',
                'explanation' => 'Karena 2^4 = 16, maka ^2log(16) = 4.',
            ],
            [
                'type' => 'essay',
                'question_text' => 'Jelaskan hubungan antara bentuk eksponen a^b = c dengan bentuk logaritma, lalu berikan satu contoh penerapannya.',
                'options' => null,
                'correct_option' => null,
                'points' => 25,
                'difficulty' => 'medium',
                'explanation' => 'a^b = c ekuivalen dengan ^alog(c) = b untuk a > 0, a != 1, c > 0.',
            ],
        ];

        foreach ($questionsData as $q) {
            Question::query()->firstOrCreate(
                ['question_bank_id' => $bank->id, 'question_text' => $q['question_text']],
                $q
            );
        }

        // 3. Jadwal Kuis Aktif (dapat langsung dikerjakan oleh siswa X IPA 1)
        Exam::query()->updateOrCreate(
            ['title' => 'Kuis 1: Eksponen & Logaritma', 'classroom_id' => $classX1->id],
            [
                'course_id' => $course?->id,
                'question_bank_id' => $bank->id,
                'subject_id' => $math->id,
                'academic_year_id' => $activeYear->id,
                'semester_id' => $activeSemester->id,
                'created_by' => $teacher->id,
                'type' => 'kuis',
                'description' => 'Kuis evaluasi pemahaman Bab 1. Terdiri dari 3 soal pilihan ganda dan 1 soal esai.',
                'start_at' => now()->subHours(2),
                'end_at' => now()->addDays(7),
                'duration_minutes' => 45,
                'shuffle_questions' => true,
                'shuffle_options' => true,
                'show_result_immediately' => true,
                'passing_score' => 75,
                'is_published' => true,
            ]
        );

        // 4. Contoh Nilai Akhir & Rapor untuk Nadia Pratama Putri
        $nadia = Student::query()->where('nis', '20260001')->first();
        if ($nadia) {
            FinalGrade::query()->updateOrCreate(
                [
                    'student_id' => $nadia->id,
                    'subject_id' => $math->id,
                    'academic_year_id' => $activeYear->id,
                    'semester_id' => $activeSemester->id,
                ],
                [
                    'classroom_id' => $classX1->id,
                    'assignment_score' => 90,
                    'quiz_score' => 88,
                    'midterm_score' => 85,
                    'final_exam_score' => 92,
                    'final_score' => 88.85,
                    'predicate' => 'B',
                    'is_passed' => true,
                    'teacher_notes' => 'Menunjukkan pemahaman konsep eksponen dan logaritma dengan sangat baik.',
                ]
            );

            ReportCard::query()->updateOrCreate(
                [
                    'student_id' => $nadia->id,
                    'academic_year_id' => $activeYear->id,
                    'semester_id' => $activeSemester->id,
                ],
                [
                    'classroom_id' => $classX1->id,
                    'report_number' => sprintf('RPT-%d-%d-%04d', $activeYear->id, $activeSemester->id, $nadia->id),
                    'average_score' => 88.85,
                    'rank_in_class' => 1,
                    'sick_days' => 1,
                    'permission_days' => 0,
                    'absent_days' => 0,
                    'conduct_grade' => 'Sangat Baik',
                    'promotion_status' => 'proses',
                    'homeroom_notes' => 'Pertahankan kedisiplinan dan keaktifan dalam diskusi kelas.',
                    'issued_at' => now()->toDateString(),
                    'is_published' => true,
                ]
            );
        }
    }
}
