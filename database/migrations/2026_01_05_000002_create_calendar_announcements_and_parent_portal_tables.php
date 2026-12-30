<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('academic_events', function (Blueprint $table) {
            $table->id();
            $table->foreignId('academic_year_id')->constrained()->restrictOnDelete();
            $table->foreignId('semester_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('created_by')->constrained('users')->restrictOnDelete();
            $table->string('title', 180);
            $table->enum('category', ['ujian', 'kegiatan', 'libur', 'akademik'])->default('kegiatan')->index();
            $table->date('start_date')->index();
            $table->date('end_date')->index();
            $table->time('start_time')->nullable();
            $table->time('end_time')->nullable();
            $table->string('location', 150)->nullable();
            $table->text('description')->nullable();
            $table->boolean('is_holiday')->default(false);
            $table->boolean('is_published')->default(true)->index();
            $table->timestamps();
        });

        Schema::create('announcements', function (Blueprint $table) {
            $table->id();
            $table->foreignId('created_by')->constrained('users')->restrictOnDelete();
            $table->foreignId('academic_year_id')->nullable()->constrained()->nullOnDelete();
            $table->string('title', 180);
            $table->text('content');
            $table->enum('category', ['umum', 'akademik', 'ujian', 'kegiatan', 'penting'])->default('umum')->index();
            $table->enum('target_audience', ['semua', 'guru', 'siswa', 'orang_tua'])->default('semua')->index();
            $table->boolean('is_pinned')->default(false)->index();
            $table->timestamp('published_at')->nullable()->index();
            $table->timestamp('expires_at')->nullable();
            $table->timestamps();
        });

        Schema::create('parent_student', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('student_id')->constrained('students')->cascadeOnDelete();
            $table->string('relationship', 40)->default('orang_tua');
            $table->timestamps();

            $table->unique(['user_id', 'student_id'], 'parent_student_unique');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('parent_student');
        Schema::dropIfExists('announcements');
        Schema::dropIfExists('academic_events');
    }
};
