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

            // LMS
            ['slug' => 'courses.view', 'name' => 'Lihat Mata Kuliah / Kursus', 'module' => 'lms', 'description' => 'Mengakses daftar dan materi pembelajaran'],
            ['slug' => 'courses.manage', 'name' => 'Kelola Mata Kuliah / Kursus', 'module' => 'lms', 'description' => 'Membuat dan memperbarui materi pembelajaran'],
            ['slug' => 'assignments.view', 'name' => 'Lihat Tugas & Penilaian', 'module' => 'lms', 'description' => 'Melihat daftar tugas dan nilai'],
            ['slug' => 'assignments.grade', 'name' => 'Menilai Tugas', 'module' => 'lms', 'description' => 'Memberikan nilai dan umpan balik pada tugas peserta'],
            ['slug' => 'assignments.submit', 'name' => 'Mengumpulkan Tugas', 'module' => 'lms', 'description' => 'Mengunggah jawaban tugas pembelajaran'],

            // Reports & Settings
            ['slug' => 'reports.view', 'name' => 'Lihat Laporan', 'module' => 'reports', 'description' => 'Melihat ringkasan dan laporan akademik'],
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
                'description' => 'Akses penuh ke seluruh konfigurasi, pengguna, akademik, dan LMS AKSENTRA.',
                'is_system' => true,
                'permissions' => array_column($permissions, 'slug'),
            ],
            [
                'slug' => Role::ACADEMIC_ADMIN,
                'name' => 'Admin Akademik',
                'description' => 'Mengelola operasional akademik, jadwal, kelas, pengguna, dan laporan.',
                'is_system' => true,
                'permissions' => [
                    'dashboard.view',
                    'users.view',
                    'users.manage',
                    'academic.view',
                    'academic.manage',
                    'courses.view',
                    'assignments.view',
                    'reports.view',
                ],
            ],
            [
                'slug' => Role::INSTRUCTOR,
                'name' => 'Dosen / Pengajar',
                'description' => 'Mengelola materi perkuliahan, jadwal mengajar, tugas, dan penilaian.',
                'is_system' => true,
                'permissions' => [
                    'dashboard.view',
                    'academic.view',
                    'courses.view',
                    'courses.manage',
                    'assignments.view',
                    'assignments.grade',
                    'reports.view',
                ],
            ],
            [
                'slug' => Role::STUDENT,
                'name' => 'Mahasiswa / Peserta',
                'description' => 'Mengakses materi pembelajaran, jadwal, dan mengumpulkan tugas.',
                'is_system' => true,
                'permissions' => [
                    'dashboard.view',
                    'academic.view',
                    'courses.view',
                    'assignments.view',
                    'assignments.submit',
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
