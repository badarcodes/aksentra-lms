<?php

namespace Tests\Feature;

use App\Models\ActivityLog;
use App\Models\Student;
use App\Models\User;
use Database\Seeders\AcademicMasterSeeder;
use Database\Seeders\AttendanceAndCommunicationSeeder;
use Database\Seeders\ExamAndGradingSeeder;
use Database\Seeders\LmsSeeder;
use Database\Seeders\RolePermissionSeeder;
use Database\Seeders\UserSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ReportsAuditAndHardeningTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed([
            RolePermissionSeeder::class,
            UserSeeder::class,
            AcademicMasterSeeder::class,
            LmsSeeder::class,
            ExamAndGradingSeeder::class,
            AttendanceAndCommunicationSeeder::class,
        ]);
    }

    public function test_security_headers_are_applied_to_responses(): void
    {
        $response = $this->get(route('login'));

        $response->assertOk();
        $response->assertHeader('X-Frame-Options', 'SAMEORIGIN');
        $response->assertHeader('X-Content-Type-Options', 'nosniff');
        $response->assertHeader('Referrer-Policy', 'strict-origin-when-cross-origin');
    }

    public function test_principal_dashboard_displays_academic_analytics_and_report_exports(): void
    {
        $principal = User::query()->where('email', 'kepsek@aksentra.sch.id')->firstOrFail();

        $this->actingAs($principal)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee('Dashboard Kepala Sekolah')
            ->assertSee('Statistik Akademik per Rombongan Belajar');

        // Unified reports center accessible by Principal
        $this->actingAs($principal)
            ->get(route('reports.center'))
            ->assertOk()
            ->assertSee('Pusat Laporan Terpadu');

        // PDF & Excel exports work for all 4 report types
        foreach (['academic', 'attendance', 'grading', 'learning'] as $type) {
            $pdf = $this->actingAs($principal)->get(route('reports.export.pdf', ['type' => $type]));
            $pdf->assertOk();
            $this->assertStringContainsString('application/pdf', (string) $pdf->headers->get('content-type'));

            $excel = $this->actingAs($principal)->get(route('reports.export.excel', ['type' => $type]));
            $excel->assertOk();
            $this->assertStringContainsString('application/vnd.ms-excel', (string) $excel->headers->get('content-type'));
        }

        // Exports recorded in activity_logs
        $this->assertDatabaseHas('activity_logs', [
            'user_id' => $principal->id,
            'action' => 'export_pdf',
            'module' => 'Reports',
        ]);
        $this->assertDatabaseHas('activity_logs', [
            'user_id' => $principal->id,
            'action' => 'export_excel',
            'module' => 'Reports',
        ]);
    }

    public function test_student_is_forbidden_from_reports_center_and_activity_logs(): void
    {
        $student = User::query()->where('username', '20260001')->firstOrFail();

        $this->actingAs($student)->get(route('reports.center'))->assertForbidden();
        $this->actingAs($student)->get(route('admin.activity-logs'))->assertForbidden();
    }

    public function test_activity_logs_record_model_changes_with_diff(): void
    {
        $admin = User::query()->where('email', 'admin@aksentra.sch.id')->firstOrFail();
        $this->actingAs($admin);

        $student = Student::query()->where('nis', '20260001')->firstOrFail();
        $student->update(['city' => 'Jakarta Pusat']);

        $log = ActivityLog::query()
            ->where('action', 'updated')
            ->where('module', 'Student')
            ->where('auditable_id', $student->id)
            ->latest('id')
            ->first();

        $this->assertNotNull($log);
        $this->assertSame('Jakarta Pusat', $log->new_values['city'] ?? null);

        $this->actingAs($admin)
            ->get(route('admin.activity-logs'))
            ->assertOk()
            ->assertSee('Log Aktivitas');
    }
}
