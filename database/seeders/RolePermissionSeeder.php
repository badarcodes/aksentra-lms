<?php

namespace Database\Seeders;

use App\Models\Permission;
use App\Models\Role;
use Illuminate\Database\Seeder;

class RolePermissionSeeder extends Seeder
{
    /**
     * Seed default AKSENTRA roles and permissions.
     */
    public function run(): void
    {
        $permissions = [
            // Core
            ['slug' => 'dashboard.view', 'name' => 'Akses Dashboard', 'module' => 'core', 'description' => 'Melihat halaman dashboard utama AKSENTRA'],

            // Users & Access
            ['slug' => 'users.view', 'name' => 'Lihat Pengguna', 'module' => 'users', 'description' => 'Melihat daftar dan detail pengguna'],
            ['slug' => 'users.manage', 'name' => 'Kelola Pengguna', 'module' => 'users', 'description' => 'Membuat, mengubah, dan menonaktifkan akun pengguna'],
            ['slug' => 'roles.manage', 'name' => 'Kelola Role & Permission', 'module' => 'users', 'description' => 'Mengatur hak akses peran dan izin sistem'],

            // Academic Management
            ['slug' => 'academic.view', 'name' => 'Lihat Data Akademik', 'module' => 'academic', 'description' => 'Melihat tahun akademik, jadwal, dan kelas'],
            ['slug' => 'academic.manage', 'name' => 'Kelola Data Akademik', 'module' => 'academic', 'description' => 'Mengelola kurikulum, program studi, kelas, dan jadwal'],

            // LMS & Assessment
            ['slug' => 'courses.view', 'name' => 'Lihat Mata Kuliah / Kursus', 'module' => 'lms', 'description' => 'Mengakses daftar dan materi pembelajaran'],
            ['slug' => 'courses.manage', 'name' => 'Kelola Mata Kuliah / Kursus', 'module' => 'lms', 'description' => 'Membuat dan memperbarui materi pembelajaran'],
            ['slug' => 'assignments.view', 'name' => 'Lihat Tugas & Penilaian', 'module' => 'lms', 'description' => 'Melihat daftar tugas dan nilai'],
            ['slug' => 'assignments.grade', 'name' => 'Menilai Tugas & Ujian', 'module' => 'lms', 'description' => 'Memberikan nilai dan umpan balik pada tugas & ujian peserta'],
            ['slug' => 'assignments.submit', 'name' => 'Mengumpulkan Tugas & Ujian', 'module' => 'lms', 'description' => 'Mengunggah jawaban tugas dan mengikuti ujian'],

            // Attendance, Calendar, Communication & Parent Portal
            ['slug' => 'attendance.view', 'name' => 'Lihat Absensi', 'module' => 'attendance', 'description' => 'Melihat rekap absensi siswa dan guru'],
            ['slug' => 'attendance.manage', 'name' => 'Kelola Absensi', 'module' => 'attendance', 'description' => 'Mencatat absensi harian, pertemuan mapel, dan guru'],
            ['slug' => 'calendar.view', 'name' => 'Lihat Kalender Akademik', 'module' => 'communication', 'description' => 'Melihat jadwal ujian, kegiatan, dan hari libur'],
            ['slug' => 'calendar.manage', 'name' => 'Kelola Kalender Akademik', 'module' => 'communication', 'description' => 'Menambah dan mengubah agenda kalender akademik'],
            ['slug' => 'announcements.view', 'name' => 'Lihat Pengumuman', 'module' => 'communication', 'description' => 'Membaca pengumuman resmi sekolah'],
            ['slug' => 'announcements.manage', 'name' => 'Kelola Pengumuman', 'module' => 'communication', 'description' => 'Membuat dan mempublikasikan pengumuman sekolah'],
            ['slug' => 'parent.portal', 'name' => 'Portal Orang Tua', 'module' => 'parent', 'description' => 'Memantau perkembangan akademik, absensi, dan rapor anak'],

            // Reports & Settings
            ['slug' => 'reports.view', 'name' => 'Lihat Laporan & Rapor', 'module' => 'reports', 'description' => 'Melihat ringkasan, laporan akademik, dan rapor'],
            ['slug' => 'settings.manage', 'name' => 'Kelola Pengaturan Sistem', 'module' => 'settings', 'description' => 'Mengubah konfigurasi global AKSENTRA'],
        ];

        foreach ($permissions as $permission) {
            Permission::query()->updateOrCreate(
                ['slug' => $permission['slug']],
                $permission
            );
        }

        $roles = [
            [
                'slug' => Role::SUPER_ADMIN,
                'name' => 'Super Admin',
                'description' => 'Akses penuh ke seluruh konfigurasi, pengguna, akademik, LMS, ujian, dan komunikasi AKSENTRA.',
                'is_system' => true,
                'permissions' => array_column($permissions, 'slug'),
            ],
            [
                'slug' => Role::ACADEMIC_ADMIN,
                'name' => 'Admin Akademik',
                'description' => 'Mengelola operasional akademik, jadwal, kelas, absensi, kalender, pengumuman, dan laporan.',
                'is_system' => true,
                'permissions' => [
                    'dashboard.view', 'users.view', 'users.manage', 'academic.view', 'academic.manage',
                    'courses.view', 'assignments.view', 'attendance.view', 'attendance.manage',
                    'calendar.view', 'calendar.manage', 'announcements.view', 'announcements.manage', 'reports.view',
                ],
            ],
            [
                'slug' => Role::PRINCIPAL,
                'name' => 'Kepala Sekolah',
                'description' => 'Memantau kinerja sekolah, kehadiran siswa & guru, hasil ujian, rapor, kalender, dan pengumuman.',
                'is_system' => true,
                'permissions' => [
                    'dashboard.view', 'academic.view', 'courses.view', 'assignments.view', 'reports.view',
                    'attendance.view', 'calendar.view', 'calendar.manage', 'announcements.view', 'announcements.manage',
                ],
            ],
            [
                'slug' => Role::INSTRUCTOR,
                'name' => 'Dosen / Pengajar',
                'description' => 'Mengelola materi LMS, tugas, ujian, penilaian, absensi pertemuan, dan komunikasi kelas.',
                'is_system' => true,
                'permissions' => [
                    'dashboard.view', 'academic.view', 'courses.view', 'courses.manage',
                    'assignments.view', 'assignments.grade', 'attendance.view', 'attendance.manage',
                    'calendar.view', 'announcements.view', 'reports.view',
                ],
            ],
            [
                'slug' => Role::STUDENT,
                'name' => 'Mahasiswa / Peserta',
                'description' => 'Mengakses materi pembelajaran, mengerjakan tugas & ujian, melihat jadwal, pengumuman, dan rapor.',
                'is_system' => true,
                'permissions' => [
                    'dashboard.view', 'academic.view', 'courses.view', 'assignments.view', 'assignments.submit',
                    'attendance.view', 'calendar.view', 'announcements.view',
                ],
            ],
            [
                'slug' => Role::PARENT,
                'name' => 'Orang Tua / Wali',
                'description' => 'Memantau perkembangan belajar, absensi, nilai, dan rapor anak yang terhubung dengan akunnya.',
                'is_system' => true,
                'permissions' => [
                    'dashboard.view', 'parent.portal', 'calendar.view', 'announcements.view',
                ],
            ],
        ];

        foreach ($roles as $roleData) {
            $rolePermissions = $roleData['permissions'];
            unset($roleData['permissions']);

            $role = Role::query()->updateOrCreate(
                ['slug' => $roleData['slug']],
                $roleData
            );

            $role->syncPermissionsBySlug($rolePermissions);
        }
    }
}
