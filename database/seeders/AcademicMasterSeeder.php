<?php

namespace Database\Seeders;

use App\Models\AcademicYear;
use App\Models\Classroom;
use App\Models\Curriculum;
use App\Models\HomeroomAssignment;
use App\Models\Semester;
use App\Models\Staff;
use App\Models\Student;
use App\Models\StudentAcademicHistory;
use App\Models\StudentClassEnrollment;
use App\Models\Subject;
use App\Models\TeachingAssignment;
use Illuminate\Database\Seeder;

class AcademicMasterSeeder extends Seeder
{
    public function run(): void
    {
        // 1. Tahun Ajaran & Semester
        $yearPrev = AcademicYear::query()->updateOrCreate(
            ['code' => 'TA-2025-2026'],
            [
                'name' => '2025/2026',
                'start_date' => '2025-07-14',
                'end_date' => '2026-06-20',
                'is_active' => false,
                'description' => 'Tahun ajaran sebelumnya.',
            ]
        );

        $yearActive = AcademicYear::query()->updateOrCreate(
            ['code' => 'TA-2026-2027'],
            [
                'name' => '2026/2027',
                'start_date' => '2026-07-13',
                'end_date' => '2027-06-19',
                'is_active' => true,
                'description' => 'Tahun ajaran aktif berjalan.',
            ]
        );

        $semPrevGenap = Semester::query()->updateOrCreate(
            ['academic_year_id' => $yearPrev->id, 'type' => 'genap'],
            [
                'name' => 'Semester Genap 2025/2026',
                'start_date' => '2026-01-05',
                'end_date' => '2026-06-20',
                'is_active' => false,
            ]
        );

        $semActiveGanjil = Semester::query()->updateOrCreate(
            ['academic_year_id' => $yearActive->id, 'type' => 'ganjil'],
            [
                'name' => 'Semester Ganjil 2026/2027',
                'start_date' => '2026-07-13',
                'end_date' => '2026-12-19',
                'is_active' => true,
            ]
        );

        Semester::query()->updateOrCreate(
            ['academic_year_id' => $yearActive->id, 'type' => 'genap'],
            [
                'name' => 'Semester Genap 2026/2027',
                'start_date' => '2027-01-04',
                'end_date' => '2027-06-19',
                'is_active' => false,
            ]
        );

        // 2. Kurikulum
        $kurMerdeka = Curriculum::query()->updateOrCreate(
            ['code' => 'KM-2024'],
            [
                'name' => 'Kurikulum Merdeka',
                'implementation_year' => 2024,
                'description' => 'Kurikulum nasional berbasis proyek dan penguatan profil pelajar.',
                'is_active' => true,
            ]
        );

        $kurK13 = Curriculum::query()->updateOrCreate(
            ['code' => 'K13-REV'],
            [
                'name' => 'Kurikulum 2013 Revisi',
                'implementation_year' => 2018,
                'description' => 'Kurikulum transisi untuk tingkat lanjutan.',
                'is_active' => false,
            ]
        );

        // 3. Mata Pelajaran
        $subjectsData = [
            ['code' => 'MTK-10', 'name' => 'Matematika', 'category' => 'Wajib', 'grade_level' => 'X', 'minimum_passing_score' => 75, 'hours_per_week' => 4],
            ['code' => 'BIN-10', 'name' => 'Bahasa Indonesia', 'category' => 'Wajib', 'grade_level' => 'X', 'minimum_passing_score' => 75, 'hours_per_week' => 4],
            ['code' => 'BIG-10', 'name' => 'Bahasa Inggris', 'category' => 'Wajib', 'grade_level' => 'X', 'minimum_passing_score' => 75, 'hours_per_week' => 3],
            ['code' => 'INF-10', 'name' => 'Informatika', 'category' => 'Peminatan', 'grade_level' => 'X', 'minimum_passing_score' => 78, 'hours_per_week' => 3],
            ['code' => 'FIS-11', 'name' => 'Fisika', 'category' => 'Peminatan', 'grade_level' => 'XI', 'minimum_passing_score' => 75, 'hours_per_week' => 4],
            ['code' => 'EKO-11', 'name' => 'Ekonomi', 'category' => 'Peminatan', 'grade_level' => 'XI', 'minimum_passing_score' => 75, 'hours_per_week' => 3],
        ];

        $subjects = [];
        foreach ($subjectsData as $item) {
            $subjects[$item['code']] = Subject::query()->updateOrCreate(
                ['code' => $item['code']],
                array_merge($item, ['is_active' => true])
            );
        }

        // Hubungkan mata pelajaran ke kurikulum
        $kurMerdeka->subjects()->syncWithoutDetaching([
            $subjects['MTK-10']->id => ['grade_level' => 'X', 'hours_per_week' => 4],
            $subjects['BIN-10']->id => ['grade_level' => 'X', 'hours_per_week' => 4],
            $subjects['BIG-10']->id => ['grade_level' => 'X', 'hours_per_week' => 3],
            $subjects['INF-10']->id => ['grade_level' => 'X', 'hours_per_week' => 3],
            $subjects['FIS-11']->id => ['grade_level' => 'XI', 'hours_per_week' => 4],
        ]);
        $kurK13->subjects()->syncWithoutDetaching([
            $subjects['EKO-11']->id => ['grade_level' => 'XI', 'hours_per_week' => 3],
        ]);

        // 4. Guru & Tenaga Kependidikan
        $staffData = [
            [
                'employee_number' => '198405122010011001',
                'nuptk' => '4844762663200012',
                'full_name' => 'Dr. Hendra Wijaya, M.Pd',
                'gender' => 'L',
                'birth_place' => 'Bandung',
                'birth_date' => '1984-05-12',
                'staff_type' => 'guru',
                'position' => 'Guru Matematika',
                'specialization' => 'Matematika',
                'last_education' => 'S3 Pendidikan Matematika',
                'employment_status' => 'pns',
                'phone' => '081234560001',
                'email' => 'hendra.wijaya@aksentra.ac.id',
                'address' => 'Jl. Merdeka No. 14, Bandung',
                'join_date' => '2010-07-01',
            ],
            [
                'employee_number' => '198811232014022003',
                'nuptk' => '5455766667210023',
                'full_name' => 'Siti Rahmawati, S.Pd., M.Hum',
                'gender' => 'P',
                'birth_place' => 'Yogyakarta',
                'birth_date' => '1988-11-23',
                'staff_type' => 'guru',
                'position' => 'Guru Bahasa Indonesia',
                'specialization' => 'Bahasa Indonesia',
                'last_education' => 'S2 Linguistik',
                'employment_status' => 'pns',
                'phone' => '081234560002',
                'email' => 'siti.rahmawati@aksentra.ac.id',
                'address' => 'Jl. Kaliurang Km 6, Sleman',
                'join_date' => '2014-07-15',
            ],
            [
                'employee_number' => '199103082018011007',
                'nuptk' => '6640769670110045',
                'full_name' => 'Budi Santoso, S.Kom., Gr',
                'gender' => 'L',
                'birth_place' => 'Surabaya',
                'birth_date' => '1991-03-08',
                'staff_type' => 'guru',
                'position' => 'Guru Informatika',
                'specialization' => 'Informatika',
                'last_education' => 'S1 Teknik Informatika',
                'employment_status' => 'pppk',
                'phone' => '081234560003',
                'email' => 'budi.santoso@aksentra.ac.id',
                'address' => 'Jl. Ahmad Yani No. 88, Surabaya',
                'join_date' => '2018-01-10',
            ],
            [
                'employee_number' => '198907192015032004',
                'nuptk' => '7051767668210061',
                'full_name' => 'Dewi Lestari, S.Si., M.Pd',
                'gender' => 'P',
                'birth_place' => 'Semarang',
                'birth_date' => '1989-07-19',
                'staff_type' => 'guru',
                'position' => 'Guru Fisika',
                'specialization' => 'Fisika',
                'last_education' => 'S2 Pendidikan Fisika',
                'employment_status' => 'tetap',
                'phone' => '081234560004',
                'email' => 'dewi.lestari@aksentra.ac.id',
                'address' => 'Jl. Pandanaran No. 25, Semarang',
                'join_date' => '2015-08-01',
            ],
            [
                'employee_number' => 'TDK-2019-001',
                'nuptk' => null,
                'full_name' => 'Rizky Pratama, S.E',
                'gender' => 'L',
                'birth_place' => 'Jakarta',
                'birth_date' => '1993-09-14',
                'staff_type' => 'tendik',
                'position' => 'Staf Tata Usaha Akademik',
                'specialization' => 'Administrasi Pendidikan',
                'last_education' => 'S1 Manajemen',
                'employment_status' => 'tetap',
                'phone' => '081234560005',
                'email' => 'rizky.pratama@aksentra.ac.id',
                'address' => 'Jl. Kebon Jeruk No. 9, Jakarta',
                'join_date' => '2019-02-01',
            ],
        ];

        $staff = [];
        foreach ($staffData as $item) {
            $staff[$item['employee_number']] = Staff::query()->updateOrCreate(
                ['employee_number' => $item['employee_number']],
                array_merge($item, ['is_active' => true])
            );
        }

        // 5. Kelas & Rombongan Belajar
        $classX1 = Classroom::query()->updateOrCreate(
            ['academic_year_id' => $yearActive->id, 'code' => 'X-A-26'],
            [
                'curriculum_id' => $kurMerdeka->id,
                'name' => 'X IPA 1',
                'grade_level' => 'X',
                'major' => 'IPA',
                'room_name' => 'Ruang 101',
                'capacity' => 36,
                'is_active' => true,
            ]
        );

        $classX2 = Classroom::query()->updateOrCreate(
            ['academic_year_id' => $yearActive->id, 'code' => 'X-B-26'],
            [
                'curriculum_id' => $kurMerdeka->id,
                'name' => 'X IPA 2',
                'grade_level' => 'X',
                'major' => 'IPA',
                'room_name' => 'Ruang 102',
                'capacity' => 36,
                'is_active' => true,
            ]
        );

        $classXI1 = Classroom::query()->updateOrCreate(
            ['academic_year_id' => $yearActive->id, 'code' => 'XI-A-26'],
            [
                'curriculum_id' => $kurMerdeka->id,
                'name' => 'XI IPA 1',
                'grade_level' => 'XI',
                'major' => 'IPA',
                'room_name' => 'Ruang 201',
                'capacity' => 34,
                'is_active' => true,
            ]
        );

        // 6. Data Siswa (lengkap dengan informasi orang tua)
        $studentsData = [
            [
                'nis' => '20260001',
                'nisn' => '0098123401',
                'full_name' => 'Nadia Pratama Putri',
                'gender' => 'P',
                'birth_place' => 'Bandung',
                'birth_date' => '2010-04-15',
                'religion' => 'Islam',
                'address' => 'Jl. Cihampelas No. 45',
                'city' => 'Bandung',
                'postal_code' => '40131',
                'phone' => '085700010001',
                'email' => 'nadia.pratama@student.aksentra.ac.id',
                'admission_year' => 2026,
                'status' => 'aktif',
                'father_name' => 'Agus Pratama',
                'father_occupation' => 'Pegawai Swasta',
                'father_phone' => '081300010001',
                'mother_name' => 'Ratna Sari',
                'mother_occupation' => 'Wiraswasta',
                'mother_phone' => '081300010002',
                'parent_address' => 'Jl. Cihampelas No. 45, Bandung',
            ],
            [
                'nis' => '20260002',
                'nisn' => '0098123402',
                'full_name' => 'Fajar Nugroho',
                'gender' => 'L',
                'birth_place' => 'Bekasi',
                'birth_date' => '2010-08-21',
                'religion' => 'Islam',
                'address' => 'Perum Harapan Indah Blok C2',
                'city' => 'Bekasi',
                'postal_code' => '17131',
                'phone' => '085700010002',
                'email' => 'fajar.nugroho@student.aksentra.ac.id',
                'admission_year' => 2026,
                'status' => 'aktif',
                'father_name' => 'Slamet Nugroho',
                'father_occupation' => 'PNS',
                'father_phone' => '081300010003',
                'mother_name' => 'Endang Susilowati',
                'mother_occupation' => 'Ibu Rumah Tangga',
                'mother_phone' => '081300010004',
                'parent_address' => 'Perum Harapan Indah Blok C2, Bekasi',
            ],
            [
                'nis' => '20260003',
                'nisn' => '0098123403',
                'full_name' => 'Aulia Rahman Hakim',
                'gender' => 'L',
                'birth_place' => 'Bogor',
                'birth_date' => '2010-02-11',
                'religion' => 'Islam',
                'address' => 'Jl. Pajajaran No. 102',
                'city' => 'Bogor',
                'postal_code' => '16143',
                'phone' => '085700010003',
                'email' => 'aulia.hakim@student.aksentra.ac.id',
                'admission_year' => 2026,
                'status' => 'aktif',
                'father_name' => 'Lukman Hakim',
                'father_occupation' => 'Dokter',
                'father_phone' => '081300010005',
                'mother_name' => 'Nita Wulandari',
                'mother_occupation' => 'Apoteker',
                'mother_phone' => '081300010006',
                'parent_address' => 'Jl. Pajajaran No. 102, Bogor',
            ],
            [
                'nis' => '20250011',
                'nisn' => '0089123411',
                'full_name' => 'Clara Anastasia',
                'gender' => 'P',
                'birth_place' => 'Jakarta',
                'birth_date' => '2009-11-05',
                'religion' => 'Katolik',
                'address' => 'Jl. Kemang Selatan No. 18',
                'city' => 'Jakarta Selatan',
                'postal_code' => '12560',
                'phone' => '085700010004',
                'email' => 'clara.anastasia@student.aksentra.ac.id',
                'admission_year' => 2025,
                'status' => 'aktif',
                'father_name' => 'Yohanes Gunawan',
                'father_occupation' => 'Arsitek',
                'father_phone' => '081300010007',
                'mother_name' => 'Maria Kristina',
                'mother_occupation' => 'Dosen',
                'mother_phone' => '081300010008',
                'parent_address' => 'Jl. Kemang Selatan No. 18, Jakarta Selatan',
            ],
            [
                'nis' => '20250012',
                'nisn' => '0089123412',
                'full_name' => 'Dimas Aditya Saputra',
                'gender' => 'L',
                'birth_place' => 'Depok',
                'birth_date' => '2009-06-30',
                'religion' => 'Islam',
                'address' => 'Jl. Margonda Raya No. 77',
                'city' => 'Depok',
                'postal_code' => '16424',
                'phone' => '085700010005',
                'email' => 'dimas.saputra@student.aksentra.ac.id',
                'admission_year' => 2025,
                'status' => 'aktif',
                'father_name' => 'Bambang Saputra',
                'father_occupation' => 'Wiraswasta',
                'father_phone' => '081300010009',
                'mother_name' => 'Suryani',
                'mother_occupation' => 'Guru',
                'mother_phone' => '081300010010',
                'parent_address' => 'Jl. Margonda Raya No. 77, Depok',
            ],
        ];

        $students = [];
        foreach ($studentsData as $item) {
            $students[$item['nis']] = Student::query()->updateOrCreate(
                ['nis' => $item['nis']],
                $item
            );
        }

        // 7. Pembagian Siswa ke Kelas
        $enrollmentPairs = [
            [$students['20260001'], $classX1],
            [$students['20260002'], $classX1],
            [$students['20260003'], $classX2],
            [$students['20250011'], $classXI1],
            [$students['20250012'], $classXI1],
        ];

        foreach ($enrollmentPairs as [$student, $classroom]) {
            StudentClassEnrollment::query()->updateOrCreate(
                [
                    'student_id' => $student->id,
                    'academic_year_id' => $yearActive->id,
                    'semester_id' => $semActiveGanjil->id,
                ],
                [
                    'classroom_id' => $classroom->id,
                    'enrolled_at' => '2026-07-13',
                    'status' => 'aktif',
                    'notes' => 'Penempatan awal semester ganjil.',
                ]
            );
        }

        // 8. Penempatan Guru pada Mata Pelajaran & Kelas
        $teachingData = [
            [$staff['198405122010011001'], $subjects['MTK-10'], $classX1, 4],
            [$staff['198811232014022003'], $subjects['BIN-10'], $classX1, 4],
            [$staff['199103082018011007'], $subjects['INF-10'], $classX2, 3],
            [$staff['198907192015032004'], $subjects['FIS-11'], $classXI1, 4],
        ];

        foreach ($teachingData as [$teacher, $subject, $classroom, $hours]) {
            TeachingAssignment::query()->updateOrCreate(
                [
                    'subject_id' => $subject->id,
                    'classroom_id' => $classroom->id,
                    'academic_year_id' => $yearActive->id,
                    'semester_id' => $semActiveGanjil->id,
                ],
                [
                    'staff_id' => $teacher->id,
                    'curriculum_id' => $kurMerdeka->id,
                    'hours_per_week' => $hours,
                    'is_active' => true,
                    'notes' => 'Penugasan mengajar reguler.',
                ]
            );
        }

        // 9. Pengelolaan Wali Kelas
        $homeroomData = [
            [$classX1, $staff['198405122010011001']],
            [$classX2, $staff['199103082018011007']],
            [$classXI1, $staff['198907192015032004']],
        ];

        foreach ($homeroomData as [$classroom, $teacher]) {
            HomeroomAssignment::query()->updateOrCreate(
                [
                    'classroom_id' => $classroom->id,
                    'academic_year_id' => $yearActive->id,
                    'semester_id' => $semActiveGanjil->id,
                ],
                [
                    'staff_id' => $teacher->id,
                    'assigned_at' => '2026-07-13',
                    'is_active' => true,
                    'notes' => 'SK Penunjukan Wali Kelas TA 2026/2027.',
                ]
            );
        }

        // 10. Riwayat Akademik Siswa
        StudentAcademicHistory::query()->updateOrCreate(
            [
                'student_id' => $students['20250011']->id,
                'academic_year_id' => $yearPrev->id,
                'semester_id' => $semPrevGenap->id,
            ],
            [
                'classroom_id' => $classX1->id,
                'status' => 'naik_kelas',
                'average_score' => 91.40,
                'attendance_rate' => 98.50,
                'rank_in_class' => 1,
                'homeroom_notes' => 'Prestasi akademik sangat baik dan aktif dalam kegiatan kelas.',
                'recorded_at' => '2026-06-18',
            ]
        );

        StudentAcademicHistory::query()->updateOrCreate(
            [
                'student_id' => $students['20250012']->id,
                'academic_year_id' => $yearPrev->id,
                'semester_id' => $semPrevGenap->id,
            ],
            [
                'classroom_id' => $classX1->id,
                'status' => 'naik_kelas',
                'average_score' => 84.75,
                'attendance_rate' => 95.00,
                'rank_in_class' => 5,
                'homeroom_notes' => 'Menunjukkan peningkatan konsisten pada mata pelajaran eksakta.',
                'recorded_at' => '2026-06-18',
            ]
        );

        StudentAcademicHistory::query()->updateOrCreate(
            [
                'student_id' => $students['20260001']->id,
                'academic_year_id' => $yearActive->id,
                'semester_id' => $semActiveGanjil->id,
            ],
            [
                'classroom_id' => $classX1->id,
                'status' => 'aktif',
                'average_score' => 88.20,
                'attendance_rate' => 99.00,
                'rank_in_class' => 2,
                'homeroom_notes' => 'Siswa baru beradaptasi dengan sangat baik.',
                'recorded_at' => '2026-10-15',
            ]
        );
    }
}
