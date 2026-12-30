<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('student_attendances', function (Blueprint $table) {
            $table->index(['student_id', 'attendance_date'], 'student_att_student_date_idx');
            $table->index(['academic_year_id', 'semester_id'], 'student_att_period_idx');
        });

        Schema::table('final_grades', function (Blueprint $table) {
            $table->index(['classroom_id', 'academic_year_id', 'semester_id'], 'final_grades_class_period_idx');
        });

        Schema::table('exam_attempts', function (Blueprint $table) {
            $table->index(['student_id', 'status'], 'exam_attempts_student_status_idx');
        });

        Schema::table('lms_notifications', function (Blueprint $table) {
            $table->index(['user_id', 'read_at'], 'lms_notif_user_read_idx');
        });
    }

    public function down(): void
    {
        Schema::table('student_attendances', function (Blueprint $table) {
            $table->dropIndex('student_att_student_date_idx');
            $table->dropIndex('student_att_period_idx');
        });

        Schema::table('final_grades', function (Blueprint $table) {
            $table->dropIndex('final_grades_class_period_idx');
        });

        Schema::table('exam_attempts', function (Blueprint $table) {
            $table->dropIndex('exam_attempts_student_status_idx');
        });

        Schema::table('lms_notifications', function (Blueprint $table) {
            $table->dropIndex('lms_notif_user_read_idx');
        });
    }
};
