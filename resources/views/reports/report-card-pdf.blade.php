<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>Rapor Siswa — {{ $reportCard->student?->full_name }}</title>
    <style>
        body { font-family: DejaVu Sans, sans-serif; font-size: 11px; color: #0f172a; line-height: 1.45; }
        .header { border-bottom: 2px solid #0f172a; padding-bottom: 10px; margin-bottom: 16px; }
        .brand { font-size: 18px; font-weight: bold; letter-spacing: 0.5px; color: #0f172a; }
        .subtitle { font-size: 10px; color: #475569; }
        .title { text-align: center; font-size: 14px; font-weight: bold; margin: 14px 0; text-transform: uppercase; letter-spacing: 0.5px; }
        table { width: 100%; border-collapse: collapse; margin-bottom: 14px; }
        .meta td { padding: 3px 6px; vertical-align: top; }
        .meta .label { width: 18%; color: #475569; }
        .meta .val { width: 32%; font-weight: bold; }
        .grades th, .grades td { border: 1px solid #cbd5e1; padding: 6px 8px; }
        .grades th { background-color: #f1f5f9; text-align: left; font-size: 10px; text-transform: uppercase; }
        .text-center { text-align: center; }
        .box { border: 1px solid #cbd5e1; padding: 8px 10px; border-radius: 4px; margin-bottom: 12px; }
        .signatures { width: 100%; margin-top: 28px; }
        .signatures td { width: 50%; text-align: center; vertical-align: top; }
        .sign-space { height: 55px; }
    </style>
</head>
@php($school = \App\Models\SchoolProfile::current())
<body>
    <div class="header">
        <div class="brand">{{ $school->school_name }}</div>
        <div class="subtitle">
            Jenjang {{ $school->level }} @if($school->npsn) &middot; NPSN: {{ $school->npsn }} @endif @if($school->accreditation) &middot; Akreditasi {{ $school->accreditation }} @endif
        </div>
        @if ($school->fullAddress() || $school->phone || $school->email)
            <div class="subtitle">
                {{ $school->fullAddress() }}
                @if ($school->phone) &middot; Telp: {{ $school->phone }} @endif
                @if ($school->email) &middot; Email: {{ $school->email }} @endif
            </div>
        @endif
    </div>

    <div class="title">Rapor Hasil Belajar Peserta Didik</div>

    <table class="meta">
        <tr>
            <td class="label">Nama Siswa</td>
            <td class="val">: {{ $reportCard->student?->full_name }}</td>
            <td class="label">Nomor Rapor</td>
            <td class="val">: {{ $reportCard->report_number }}</td>
        </tr>
        <tr>
            <td class="label">NIS / NISN</td>
            <td class="val">: {{ $reportCard->student?->nis }} / {{ $reportCard->student?->nisn }}</td>
            <td class="label">Tahun Ajaran</td>
            <td class="val">: {{ $reportCard->academicYear?->name }}</td>
        </tr>
        <tr>
            <td class="label">Kelas / Rombel</td>
            <td class="val">: {{ $reportCard->classroom?->name }}</td>
            <td class="label">Semester</td>
            <td class="val">: {{ $reportCard->semester?->name }}</td>
        </tr>
    </table>

    <table class="grades">
        <thead>
            <tr>
                <th class="text-center" style="width: 6%;">No</th>
                <th>Mata Pelajaran</th>
                <th class="text-center" style="width: 9%;">KKM</th>
                <th class="text-center" style="width: 10%;">Tugas</th>
                <th class="text-center" style="width: 10%;">Kuis</th>
                <th class="text-center" style="width: 10%;">UTS</th>
                <th class="text-center" style="width: 10%;">UAS</th>
                <th class="text-center" style="width: 12%;">Nilai Akhir</th>
                <th class="text-center" style="width: 10%;">Predikat</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($grades as $i => $g)
                <tr>
                    <td class="text-center">{{ $i + 1 }}</td>
                    <td>{{ $g->subject?->name }}</td>
                    <td class="text-center">{{ $g->subject?->minimum_passing_score ?? 75 }}</td>
                    <td class="text-center">{{ number_format((float)$g->assignment_score, 1) }}</td>
                    <td class="text-center">{{ number_format((float)$g->quiz_score, 1) }}</td>
                    <td class="text-center">{{ number_format((float)$g->midterm_score, 1) }}</td>
                    <td class="text-center">{{ number_format((float)$g->final_exam_score, 1) }}</td>
                    <td class="text-center"><strong>{{ number_format((float)$g->final_score, 2) }}</strong></td>
                    <td class="text-center">{{ $g->predicate }}</td>
                </tr>
            @empty
                <tr><td colspan="9" class="text-center">Belum ada nilai akhir mata pelajaran.</td></tr>
            @endforelse
            <tr>
                <td colspan="7" style="text-align: right; font-weight: bold;">Rata-rata Nilai Keseluruhan</td>
                <td class="text-center"><strong>{{ number_format((float)$reportCard->average_score, 2) }}</strong></td>
                <td class="text-center">{{ $reportCard->rank_in_class ? 'Peringkat #'.$reportCard->rank_in_class : '—' }}</td>
            </tr>
        </tbody>
    </table>

    <table class="grades" style="width: 55%;">
        <thead>
            <tr>
                <th colspan="2">Rekapitulasi Kehadiran &amp; Sikap</th>
            </tr>
        </thead>
        <tbody>
            <tr><td>Sakit</td><td class="text-center">{{ $reportCard->sick_days }} hari</td></tr>
            <tr><td>Izin</td><td class="text-center">{{ $reportCard->permission_days }} hari</td></tr>
            <tr><td>Tanpa Keterangan</td><td class="text-center">{{ $reportCard->absent_days }} hari</td></tr>
            <tr><td>Predikat Sikap</td><td class="text-center"><strong>{{ $reportCard->conduct_grade }}</strong></td></tr>
        </tbody>
    </table>

    <div class="box">
        <strong>Catatan Wali Kelas:</strong><br>
        {{ $reportCard->homeroom_notes ?: 'Terus tingkatkan semangat belajar dan kedisiplinan.' }}
    </div>

    <table class="signatures">
        <tr>
            <td>
                Mengetahui,<br>Orang Tua / Wali
                <div class="sign-space"></div>
                ( _________________________ )
            </td>
            <td>
                Mengetahui,<br>Kepala Sekolah
                <div class="sign-space"></div>
                <strong>{{ $school->principal_name ?: 'Kepala Sekolah' }}</strong>
                @if ($school->principal_nip) <br><span style="font-size: 9px;">NIP. {{ $school->principal_nip }}</span> @endif
            </td>
            <td>
                Diterbitkan pada {{ $reportCard->issued_at?->format('d M Y') ?? date('d M Y') }}<br>Wali Kelas
                <div class="sign-space"></div>
                <strong>{{ $homeroom?->teacher?->full_name ?? 'Wali Kelas' }}</strong>
            </td>
        </tr>
    </table>
</body>
</html>
