<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('student_attendances', function (Blueprint $table) {
            $table->id();
            $table->foreignId('student_id')->constrained()->cascadeOnDelete();
            $table->foreignId('classroom_id')->constrained()->restrictOnDelete();
            $table->foreignId('academic_year_id')->constrained()->restrictOnDelete();
            $table->foreignId('semester_id')->constrained()->restrictOnDelete();
            $table->enum('attendance_type', ['daily', 'subject'])->default('daily')->index();
            $table->foreignId('subject_id')->nullable()->constrained()->nullOnDelete();
            $table->unsignedSmallInteger('meeting_number')->nullable();
            $table->date('attendance_date')->index();
            $table->enum('status', ['hadir', 'sakit', 'izin', 'alfa'])->default('hadir')->index();
            $table->string('notes', 255)->nullable();
            $table->foreignId('recorded_by')->constrained('users')->restrictOnDelete();
            $table->timestamps();

            $table->index(['classroom_id', 'attendance_date', 'attendance_type'], 'student_att_class_date_type_idx');
        });

        Schema::create('teacher_attendances', function (Blueprint $table) {
            $table->id();
            $table->foreignId('staff_id')->constrained('staff')->cascadeOnDelete();
            $table->foreignId('academic_year_id')->constrained()->restrictOnDelete();
            $table->foreignId('semester_id')->constrained()->restrictOnDelete();
            $table->date('attendance_date')->index();
            $table->time('check_in_time')->nullable();
            $table->time('check_out_time')->nullable();
            $table->enum('status', ['hadir', 'sakit', 'izin', 'alfa'])->default('hadir')->index();
            $table->string('notes', 255)->nullable();
            $table->foreignId('recorded_by')->constrained('users')->restrictOnDelete();
            $table->timestamps();

            $table->unique(['staff_id', 'attendance_date'], 'teacher_att_staff_date_unique');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('teacher_attendances');
        Schema::dropIfExists('student_attendances');
    }
};
