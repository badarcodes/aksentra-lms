<?php

return [
    'name' => 'AKSENTRA',
    'full_name' => 'Academic Management & Learning Management System',
    'tagline' => 'Terpadu, Terukur, dan Siap Berkembang',
    'version' => '1.5.0-production',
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
                    'label' => 'Kelas Online (LMS)',
                    'route' => 'lms.courses.index',
                    'icon' => 'book',
                    'permission' => 'courses.view',
                    'planned' => false,
                ],
            ],
        ],
        [
            'group' => 'Ujian, Penilaian & Rapor',
            'items' => [
                [
                    'label' => 'Bank Soal',
                    'route' => 'exams.question-banks',
                    'icon' => 'layers',
                    'permission' => 'courses.manage',
                    'planned' => false,
                ],
                [
                    'label' => 'Ujian & Kuis',
                    'route' => 'exams.index',
                    'icon' => 'clock',
                    'permission' => 'courses.view',
                    'planned' => false,
                ],
                [
                    'label' => 'Hasil Ujian',
                    'route' => 'exams.results',
                    'icon' => 'clipboard',
                    'permission' => 'courses.view',
                    'planned' => false,
                ],
                [
                    'label' => 'Penilaian & Bobot',
                    'route' => 'grading.index',
                    'icon' => 'academic-cap',
                    'permission' => 'assignments.grade',
                    'planned' => false,
                ],
                [
                    'label' => 'Rapor Siswa (PDF)',
                    'route' => 'reports.index',
                    'icon' => 'book',
                    'permission' => 'courses.view',
                    'planned' => false,
                ],
            ],
        ],
        [
            'group' => 'Absensi, Kalender & Komunikasi',
            'items' => [
                [
                    'label' => 'Absensi & Rekap',
                    'route' => 'attendance.index',
                    'icon' => 'user-check',
                    'permission' => 'attendance.view',
                    'planned' => false,
                ],
                [
                    'label' => 'Kalender Akademik',
                    'route' => 'calendar.index',
                    'icon' => 'calendar',
                    'permission' => 'calendar.view',
                    'planned' => false,
                ],
                [
                    'label' => 'Pengumuman Sekolah',
                    'route' => 'announcements.index',
                    'icon' => 'clipboard',
                    'permission' => 'announcements.view',
                    'planned' => false,
                ],
                [
                    'label' => 'Portal Orang Tua',
                    'route' => 'parent.portal',
                    'icon' => 'users',
                    'permission' => 'parent.portal',
                    'planned' => false,
                ],
            ],
        ],
        [
            'group' => 'Laporan & Pengaturan',
            'items' => [
                [
                    'label' => 'Pusat Laporan (PDF/Excel)',
                    'route' => 'reports.center',
                    'icon' => 'clipboard',
                    'permission' => 'reports.view',
                    'planned' => false,
                ],
                [
                    'label' => 'Log Aktivitas & Audit',
                    'route' => 'admin.activity-logs',
                    'icon' => 'history',
                    'permission' => 'reports.view',
                    'planned' => false,
                ],
                [
                    'label' => 'Identitas Sekolah',
                    'route' => 'admin.school-settings',
                    'icon' => 'settings',
                    'permission' => 'settings.manage',
                    'planned' => false,
                ],
            ],
        ],
    ],
];
