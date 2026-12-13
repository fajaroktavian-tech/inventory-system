<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>Rekap Poin Pelanggaran Siswa</title>
    <style>
        body {
            font-family: DejaVu Sans, sans-serif;
            font-size: 11px;
            color: #1f2937;
        }
        .header {
            margin-bottom: 16px;
            border-bottom: 1px solid #d1d5db;
            padding-bottom: 10px;
        }
        .header h2 {
            margin: 0 0 4px 0;
            font-size: 16px;
        }
        .meta {
            font-size: 10px;
            color: #4b5563;
        }
        table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 8px;
        }
        th, td {
            border: 1px solid #d1d5db;
            padding: 6px 8px;
        }
        th {
            background-color: #f3f4f6;
            font-weight: bold;
            text-align: left;
            font-size: 10px;
            text-transform: uppercase;
        }
        .text-center {
            text-align: center;
        }
        .text-right {
            text-align: right;
        }
        .font-bold {
            font-weight: bold;
        }
        .footer {
            margin-top: 14px;
            font-size: 9px;
            color: #6b7280;
            text-align: right;
        }
    </style>
</head>
<body>
    <div class="header">
        <h2>Rekap Poin Pelanggaran Siswa</h2>
        <div class="meta">
            Filter Kelas: <strong>{{ $classLabel }}</strong>
            @if ($search !== '')
                | Pencarian: <strong>"{{ $search }}"</strong>
            @endif
            | Dicetak pada: <strong>{{ $printedAt }}</strong>
        </div>
    </div>

    <table>
        <thead>
            <tr>
                <th class="text-center" style="width: 36px;">No</th>
                <th style="width: 90px;">NIS</th>
                <th>Nama Siswa</th>
                <th style="width: 110px;">Kelas</th>
                <th class="text-center" style="width: 75px;">Kejadian</th>
                <th class="text-center" style="width: 70px;">Total Poin</th>
                <th style="width: 140px;">Status Ambang Batas</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($students as $index => $student)
                <tr>
                    <td class="text-center">{{ $index + 1 }}</td>
                    <td>{{ $student->nis ?? '-' }}</td>
                    <td class="font-bold">{{ $student->name }}</td>
                    <td>{{ $student->class?->name ?? '-' }}</td>
                    <td class="text-center">{{ (int) ($student->verified_violations_count ?? 0) }}x</td>
                    <td class="text-center font-bold">{{ (int) ($student->computed_points ?? 0) }}</td>
                    <td>{{ $student->threshold_label ?? 'Aman' }}</td>
                </tr>
            @empty
                <tr>
                    <td colspan="7" class="text-center">Tidak ada data siswa yang cocok dengan filter.</td>
                </tr>
            @endforelse
        </tbody>
    </table>

    <div class="footer">
        Total siswa tercatat: {{ $students->count() }} orang
    </div>
</body>
</html>