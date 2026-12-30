<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('curricula', function (Blueprint $table) {
            $table->id();
            $table->string('code', 30)->unique();
            $table->string('name', 150)->unique();
            $table->unsignedSmallInteger('implementation_year');
            $table->text('description')->nullable();
            $table->boolean('is_active')->default(true)->index();
            $table->timestamps();
        });

        Schema::create('subjects', function (Blueprint $table) {
            $table->id();
            $table->string('code', 30)->unique();
            $table->string('name', 150);
            $table->string('category', 60)->default('Wajib')->index();
            $table->string('grade_level', 30)->nullable()->index();
            $table->unsignedTinyInteger('minimum_passing_score')->default(75);
            $table->unsignedTinyInteger('hours_per_week')->default(2);
            $table->text('description')->nullable();
            $table->boolean('is_active')->default(true)->index();
            $table->timestamps();

            $table->unique(['name', 'grade_level'], 'subjects_name_grade_unique');
        });

        Schema::create('curriculum_subject', function (Blueprint $table) {
            $table->id();
            $table->foreignId('curriculum_id')->constrained()->cascadeOnDelete();
            $table->foreignId('subject_id')->constrained()->restrictOnDelete();
            $table->string('grade_level', 30)->nullable();
            $table->unsignedTinyInteger('hours_per_week')->default(2);
            $table->timestamps();

            $table->unique(['curriculum_id', 'subject_id'], 'curriculum_subject_unique');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('curriculum_subject');
        Schema::dropIfExists('subjects');
        Schema::dropIfExists('curricula');
    }
};
