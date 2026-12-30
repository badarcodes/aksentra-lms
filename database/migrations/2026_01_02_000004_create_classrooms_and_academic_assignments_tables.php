<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('classrooms', function (Blueprint $table) {
            $table->id();
            $table->foreignId('academic_year_id')->constrained()->restrictOnDelete();
            $table->foreignId('curriculum_id')->nullable()->constrained()->nullOnDelete();
            $table->string('code', 30);
            $table->string('name', 100);
            $table->string('grade_level', 30)->index();
            $table->string('major', 100)->nullable();
            $table->string('room_name', 60)->nullable();
            $table->unsignedSmallInteger('capacity')->default(36);
            $table->boolean('is_active')->default(true)->index();
            $table->timestamps();

            $table->unique(['academic_year_id', 'code'], 'classrooms_year_code_unique');
            $table->unique(['academic_year_id', 'name'], 'classrooms_year_name_unique');
        });

        Schema::create('student_class_enrollments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('student_id')->constrained()->restrictOnDelete();
            $table->foreignId('classroom_id')->constrained()->restrictOnDelete();
            $table->foreignId('academic_year_id')->constrained()->restrictOnDelete();
            $table->foreignId('semester_id')->constrained()->restrictOnDelete();
            $table->date('enrolled_at')->nullable();
            $table->enum('status', ['aktif', 'pindah', 'lulus', 'keluar'])->default('aktif')->index();
            $table->text('notes')->nullable();
            $table->timestamps();

            $table->unique(['student_id', 'academic_year_id', 'semester_id'], 'enrollment_student_period_unique');
        });

        Schema::create('teaching_assignments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('staff_id')->constrained('staff')->restrictOnDelete();
            $table->foreignId('subject_id')->constrained()->restrictOnDelete();
            $table->foreignId('classroom_id')->constrained()->restrictOnDelete();
            $table->foreignId('academic_year_id')->constrained()->restrictOnDelete();
            $table->foreignId('semester_id')->constrained()->restrictOnDelete();
            $table->foreignId('curriculum_id')->nullable()->constrained()->nullOnDelete();
            $table->unsignedTinyInteger('hours_per_week')->default(2);
            $table->boolean('is_active')->default(true)->index();
            $table->text('notes')->nullable();
            $table->timestamps();

            $table->unique(
                ['subject_id', 'classroom_id', 'academic_year_id', 'semester_id'],
                'teaching_subject_class_period_unique'
            );
        });

        Schema::create('homeroom_assignments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('classroom_id')->constrained()->restrictOnDelete();
            $table->foreignId('staff_id')->constrained('staff')->restrictOnDelete();
            $table->foreignId('academic_year_id')->constrained()->restrictOnDelete();
            $table->foreignId('semester_id')->constrained()->restrictOnDelete();
            $table->date('assigned_at')->nullable();
            $table->boolean('is_active')->default(true)->index();
            $table->text('notes')->nullable();
            $table->timestamps();

            $table->unique(['classroom_id', 'academic_year_id', 'semester_id'], 'homeroom_class_period_unique');
        });

        Schema::create('student_academic_histories', function (Blueprint $table) {
            $table->id();
            $table->foreignId('student_id')->constrained()->restrictOnDelete();
            $table->foreignId('academic_year_id')->constrained()->restrictOnDelete();
            $table->foreignId('semester_id')->constrained()->restrictOnDelete();
            $table->foreignId('classroom_id')->nullable()->constrained()->nullOnDelete();
            $table->enum('status', ['aktif', 'naik_kelas', 'tinggal_kelas', 'lulus', 'mutasi_masuk', 'mutasi_keluar'])->default('aktif')->index();
            $table->decimal('average_score', 5, 2)->nullable();
            $table->decimal('attendance_rate', 5, 2)->nullable();
            $table->unsignedSmallInteger('rank_in_class')->nullable();
            $table->text('homeroom_notes')->nullable();
            $table->date('recorded_at')->nullable();
            $table->timestamps();

            $table->unique(['student_id', 'academic_year_id', 'semester_id'], 'history_student_period_unique');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('student_academic_histories');
        Schema::dropIfExists('homeroom_assignments');
        Schema::dropIfExists('teaching_assignments');
        Schema::dropIfExists('student_class_enrollments');
        Schema::dropIfExists('classrooms');
    }
};
