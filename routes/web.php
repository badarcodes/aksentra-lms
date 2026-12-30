<?php

use App\Http\Controllers\Auth\AuthenticatedSessionController;
use App\Http\Controllers\DashboardController;
use App\Livewire\Academic\AcademicHistoriesManager;
use App\Livewire\Academic\AcademicYearsManager;
use App\Livewire\Academic\ClassroomsManager;
use App\Livewire\Academic\CurriculaManager;
use App\Livewire\Academic\HomeroomAssignmentsManager;
use App\Livewire\Academic\StaffManager;
use App\Livewire\Academic\StudentEnrollmentsManager;
use App\Livewire\Academic\StudentsManager;
use App\Livewire\Academic\SubjectsManager;
use App\Livewire\Academic\TeachingAssignmentsManager;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| AKSENTRA Web Routes
|--------------------------------------------------------------------------
*/

Route::get('/', function () {
    return Auth::check()
        ? redirect()->route('dashboard')
        : redirect()->route('login');
})->name('home');

Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthenticatedSessionController::class, 'create'])->name('login');
});

Route::middleware(['auth', 'active'])->group(function () {
    Route::post('/logout', [AuthenticatedSessionController::class, 'destroy'])->name('logout');

    Route::get('/dashboard', DashboardController::class)
        ->middleware('permission:dashboard.view')
        ->name('dashboard');

    /*
    |--------------------------------------------------------------------------
    | Master Data & Manajemen Akademik
    |--------------------------------------------------------------------------
    */
    Route::prefix('academic')
        ->name('academic.')
        ->middleware('permission:academic.manage,academic.view')
        ->group(function () {
            // Master Data (1-6)
            Route::get('/students', StudentsManager::class)->name('students');
            Route::get('/staff', StaffManager::class)->name('staff');
            Route::get('/classrooms', ClassroomsManager::class)->name('classrooms');
            Route::get('/subjects', SubjectsManager::class)->name('subjects');
            Route::get('/academic-years', AcademicYearsManager::class)->name('academic-years');
            Route::get('/curricula', CurriculaManager::class)->name('curricula');

            // Manajemen Akademik (7-10)
            Route::get('/enrollments', StudentEnrollmentsManager::class)->name('enrollments');
            Route::get('/teaching-assignments', TeachingAssignmentsManager::class)->name('teaching-assignments');
            Route::get('/homeroom-assignments', HomeroomAssignmentsManager::class)->name('homeroom-assignments');
            Route::get('/academic-histories', AcademicHistoriesManager::class)->name('academic-histories');
        });
});
