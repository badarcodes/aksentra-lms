<?php

namespace Tests\Feature;

use App\Livewire\Exam\ExamsManager;
use App\Livewire\Exam\ExamTaker;
use App\Livewire\Exam\GradingManager;
use App\Livewire\Exam\QuestionBankManager;
use App\Livewire\Exam\ReportCardsManager;
use App\Models\AcademicYear;
use App\Models\Classroom;
use App\Models\Exam;
use App\Models\ExamAnswer;
use App\Models\ExamAttempt;
use App\Models\Question;
use App\Models\QuestionBank;
use App\Models\ReportCard;
use App\Models\Role;
use App\Models\Semester;
use App\Models\Student;
use App\Models\Subject;
use App\Models\User;
use Database\Seeders\AcademicMasterSeeder;
use Database\Seeders\ExamAndGradingSeeder;
use Database\Seeders\LmsSeeder;
use Database\Seeders\RolePermissionSeeder;
use Database\Seeders\UserSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class ExamGradingReportTest extends TestCase
{
    use RefreshDatabase;

    private User $teacher;

    private User $student;

    private Exam $exam;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed([
            RolePermissionSeeder::class,
            UserSeeder::class,
            AcademicMasterSeeder::class,
            LmsSeeder::class,
            ExamAndGradingSeeder::class,
        ]);

        $this->teacher = User::query()->where('email', 'dosen@aksentra.ac.id')->firstOrFail();
        $this->student = User::query()->where('email', 'mahasiswa@aksentra.ac.id')->firstOrFail();
        $this->exam = Exam::query()->firstOrFail();
    }

    public function test_question_bank_and_mc_essay_question_creation(): void
    {
        $this->actingAs($this->teacher);
        $subject = Subject::query()->firstOrFail();

        Livewire::test(QuestionBankManager::class)
            ->call('openCreateBank')
            ->set('subject_id', (string) $subject->id)
            ->set('title', 'Bank Soal Uji Coba')
            ->set('category', 'UTS')
            ->call('saveBank')
            ->assertHasNoErrors();

        $bank = QuestionBank::query()->where('title', 'Bank Soal Uji Coba')->firstOrFail();

        Livewire::test(QuestionBankManager::class)
            ->call('openQuestions', $bank->id)
            ->set('q_type', 'multiple_choice')
            ->set('q_text', 'Berapa 2 + 2?')
            ->set('option_a', '3')
            ->set('option_b', '4')
            ->set('option_c', '5')
            ->set('option_d', '6')
            ->set('q_correct_option', 'B')
            ->set('q_points', 20)
            ->call('saveQuestion')
            ->assertHasNoErrors();

        $this->assertDatabaseHas('questions', [
            'question_bank_id' => $bank->id,
            'type' => 'multiple_choice',
            'correct_option' => 'B',
        ]);
    }

    public function test_exam_security_blocks_unenrolled_student_and_outside_schedule(): void
    {
        // Unenrolled student (enrolled in XI IPA 1, not X IPA 1)
        $otherStudent = Student::query()->where('nis', '20250011')->firstOrFail();
        $otherUser = User::factory()->create(['is_active' => true]);
        $otherUser->assignRole(Role::STUDENT);
        $otherStudent->update(['user_id' => $otherUser->id]);

        $this->actingAs($otherUser)
            ->get(route('exams.take', $this->exam))
            ->assertForbidden();

        // Exam outside schedule window blocked
        $this->exam->update([
            'start_at' => now()->addDays(2),
            'end_at' => now()->addDays(3),
        ]);

        $this->actingAs($this->student)
            ->get(route('exams.take', $this->exam))
            ->assertForbidden();
    }

    public function test_student_takes_exam_autosaves_autogrades_mc_and_teacher_grades_essay(): void
    {
        $this->actingAs($this->student);

        $component = Livewire::test(ExamTaker::class, ['exam' => $this->exam]);

        $attempt = ExamAttempt::query()
            ->where('exam_id', $this->exam->id)
            ->where('student_id', $this->student->studentProfile->id)
            ->firstOrFail();

        $this->assertSame('in_progress', $attempt->status);
        $this->assertNotEmpty($attempt->question_order);

        // Answer all questions (correct MC + essay text)
        $questions = Question::query()->whereIn('id', $attempt->question_order)->get();
        foreach ($questions as $q) {
            if ($q->type === 'multiple_choice') {
                $component->call('selectOption', $q->id, $q->correct_option);
            } else {
                $component->set('essayAnswers.'.$q->id, 'Eksponen dan logaritma saling invers.');
            }
        }

        $component->call('autoSave');
        $component->call('submitExam')->assertRedirect(route('exams.results'));

        $attempt->refresh();
        // 3 MC questions * 25 pts = 75 pts automatically graded; status is 'submitted' awaiting essay grading
        $this->assertSame('submitted', $attempt->status);
        $this->assertEquals(75.0, (float) $attempt->auto_score);

        // Teacher grades essay manually
        $essayAnswer = ExamAnswer::query()
            ->where('exam_attempt_id', $attempt->id)
            ->whereHas('question', fn ($q) => $q->where('type', 'essay'))
            ->firstOrFail();

        $this->actingAs($this->teacher);
        Livewire::test(ExamsManager::class)
            ->call('openGradingModal', $this->exam->id)
            ->set('essayScores.'.$essayAnswer->id, '20')
            ->set('essayFeedbacks.'.$essayAnswer->id, 'Penjelasan tepat.')
            ->call('saveEssayGrade', $essayAnswer->id)
            ->assertHasNoErrors();

        $attempt->refresh();
        $this->assertSame('graded', $attempt->status);
        $this->assertEquals(95.0, (float) $attempt->total_score);
        $this->assertEquals(95.0, (float) $attempt->percentage_score);

        // Both teacher and student can view Exam Results Dashboard
        $this->actingAs($this->teacher)->get(route('exams.results'))->assertOk()->assertSee('95.00');
        $this->actingAs($this->student)->get(route('exams.results'))->assertOk()->assertSee('95.00');
    }

    public function test_grade_weights_final_grade_processing_and_pdf_report_card_download(): void
    {
        $this->actingAs($this->teacher);

        // Total weight != 100 rejected
        Livewire::test(GradingManager::class)
            ->set('assignment_weight', 40)
            ->set('quiz_weight', 40)
            ->set('midterm_weight', 20)
            ->set('final_exam_weight', 20)
            ->call('saveWeight')
            ->assertHasErrors(['assignment_weight']);

        // Valid weight saved & final grades processed
        $year = AcademicYear::query()->where('is_active', true)->firstOrFail();
        $sem = Semester::query()->where('is_active', true)->firstOrFail();
        $classroom = Classroom::query()->where('code', 'X-A-26')->firstOrFail();
        $subject = Subject::query()->where('code', 'MTK-10')->firstOrFail();

        Livewire::test(GradingManager::class)
            ->set('academic_year_id', (string) $year->id)
            ->set('semester_id', (string) $sem->id)
            ->set('classroom_id', (string) $classroom->id)
            ->set('subject_id', (string) $subject->id)
            ->call('processGrades')
            ->assertHasNoErrors();

        // Generate report cards
        Livewire::test(ReportCardsManager::class)
            ->set('academic_year_id', (string) $year->id)
            ->set('semester_id', (string) $sem->id)
            ->set('classroom_id', (string) $classroom->id)
            ->call('generateClassReports')
            ->assertHasNoErrors();

        $reportCard = ReportCard::query()
            ->where('student_id', $this->student->studentProfile->id)
            ->firstOrFail();
        $reportCard->update(['is_published' => true]);

        // Download PDF as student
        $response = $this->actingAs($this->student)
            ->get(route('reports.pdf.download', $reportCard));

        $response->assertOk();
        $this->assertStringContainsString('application/pdf', (string) $response->headers->get('content-type'));
    }
}
