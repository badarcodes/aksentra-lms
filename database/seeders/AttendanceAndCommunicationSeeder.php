<?php

namespace Database\Seeders;

use App\Models\AcademicEvent;
use App\Models\AcademicYear;
use App\Models\Announcement;
use App\Models\Classroom;
use App\Models\LmsNotification;
use App\Models\Semester;
use App\Models\Staff;
use App\Models\Student;
use App\Models\StudentAttendance;
use App\Models\Subject;
use App\Models\TeacherAttendance;
use App\Models\User;
use Illuminate\Database\Seeder;

class AttendanceAndCommunicationSeeder extends Seeder
{
    public function run(): void
    {
        $admin = User::query()->where('email', 'admin@aksentra.ac.id')->first();
        $parentUser = User::query()->where('email', 'orangtua@aksentra.ac.id')->first();
        $studentUser = User::query()->where('email', 'mahasiswa@aksentra.ac.id')->first();
        $activeYear = AcademicYear::query()->where('is_active', true)->first();
        $activeSemester = Semester::query()->where('is_active', true)->first();
        $classX1 = Classroom::query()->where('code', 'X-A-26')->first();
        $math = Subject::query()->where('code', 'MTK-10')->first();

        if (! $admin || ! $activeYear || ! $activeSemester || ! $classX1) {
            return;
        }

        // 1. Hubungkan akun Orang Tua dengan Nadia Pratama Putri (strict parent-child mapping)
        $nadia = Student::query()->where('nis', '20260001')->first();
        if ($parentUser && $nadia) {
            $parentUser->children()->syncWithoutDetaching([
                $nadia->id => ['relationship' => 'ayah'],
            ]);
        }

        // 2. Absensi Siswa Harian & Pertemuan Mapel
        $x1Students = Student::query()->whereIn('nis', ['20260001', '20260002'])->get();
        foreach ($x1Students as $idx => $student) {
            StudentAttendance::query()->updateOrCreate(
                [
                    'student_id' => $student->id,
                    'classroom_id' => $classX1->id,
                    'attendance_type' => 'daily',
                    'attendance_date' => now()->toDateString(),
                ],
                [
                    'academic_year_id' => $activeYear->id,
                    'semester_id' => $activeSemester->id,
                    'status' => $idx === 0 ? 'hadir' : 'izin',
                    'notes' => $idx === 0 ? 'Hadir tepat waktu' : 'Izin keperluan keluarga',
                    'recorded_by' => $admin->id,
                ]
            );

            if ($math) {
                StudentAttendance::query()->updateOrCreate(
                    [
                        'student_id' => $student->id,
                        'classroom_id' => $classX1->id,
                        'attendance_type' => 'subject',
                        'subject_id' => $math->id,
                        'meeting_number' => 1,
                        'attendance_date' => now()->subDay()->toDateString(),
                    ],
                    [
                        'academic_year_id' => $activeYear->id,
                        'semester_id' => $activeSemester->id,
                        'status' => 'hadir',
                        'notes' => 'Mengikuti pertemuan 1 Matematika',
                        'recorded_by' => $admin->id,
                    ]
                );
            }
        }

        // 3. Absensi Guru
        $teachers = Staff::query()->where('staff_type', 'guru')->get();
        foreach ($teachers as $idx => $teacher) {
            TeacherAttendance::query()->updateOrCreate(
                [
                    'staff_id' => $teacher->id,
                    'attendance_date' => now()->toDateString(),
                ],
                [
                    'academic_year_id' => $activeYear->id,
                    'semester_id' => $activeSemester->id,
                    'check_in_time' => '07:15:00',
                    'check_out_time' => '15:30:00',
                    'status' => $idx === 3 ? 'sakit' : 'hadir',
                    'notes' => $idx === 3 ? 'Surat keterangan dokter' : 'Hadir mengajar',
                    'recorded_by' => $admin->id,
                ]
            );
        }

        // 4. Kalender Akademik (Ujian, Kegiatan, Hari Libur)
        $events = [
            [
                'title' => 'Pelaksanaan Ujian Tengah Semester (UTS) Ganjil',
                'category' => 'ujian',
                'start_date' => now()->addDays(5)->toDateString(),
                'end_date' => now()->addDays(9)->toDateString(),
                'location' => 'Seluruh Ruang Kelas & LMS AKSENTRA',
                'description' => 'Jadwal UTS berbasis sistem ujian AKSENTRA untuk seluruh tingkat.',
                'is_holiday' => false,
            ],
            [
                'title' => 'Rapat Orang Tua & Pembagian Progres Tengah Semester',
                'category' => 'kegiatan',
                'start_date' => now()->addDays(12)->toDateString(),
                'end_date' => now()->addDays(12)->toDateString(),
                'location' => 'Aula Utama AKSENTRA',
                'description' => 'Pertemuan wali kelas dan orang tua untuk evaluasi perkembangan belajar siswa.',
                'is_holiday' => false,
            ],
            [
                'title' => 'Hari Libur Nasional & Cuti Bersama',
                'category' => 'libur',
                'start_date' => now()->addDays(2)->toDateString(),
                'end_date' => now()->addDays(2)->toDateString(),
                'location' => null,
                'description' => 'Kegiatan belajar mengajar diliburkan.',
                'is_holiday' => true,
            ],
        ];

        foreach ($events as $ev) {
            AcademicEvent::query()->updateOrCreate(
                ['title' => $ev['title'], 'academic_year_id' => $activeYear->id],
                array_merge($ev, [
                    'semester_id' => $activeSemester->id,
                    'created_by' => $admin->id,
                    'is_published' => true,
                ])
            );
        }

        // 5. Pengumuman Sekolah
        $announcements = [
            [
                'title' => 'Jadwal Persiapan UTS Semester Ganjil 2026/2027',
                'content' => 'Diberitahukan kepada seluruh siswa, guru, dan orang tua bahwa pelaksanaan UTS akan dimulai minggu depan melalui modul Ujian AKSENTRA. Pastikan seluruh tugas LMS telah diselesaikan tepat waktu.',
                'category' => 'ujian',
                'target_audience' => 'semua',
                'is_pinned' => true,
                'published_at' => now()->subHours(6),
            ],
            [
                'title' => 'Undangan Pertemuan Orang Tua / Wali Siswa Kelas X & XI',
                'content' => 'Orang tua dapat memantau kehadiran, nilai, dan rapor sementara putra-putri melalui Portal Orang Tua AKSENTRA sebelum pertemuan tatap muka di aula sekolah.',
                'category' => 'akademik',
                'target_audience' => 'orang_tua',
                'is_pinned' => false,
                'published_at' => now()->subHours(3),
            ],
        ];

        foreach ($announcements as $ann) {
            Announcement::query()->updateOrCreate(
                ['title' => $ann['title']],
                array_merge($ann, [
                    'created_by' => $admin->id,
                    'academic_year_id' => $activeYear->id,
                ])
            );
        }

        // Notifikasi informasi akademik untuk orang tua & siswa
        foreach (array_filter([$parentUser, $studentUser]) as $recipient) {
            LmsNotification::query()->firstOrCreate([
                'user_id' => $recipient->id,
                'type' => 'announcement',
                'title' => 'Pengumuman: Jadwal Persiapan UTS Semester Ganjil 2026/2027',
                'message' => 'Cek jadwal UTS dan agenda kegiatan pada Kalender Akademik AKSENTRA.',
                'action_url' => '/announcements',
            ]);
        }
    }
}
