<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>Riwayat Pelanggaran Siswa - {{ $student->name }}</title>
    <style>
        body {
            font-family: DejaVu Sans, sans-serif;
            font-size: 11px;
            color: #1f2937;
            line-height: 1.4;
        }
        .header {
            margin-bottom: 14px;
            border-bottom: 2px solid #374151;
            padding-bottom: 8px;
        }
        .header-table {
            width: 100%;
            border-collapse: collapse;
        }
        .header-table td {
            vertical-align: middle;
            border: none;
            padding: 0;
        }
        .logo-cell {
            width: 64px;
            padding-right: 12px !important;
        }
        .logo-img {
            width: 56px;
            height: 56px;
            object-fit: contain;
        }
        .header h2 {
            margin: 0 0 2px 0;
            font-size: 15px;
        }
        .school-name {
            font-size: 10.5px;
            font-weight: bold;
            color: #111827;
            margin-bottom: 2px;
        }
        .meta {
            font-size: 9.5px;
            color: #4b5563;
        }
        .summary-table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 12px;
        }
        .summary-table > tbody > tr > td {
            border: 1px solid #d1d5db;
            padding: 8px 10px;
            vertical-align: top;
        }
        .identity-cell {
            width: 40%;
        }
        .points-cell {
            width: 22%;
        }
        .threshold-cell {
            width: 38%;
        }
        .student-flex-table {
            width: 100%;
            border-collapse: collapse;
        }
        .student-flex-table td {
            border: none;
            padding: 0;
            vertical-align: top;
        }
        .photo-cell {
            width: 78px;
            padding-right: 12px !important;
        }
        .student-photo {
            width: 72px;
            height: 90px;
            border-radius: 4px;
            border: 1px solid #d1d5db;
            display: block;
        }
        photo-placeholder {
            width: 72px;
            height: 90px;
            border-radius: 4px;
            border: 1px solid #d1d5db;
            background-color: #f3f4f6;
            color: #4b5563;
            font-size: 16px;
            font-weight: bold;
            text-align: center;
            line-height: 90px;
        }
        .evidence-photo {
            margin-top: 6px;
            width: 112px;
            height: 84px;
            border-radius: 4px;
            border: 1px solid #d1d5db;
            display: block;
        }
        .label-muted {
            font-size: 9px;
            text-transform: uppercase;
            color: #6b7280;
            font-weight: bold;
            margin-bottom: 3px;
        }
        .value-lg {
            font-size: 15px;
            font-weight: bold;
            color: #111827;
        }
        .breakdown-box {
            background-color: #f9fafb;
            border: 1px solid #e5e7eb;
            padding: 7px 10px;
            margin-bottom: 12px;
            font-size: 10px;
        }
        .data-table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 6px;
        }
        .data-table th, .data-table td {
            border: 1px solid #d1d5db;
            padding: 6px 8px;
        }
        .data-table th {
            background-color: #f3f4f6;
            font-weight: bold;
            text-align: left;
            font-size: 9.5px;
            text-transform: uppercase;
        }
        .text-center {
            text-align: center;
        }
        .font-bold {
            font-weight: bold;
        }
        .text-muted {
            color: #6b7280;
            font-size: 10px;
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
        <table class="header-table">
            <tr>
                @if ($logoBase64)
                    <td class="logo-cell">
                        <img src="{{ $logoBase64 }}" alt="Logo SMKN 7 Baleendah" class="logo-img">
                    </td>
                @endif
                <td>
                    <div class="school-name">SMKN 7 BALEENDAH</div>
                    <h2>Laporan Riwayat Pelanggaran Siswa</h2>
                    <div class="meta">
                        Dicetak pada: <strong>{{ $printedAt }}</strong>
                        @if ($hasActiveFilters)
                            | <em>Mengikuti filter riwayat yang sedang aktif</em>
                        @endif
                    </div>
                </td>
            </tr>
        </table>
    </div>

    <table class="summary-table">
        <tbody>
            <tr>
                <td class="identity-cell">
                    <div class="label-muted">Identitas Siswa</div>
                    <table class="student-flex-table">
                        <tr>
                            <td class="photo-cell">
                                @if ($studentPhotoBase64)
                                    <img src="{{ $studentPhotoBase64 }}" alt="Foto {{ $student->name }}" class="student-photo">
                                @else
                                    <div class="photo-placeholder">{{ $student->initials() }}</div>
                                @endif
                            </td>
                            <td>
                                <div style="font-size: 12.5px; font-weight: bold;">{{ $student->name }}</div>
                                <div class="text-muted">
                                    NIS: {{ $student->nis ?? '-' }}<br>
                                    Kelas: {{ $student->class?->name ?? '-' }}
                                </div>
                            </td>
                        </tr>
                    </table>
                </td>
                <td class="points-cell">
                    <div class="label-muted">Total Poin Akumulatif</div>
                    <div class="value-lg">{{ $totalPoints }} Poin</div>
                    <div class="text-muted">Akumulasi kejadian terverifikasi</div>
                </td>
                <td class="threshold-cell">
                    <div class="label-muted">Status Ambang Batas</div>
                    <div style="font-size: 12px; font-weight: bold;">
                        {{ $threshold?->level_label ?? ($totalPoints > 0 ? 'Melewati Batas' : 'Aman') }}
                    </div>
                    <div class="text-muted">
                        {{ $threshold?->recommended_action ?? 'Belum ada tindak lanjut khusus.' }}
                    </div>
                </td>
            </tr>
        </tbody>
    </table>

    <div class="breakdown-box">
        <strong>Rincian Poin Terverifikasi:</strong>
        Terlambat (PLG-01): <strong>{{ $breakdown['late']['count'] }}x (+{{ $breakdown['late']['points'] }} poin)</strong> &nbsp;|&nbsp;
        Alpa (PLG-03): <strong>{{ $breakdown['alpha']['count'] }}x (+{{ $breakdown['alpha']['points'] }} poin)</strong> &nbsp;|&nbsp;
        Lainnya: <strong>{{ $breakdown['other']['count'] }}x (+{{ $breakdown['other']['points'] }} poin)</strong>
    </div>

    <table class="data-table">
        <thead>
            <tr>
                <th class="text-center" style="width: 30px;">No</th>
                <th style="width: 95px;">Tanggal</th>
                <th style="width: 145px;">Jenis Pelanggaran</th>
                <th>Catatan &amp; Bukti</th>
                <th class="text-center" style="width: 50px;">Poin</th>
                <th class="text-center" style="width: 70px;">Status</th>
                <th style="width: 95px;">Pencatat</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($violations as $index => $v)
                <tr>
                    <td class="text-center">{{ $index + 1 }}</td>
                    <td>{{ $v->occurred_at?->format('d/m/Y H:i') ?? '-' }}</td>
                    <td class="font-bold">{{ $v->violationType?->name ?? '-' }}</td>
                    <td>
                        <div>{{ $v->notes ?? '-' }}</div>
                        @if (! empty($v->evidence_photo_base64))
                            <img src="{{ $v->evidence_photo_base64 }}" alt="Foto Bukti" class="evidence-photo">
                        @endif
                    </td>
                    <td class="text-center font-bold">+{{ $v->points_awarded }}</td>
                    <td class="text-center">{{ strtoupper((string) $v->status) }}</td>
                    <td>{{ $v->recorder?->name ?? '-' }}</td>
                </tr>
            @empty
                <tr>
                    <td colspan="7" class="text-center">Tidak ada catatan pelanggaran pada riwayat ini.</td>
                </tr>
            @endforelse
        </tbody>
    </table>

    <div class="footer">
        Jumlah baris ditampilkan: {{ $violations->count() }} catatan
    </div>
</body>
</html>