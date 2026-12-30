<?php

return [
    'name' => 'AKSENTRA',
    'full_name' => 'Academic Management & Learning Management System',
    'tagline' => 'Terpadu, Terukur, dan Siap Berkembang',
    'version' => '1.1.0-academic',
    'academic_year' => '2026/2027',
    'semester' => 'Ganjil',

    'navigation' => [
        [
            'group' => 'Utama',
            'items' => [
                [
                    'label' => 'Dashboard',
                    'route' => 'dashboard',
                    'icon' => 'home',
                    'permission' => 'dashboard.view',
                    'planned' => false,
                ],
            ],
        ],
        [
            'group' => 'Master Data',
            'items' => [
                [
                    'label' => 'Data Siswa',
                    'route' => 'academic.students',
                    'icon' => 'academic-cap',
                    'permission' => 'academic.manage',
                    'planned' => false,
                ],
                [
                    'label' => 'Guru & Tendik',
                    'route' => 'academic.staff',
                    'icon' => 'briefcase',
                    'permission' => 'academic.manage',
                    'planned' => false,
                ],
                [
                    'label' => 'Kelas & Rombel',
                    'route' => 'academic.classrooms',
                    'icon' => 'building',
                    'permission' => 'academic.manage',
                    'planned' => false,
                ],
                [
                    'label' => 'Mata Pelajaran',
                    'route' => 'academic.subjects',
                    'icon' => 'book',
                    'permission' => 'academic.manage',
                    'planned' => false,
                ],
                [
                    'label' => 'Tahun Ajaran & Semester',
                    'route' => 'academic.academic-years',
                    'icon' => 'calendar',
                    'permission' => 'academic.manage',
                    'planned' => false,
                ],
                [
                    'label' => 'Kurikulum',
                    'route' => 'academic.curricula',
                    'icon' => 'layers',
                    'permission' => 'academic.manage',
                    'planned' => false,
                ],
            ],
        ],
        [
            'group' => 'Manajemen Akademik',
            'items' => [
                [
                    'label' => 'Pembagian Kelas Siswa',
                    'route' => 'academic.enrollments',
                    'icon' => 'users',
                    'permission' => 'academic.manage',
                    'planned' => false,
                ],
                [
                    'label' => 'Penempatan Guru',
                    'route' => 'academic.teaching-assignments',
                    'icon' => 'clipboard',
                    'permission' => 'academic.manage',
                    'planned' => false,
                ],
                [
                    'label' => 'Wali Kelas',
                    'route' => 'academic.homeroom-assignments',
                    'icon' => 'user-check',
                    'permission' => 'academic.manage',
                    'planned' => false,
                ],
                [
                    'label' => 'Riwayat Akademik',
                    'route' => 'academic.academic-histories',
                    'icon' => 'history',
                    'permission' => 'academic.view',
                    'planned' => false,
                ],
            ],
        ],
        [
            'group' => 'Pembelajaran (LMS)',
            'items' => [
                [
                    'label' => 'Kelas & Materi LMS',
                    'route' => null,
                    'icon' => 'book',
                    'permission' => 'courses.view',
                    'planned' => true,
                ],
                [
                    'label' => 'Tugas & Penilaian',
                    'route' => null,
                    'icon' => 'clipboard',
                    'permission' => 'assignments.view',
                    'planned' => true,
                ],
            ],
        ],
        [
            'group' => 'Administrasi & Akses',
            'items' => [
                [
                    'label' => 'Manajemen Pengguna',
                    'route' => null,
                    'icon' => 'users',
                    'permission' => 'users.manage',
                    'planned' => true,
                ],
                [
                    'label' => 'Role & Permission',
                    'route' => null,
                    'icon' => 'shield',
                    'permission' => 'roles.manage',
                    'planned' => true,
                ],
                [
                    'label' => 'Pengaturan Sistem',
                    'route' => null,
                    'icon' => 'settings',
                    'permission' => 'settings.manage',
                    'planned' => true,
                ],
            ],
        ],
    ],
];
