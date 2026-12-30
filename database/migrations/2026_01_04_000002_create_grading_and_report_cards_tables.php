<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('grade_weights', function (Blueprint $table) {
            $table->id();
            $table->foreignId('academic_year_id')->constrained()->restrictOnDelete();
            $table->foreignId('semester_id')->constrained()->restrictOnDelete();
            $table->foreignId('subject_id')->nullable()->constrained()->nullOnDelete();
            $table->unsignedTinyInteger('assignment_weight')->default(30);
            $table->unsignedTinyInteger('quiz_weight')->default(20);
            $table->unsignedTinyInteger('midterm_weight')->default(25);
            $table->unsignedTinyInteger('final_exam_weight')->default(25);
            $table->timestamps();

            $table->unique(['academic_year_id', 'semester_id', 'subject_id'], 'grade_weights_period_subject_unique');
        });

        Schema::create('final_grades', function (Blueprint $table) {
            $table->id();
            $table->foreignId('student_id')->constrained()->restrictOnDelete();
            $table->foreignId('subject_id')->constrained()->restrictOnDelete();
            $table->foreignId('classroom_id')->constrained()->restrictOnDelete();
            $table->foreignId('academic_year_id')->constrained()->restrictOnDelete();
            $table->foreignId('semester_id')->constrained()->restrictOnDelete();
            $table->decimal('assignment_score', 5, 2)->default(0);
            $table->decimal('quiz_score', 5, 2)->default(0);
            $table->decimal('midterm_score', 5, 2)->default(0);
            $table->decimal('final_exam_score', 5, 2)->default(0);
            $table->decimal('final_score', 5, 2)->default(0);
            $table->string('predicate', 5)->default('C');
            $table->boolean('is_passed')->default(true);
            $table->text('teacher_notes')->nullable();
            $table->timestamps();

            $table->unique(
                ['student_id', 'subject_id', 'academic_year_id', 'semester_id'],
                'final_grades_student_subject_period_unique'
            );
        });

        Schema::create('report_cards', function (Blueprint $table) {
            $table->id();
            $table->foreignId('student_id')->constrained()->restrictOnDelete();
            $table->foreignId('classroom_id')->constrained()->restrictOnDelete();
            $table->foreignId('academic_year_id')->constrained()->restrictOnDelete();
            $table->foreignId('semester_id')->constrained()->restrictOnDelete();
            $table->string('report_number', 60)->unique();
            $table->decimal('average_score', 5, 2)->default(0);
            $table->unsignedSmallInteger('rank_in_class')->nullable();
            $table->unsignedTinyInteger('sick_days')->default(0);
            $table->unsignedTinyInteger('permission_days')->default(0);
            $table->unsignedTinyInteger('absent_days')->default(0);
            $table->string('conduct_grade', 20)->default('Baik');
            $table->enum('promotion_status', ['proses', 'naik_kelas', 'tinggal_kelas', 'lulus'])->default('proses');
            $table->text('homeroom_notes')->nullable();
            $table->date('issued_at')->nullable();
            $table->boolean('is_published')->default(false)->index();
            $table->timestamps();

            $table->unique(
                ['student_id', 'academic_year_id', 'semester_id'],
                'report_cards_student_period_unique'
            );
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('report_cards');
        Schema::dropIfExists('final_grades');
        Schema::dropIfExists('grade_weights');
    }
};
