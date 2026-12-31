<?php

use App\Http\Controllers\Auth\AuthenticatedSessionController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\Exam\ReportCardPdfController;
use App\Http\Controllers\Lms\LmsFileController;
use App\Http\Controllers\Reports\ReportExportController;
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
use App\Livewire\Account\PasswordSettings;
use App\Livewire\Admin\ActivityLogsManager;
use App\Livewire\Admin\SchoolSettingsManager;
use App\Models\SchoolProfile;
use Illuminate\Support\Facades\Storage;
use App\Livewire\Attendance\AttendanceManager;
use App\Livewire\Calendar\AcademicCalendar;
use App\Livewire\Communication\AnnouncementsManager;
use App\Livewire\Exam\ExamResultsDashboard;
use App\Livewire\Exam\ExamsManager;
use App\Livewire\Exam\ExamTaker;
use App\Livewire\Exam\GradingManager;
use App\Livewire\Exam\QuestionBankManager;
use App\Livewire\Exam\ReportCardsManager;
use App\Livewire\Lms\CourseDetail;
use App\Livewire\Lms\CoursesIndex;
use App\Livewire\ParentPortal\ChildOverview;
use App\Livewire\Reports\AnalyticsReportsCenter;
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

Route::get('/school-logo', function () {
    $profile = SchoolProfile::current();
    abort_unless($profile->logo_path && Storage::disk('public')->exists($profile->logo_path), 404);

    return Storage::disk('public')->response($profile->logo_path);
})->name('school.logo');

Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthenticatedSessionController::class, 'create'])->name('login');
});

Route::middleware(['auth', 'active'])->group(function () {
    Route::post('/logout', [AuthenticatedSessionController::class, 'destroy'])->name('logout');

    Route::get('/dashboard', DashboardController::class)
        ->middleware('permission:dashboard.view')
        ->name('dashboard');

    Route::get('/account/password', PasswordSettings::class)
        ->name('account.password');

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

    /*
    |--------------------------------------------------------------------------
    | Learning Management System (LMS)
    |--------------------------------------------------------------------------
    */
    Route::prefix('lms')
        ->name('lms.')
        ->middleware('permission:courses.view,courses.manage')
        ->group(function () {
            Route::get('/courses', CoursesIndex::class)->name('courses.index');
            Route::get('/courses/{course}', CourseDetail::class)->name('courses.show');

            // Secure authenticated file download / preview routes
            Route::get('/files/materials/{material}/download', [LmsFileController::class, 'downloadMaterial'])
                ->name('files.materials.download');
            Route::get('/files/materials/{material}/preview', [LmsFileController::class, 'previewMaterial'])
                ->name('files.materials.preview');
            Route::get('/files/assignments/{assignment}/download', [LmsFileController::class, 'downloadAssignment'])
                ->name('files.assignments.download');
            Route::get('/files/submissions/{submission}/download', [LmsFileController::class, 'downloadSubmission'])
                ->name('files.submissions.download');
        });

    /*
    |--------------------------------------------------------------------------
    | Ujian, Kuis, Penilaian & Rapor
    |--------------------------------------------------------------------------
    */
    Route::prefix('exams')->name('exams.')->group(function () {
        Route::get('/question-banks', QuestionBankManager::class)
            ->middleware('permission:courses.manage')
            ->name('question-banks');

        Route::get('/', ExamsManager::class)
            ->middleware('permission:courses.view,courses.manage')
            ->name('index');

        Route::get('/results', ExamResultsDashboard::class)
            ->middleware('permission:courses.view,assignments.grade')
            ->name('results');

        Route::get('/{exam}/take', ExamTaker::class)
            ->middleware('permission:assignments.submit')
            ->name('take');
    });

    Route::get('/grading', GradingManager::class)
        ->middleware('permission:assignments.grade')
        ->name('grading.index');

    Route::prefix('reports')
        ->name('reports.')
        ->middleware('permission:courses.view,reports.view,assignments.grade,parent.portal')
        ->group(function () {
            Route::get('/', ReportCardsManager::class)->name('index');
            Route::get('/{reportCard}/pdf/preview', [ReportCardPdfController::class, 'preview'])->name('pdf.preview');
            Route::get('/{reportCard}/pdf/download', [ReportCardPdfController::class, 'download'])->name('pdf.download');
        });

    /*
    |--------------------------------------------------------------------------
    | Absensi, Kalender Akademik, Komunikasi & Portal Orang Tua
    |--------------------------------------------------------------------------
    */
    Route::get('/attendance', AttendanceManager::class)
        ->middleware('permission:attendance.view,attendance.manage')
        ->name('attendance.index');

    Route::get('/calendar', AcademicCalendar::class)
        ->middleware('permission:calendar.view,calendar.manage')
        ->name('calendar.index');

    Route::get('/announcements', AnnouncementsManager::class)
        ->middleware('permission:announcements.view,announcements.manage')
        ->name('announcements.index');

    Route::get('/parent-portal', ChildOverview::class)
        ->middleware('permission:parent.portal')
        ->name('parent.portal');

    /*
    |--------------------------------------------------------------------------
    | Pusat Laporan (PDF & Excel) & Log Aktivitas (Audit Trail)
    |--------------------------------------------------------------------------
    */
    Route::prefix('reports')
        ->name('reports.')
        ->middleware('permission:reports.view')
        ->group(function () {
            Route::get('/center', AnalyticsReportsCenter::class)->name('center');
            Route::get('/export/{type}/pdf', [ReportExportController::class, 'exportPdf'])->name('export.pdf');
            Route::get('/export/{type}/excel', [ReportExportController::class, 'exportExcel'])->name('export.excel');
        });

    Route::get('/admin/activity-logs', ActivityLogsManager::class)
        ->middleware('permission:reports.view,settings.manage')
        ->name('admin.activity-logs');

    Route::get('/admin/school-settings', SchoolSettingsManager::class)
        ->middleware('role:super-admin')
        ->name('admin.school-settings');
});
