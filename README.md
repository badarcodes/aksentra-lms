# AKSENTRA — Academic Management & Learning Management System

**AKSENTRA** adalah platform manajemen akademik dan Learning Management System (LMS) terintegrasi yang dibangun dengan **Laravel 13**, **Livewire 4**, **Tailwind CSS v4**, dan **MySQL**.

---

## Ringkasan Modul

1. **Fondasi, Autentikasi & RBAC**
   - Login fleksibel menggunakan **Email, Username, atau NIS** (siswa login dengan **NIS** & sandi awal `123456`, dapat mengganti kata sandi mandiri di `/account/password`).
   - Role & Permission (`super-admin`, `academic-admin`, `principal`, `instructor`, `student`, `parent`) terintegrasi dengan middleware dan Laravel `Gate`.
   - 5 Dashboard khusus sesuai peran: **Administrator**, **Kepala Sekolah**, **Guru / Pengajar**, **Siswa**, dan **Orang Tua / Wali**.

2. **Master Data & Manajemen Akademik (10 Modul)**
   - Data Siswa (NIS, NISN, identitas, alamat, kontak, orang tua/wali, serta **pembuatan & pengelolaan akun siswa khusus Super Admin**), Data Guru & Tendik, Kelas & Rombongan Belajar, Mata Pelajaran, Tahun Ajaran & Semester, Kurikulum, Pembagian Siswa ke Kelas, Penempatan Guru pada Mapel & Kelas, Pengelolaan Wali Kelas, dan Riwayat Akademik Siswa.

3. **Learning Management System (LMS)**
   - Kelas online terhubung dengan data akademik, materi terstruktur per **Bab & Pertemuan** (PDF, Word, PowerPoint, Gambar, Video) dengan upload/download berkas privat & tervalidasi, tugas & penilaian guru, forum diskusi, komentar materi/tugas, progres belajar siswa, status materi sudah/belum dipelajari, dan notifikasi real-time di navbar.

4. **Ujian, Kuis, Penilaian & Rapor PDF**
   - Bank soal (Pilihan Ganda & Esai), jadwal & durasi ujian, pengacakan soal & opsi jawaban, halaman pengerjaan ujian siswa dengan **auto-save berkala** dan validasi waktu/kelas ketat, auto-grading pilihan ganda, penilaian manual esai oleh guru, dashboard hasil ujian, pengaturan bobot penilaian (total 100%), pengolahan nilai akhir, serta **cetak & unduh Rapor PDF**.

5. **Absensi, Kalender Akademik, Komunikasi & Portal Orang Tua**
   - Absensi siswa harian, absensi pertemuan mata pelajaran, absensi guru, dan rekap absensi per siswa/kelas/guru/periode.
   - Kalender akademik bulanan interaktif (kegiatan, hari libur, agenda akademik, dan jadwal ujian otomatis) serta Pengumuman Sekolah dengan notifikasi otomatis.
   - **Portal Orang Tua** dengan isolasi akses ketat hanya untuk anak yang terhubung dengan akunnya.

6. **Pusat Laporan (PDF & Excel), Audit Trail & Keamanan Produksi**
   - Pusat Laporan terpadu (Akademik, Absensi, Penilaian, Aktivitas LMS) dengan ekspor **PDF** dan **Excel (`.xls`)**.
   - Log aktivitas pengguna & riwayat perubahan data (`activity_logs`) untuk login, logout, CRUD data penting, dan ekspor laporan.
   - Security headers middleware (`X-Frame-Options`, `X-Content-Type-Options`, `Referrer-Policy`, `Permissions-Policy`) dan indeks performa database.

---

## Instalasi Lokal

```powershell
# 1. Instal dependensi PHP & frontend
composer install
npm install

# 2. Salin konfigurasi lingkungan & sesuaikan MySQL
copy .env.example .env
php artisan key:generate

# 3. Buat database MySQL `aksentra_lms`, lalu jalankan migrasi & seeder
php artisan migrate:fresh --seed

# 4. Build aset Tailwind CSS v4 & Vite
npm run build

# 5. Jalankan server lokal
php artisan serve
```

---

## Akun Uji Bawaan

| Peran | Login (Email / NIS) | Password Awal |
| :--- | :--- | :--- |
| Administrator (Super Admin) | `admin@aksentra.ac.id` | `password` |
| Kepala Sekolah | `kepsek@aksentra.ac.id` | `password` |
| Admin Akademik | `akademik@aksentra.ac.id` | `password` |
| Guru / Pengajar | `dosen@aksentra.ac.id` | `password` |
| Siswa (Nadia Pratama Putri) | `20260001` (NIS) | `123456` |
| Siswa Lainnya | `20260002`, `20260003`, `20250011`, `20250012` | `123456` |
| Orang Tua / Wali | `orangtua@aksentra.ac.id` | `password` |

---

## Pengujian Otomatis

```powershell
php artisan test
```

## Deployment Produksi

Lihat panduan lengkap di [docs/DEPLOYMENT.md](docs/DEPLOYMENT.md) dan gunakan [.env.production.example](.env.production.example) serta [deploy.sh](deploy.sh).
