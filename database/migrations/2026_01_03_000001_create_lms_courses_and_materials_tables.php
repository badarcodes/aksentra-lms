<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('lms_courses', function (Blueprint $table) {
            $table->id();
            $table->foreignId('teaching_assignment_id')->unique()->constrained()->restrictOnDelete();
            $table->foreignId('classroom_id')->constrained()->restrictOnDelete();
            $table->foreignId('subject_id')->constrained()->restrictOnDelete();
            $table->foreignId('staff_id')->constrained('staff')->restrictOnDelete();
            $table->foreignId('academic_year_id')->constrained()->restrictOnDelete();
            $table->foreignId('semester_id')->constrained()->restrictOnDelete();
            $table->string('code', 40)->unique();
            $table->string('title', 180);
            $table->text('description')->nullable();
            $table->string('cover_color', 30)->default('indigo');
            $table->boolean('is_active')->default(true)->index();
            $table->timestamps();
        });

        Schema::create('lms_materials', function (Blueprint $table) {
            $table->id();
            $table->foreignId('course_id')->constrained('lms_courses')->cascadeOnDelete();
            $table->foreignId('created_by')->constrained('users')->restrictOnDelete();
            $table->unsignedSmallInteger('chapter_number')->default(1);
            $table->string('chapter_title', 160);
            $table->unsignedSmallInteger('meeting_number')->default(1);
            $table->string('meeting_title', 160)->nullable();
            $table->string('title', 180);
            $table->enum('content_type', ['pdf', 'word', 'powerpoint', 'image', 'video', 'text'])->default('pdf')->index();
            $table->text('description')->nullable();
            $table->string('file_path')->nullable();
            $table->string('file_name')->nullable();
            $table->string('file_mime', 120)->nullable();
            $table->unsignedBigInteger('file_size')->nullable();
            $table->string('video_url')->nullable();
            $table->boolean('is_published')->default(true)->index();
            $table->timestamp('published_at')->nullable();
            $table->timestamps();

            $table->index(['course_id', 'chapter_number', 'meeting_number'], 'lms_materials_course_chapter_meeting_idx');
        });

        Schema::create('lms_material_progress', function (Blueprint $table) {
            $table->id();
            $table->foreignId('material_id')->constrained('lms_materials')->cascadeOnDelete();
            $table->foreignId('student_id')->constrained('students')->cascadeOnDelete();
            $table->boolean('is_completed')->default(false)->index();
            $table->timestamp('completed_at')->nullable();
            $table->timestamps();

            $table->unique(['material_id', 'student_id'], 'lms_material_progress_unique');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('lms_material_progress');
        Schema::dropIfExists('lms_materials');
        Schema::dropIfExists('lms_courses');
    }
};
