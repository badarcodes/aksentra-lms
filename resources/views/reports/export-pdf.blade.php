<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>{{ $report['title'] }} — AKSENTRA</title>
    <style>
        body { font-family: DejaVu Sans, sans-serif; font-size: 10px; color: #0f172a; }
        .header { border-bottom: 2px solid #0f172a; padding-bottom: 8px; margin-bottom: 14px; }
        .brand { font-size: 16px; font-weight: bold; }
        .meta { font-size: 9px; color: #475569; margin-top: 2px; }
        h2 { font-size: 13px; margin: 0 0 4px 0; }
        p { font-size: 10px; color: #475569; margin: 0 0 12px 0; }
        table { width: 100%; border-collapse: collapse; }
        th, td { border: 1px solid #cbd5e1; padding: 6px 7px; text-align: left; }
        th { background-color: #0f172a; color: #ffffff; font-size: 9px; text-transform: uppercase; }
        tr:nth-child(even) td { background-color: #f8fafc; }
    </style>
</head>
@php($school = \App\Models\SchoolProfile::current())
<body>
    <div class="header">
        <div class="brand">{{ $school->school_name }} ({{ $school->short_name ?: 'AKSENTRA' }})</div>
        <div class="meta">
            Jenjang {{ $school->level }} @if($school->npsn) &middot; NPSN {{ $school->npsn }} @endif @if($school->fullAddress()) &middot; {{ $school->fullAddress() }} @endif
        </div>
        <div class="meta">Dicetak pada {{ $generatedAt }} oleh {{ $generatedBy }}</div>
    </div>

    <h2>{{ $report['title'] }}</h2>
    <p>{{ $report['subtitle'] }}</p>

    <table>
        <thead>
            <tr>
                @foreach ($report['columns'] as $col)
                    <th>{{ $col }}</th>
                @endforeach
            </tr>
        </thead>
        <tbody>
            @forelse ($report['rows'] as $row)
                <tr>
                    @foreach ($row as $cell)
                        <td>{{ $cell }}</td>
                    @endforeach
                </tr>
            @empty
                <tr><td colspan="{{ count($report['columns']) }}" style="text-align: center;">Tidak ada data untuk filter ini.</td></tr>
            @endforelse
        </tbody>
    </table>
</body>
</html>
