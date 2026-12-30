<?php

return [
    'name' => 'AKSENTRA',
    'full_name' => 'Academic Management & Learning Management System',
    'tagline' => 'Terpadu, Terukur, dan Siap Berkembang',
    'version' => '1.0.0-foundation',
    'academic_year' => '2026/2027',
    'semester' => 'Ganjil',

    /*
    |--------------------------------------------------------------------------
    | Navigation Structure (Foundation)
    |--------------------------------------------------------------------------
    | Menyiapkan struktur menu utama AKSENTRA. Item dengan `route` aktif akan
    | dapat diakses langsung, sedangkan item dengan `planned` => true menjadi
    | penanda kesiapan modul untuk tahap pengembangan berikutnya.
    */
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
            'group' => 'Manajemen Akademik',
            'items' => [
                [
                    'label' => 'Tahun Akademik',
                    'route' => null,
                    'icon' => 'calendar',
                    'permission' => 'academic.manage',
                    'planned' => true,
                ],
                [
                    'label' => 'Program & Kelas',
                    'route' => null,
                    'icon' => 'building',
                    'permission' => 'academic.manage',
                    'planned' => true,
                ],
                [
                    'label' => 'Jadwal Perkuliahan',
                    'route' => null,
                    'icon' => 'clock',
                    'permission' => 'academic.view',
                    'planned' => true,
                ],
            ],
        ],
        [
            'group' => 'Pembelajaran (LMS)',
            'items' => [
                [
                    'label' => 'Mata Kuliah / Kursus',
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
