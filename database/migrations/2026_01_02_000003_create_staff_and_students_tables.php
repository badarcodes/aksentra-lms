<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('staff', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()->unique()->constrained()->nullOnDelete();
            $table->string('employee_number', 50)->unique(); // NIP / Kode Pegawai
            $table->string('nuptk', 50)->nullable()->unique();
            $table->string('full_name', 150);
            $table->enum('gender', ['L', 'P']);
            $table->string('birth_place', 100)->nullable();
            $table->date('birth_date')->nullable();
            $table->enum('staff_type', ['guru', 'tendik'])->default('guru')->index();
            $table->string('position', 100)->nullable();
            $table->string('specialization', 120)->nullable();
            $table->string('last_education', 80)->nullable();
            $table->enum('employment_status', ['pns', 'pppk', 'gty', 'honorer', 'tetap', 'kontrak'])->default('tetap')->index();
            $table->string('phone', 30)->nullable();
            $table->string('email', 150)->nullable()->unique();
            $table->text('address')->nullable();
            $table->date('join_date')->nullable();
            $table->boolean('is_active')->default(true)->index();
            $table->timestamps();
        });

        Schema::create('students', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()->unique()->constrained()->nullOnDelete();
            $table->string('nis', 30)->unique();
            $table->string('nisn', 30)->unique();
            $table->string('full_name', 150);
            $table->enum('gender', ['L', 'P']);
            $table->string('birth_place', 100)->nullable();
            $table->date('birth_date')->nullable();
            $table->string('religion', 40)->nullable();
            $table->text('address')->nullable();
            $table->string('city', 100)->nullable();
            $table->string('postal_code', 15)->nullable();
            $table->string('phone', 30)->nullable();
            $table->string('email', 150)->nullable()->unique();
            $table->unsignedSmallInteger('admission_year')->nullable()->index();
            $table->enum('status', ['aktif', 'lulus', 'mutasi', 'nonaktif'])->default('aktif')->index();

            // Informasi Orang Tua / Wali
            $table->string('father_name', 150)->nullable();
            $table->string('father_occupation', 100)->nullable();
            $table->string('father_phone', 30)->nullable();
            $table->string('mother_name', 150)->nullable();
            $table->string('mother_occupation', 100)->nullable();
            $table->string('mother_phone', 30)->nullable();
            $table->string('guardian_name', 150)->nullable();
            $table->string('guardian_phone', 30)->nullable();
            $table->text('parent_address')->nullable();

            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('students');
        Schema::dropIfExists('staff');
    }
};
