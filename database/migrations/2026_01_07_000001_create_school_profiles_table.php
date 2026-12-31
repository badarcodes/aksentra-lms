<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('school_profiles', function (Blueprint $table) {
            $table->id();
            $table->string('school_name', 180)->default('SMA Negeri 1 Aksentra');
            $table->string('short_name', 60)->default('AKSENTRA');
            $table->enum('level', ['SD', 'SMP', 'SMA', 'SMK'])->default('SMA');
            $table->string('npsn', 30)->nullable();
            $table->string('accreditation', 30)->nullable();
            $table->string('tagline', 200)->nullable();
            $table->string('logo_path')->nullable();
            $table->text('address')->nullable();
            $table->string('city', 100)->nullable();
            $table->string('province', 100)->nullable();
            $table->string('postal_code', 15)->nullable();
            $table->string('phone', 40)->nullable();
            $table->string('email', 150)->nullable();
            $table->string('website', 150)->nullable();
            $table->string('principal_name', 150)->nullable();
            $table->string('principal_nip', 50)->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('school_profiles');
    }
};
