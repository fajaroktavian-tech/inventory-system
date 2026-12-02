<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <title>{{ $title }}</title>
    <style>
        /* ... (CSS Anda Tetap Sama) ... */
        * {
            box-sizing: border-box;
        }

        body {
            font-family: 'DejaVu Sans', sans-serif;
            font-size: 10px;
            color: #333;
            line-height: 1.2;
            margin: 0;
        }

        .header {
            text-align: center;
            border-bottom: 2px solid #444;
            padding-bottom: 10px;
            margin-bottom: 15px;
            position: relative;
            min-height: 70px;
        }

        .header-logo {
            position: absolute;
            left: 0;
            top: 0;
            width: 60px;
            height: auto;
        }

        .header-text {
            margin-left: 70px;
        }

        .header h1 {
            font-size: 16px;
            margin: 0 0 3px 0;
        }

        .header p {
            margin: 0;
            font-size: 9px;
        }

        .report-title {
            text-align: center;
            font-weight: bold;
            font-size: 12px;
            margin-bottom: 10px;
        }

        .filter-info {
            text-align: center;
            font-size: 9px;
            color: #666;
            margin-bottom: 15px;
            font-style: italic;
        }

        .rekap-table {
            width: 100%;
            border-collapse: collapse;
            table-layout: fixed;
        }

        .rekap-table th,
        .rekap-table td {
            border: 1px solid #ccc;
            padding: 4px;
            vertical-align: middle;
            word-wrap: break-word;
        }

        .rekap-table th {
            background-color: #f2f2f2;
            font-weight: bold;
            text-align: center;
            font-size: 9px;
        }

        .col-id {
            width: 6%;
            text-align: center;
            font-family: monospace;
            font-size: 9px;
        }

        .col-tgl {
            width: 9%;
            text-align: center;
        }

        .col-pelapor {
            width: 18%;
        }

        .col-fasilitas {
            width: 18%;
        }

        .col-lokasi {
            width: 12%;
        }

        .col-status {
            width: 10%;
            text-align: center;
        }

        .col-tgl-selesai {
            width: 9%;
            text-align: center;
        }

        .col-catatan {
            width: 19%;
            font-size: 9px;
        }

        .status-badge {
            padding: 2px 4px;
            border-radius: 3px;
            font-weight: bold;
            font-size: 8px;
            display: block;
            text-align: center;
        }

        .status-pending {
            color: #92400e;
            background-color: #fef3c7;
        }

        .status-process {
            color: #075985;
            background-color: #e0f2fe;
        }

        .status-done {
            color: #166534;
            background-color: #d1fae5;
        }

        .status-rejected {
            color: #991b1b;
            background-color: #fee2e2;
        }

        .signature-section {
            margin-top: 30px;
            width: 100%;
            page-break-inside: avoid;
            font-size: 10px;
        }

        .signature-table {
            width: 100%;
        }

        .signature-table td {
            width: 50%;
            text-align: center;
        }

        .signature-space {
            height: 50px;
        }
    </style>
</head>

<body>

    <div class="header">
        @php
            $logoPath = public_path('images/LogoSMKN7BE.png');
        @endphp
        @if(file_exists($logoPath))
            <img src="{{ $logoPath }}" alt="Logo Sekolah" class="header-logo">
        @endif
        <div class="header-text">
            <h1>{{ $schoolName }}</h1>
            <p>{{ $schoolAddress }}</p>
            <p>Website: smkn7baleendah.sch.id</p>
        </div>
    </div>

    <div class="report-title">{{ $title }}</div>
    <div class="filter-info">Filter: {{ $filterText }} | Total Data: {{ $maintenances->count() }}</div>

    <!-- Tabel Data Rekap -->
    <table class="rekap-table">
        <thead>
            <tr>
                <th class="col-id">ID Tiket</th>
                <th class="col-tgl">Tgl Lapor</th>
                <th class="col-pelapor">Pelapor</th>
                <th class="col-fasilitas">Fasilitas/Aset</th>
                <th class="col-lokasi">Ruangan</th>
                <th class="col-status">Status</th>
                <th class="col-tgl-selesai">Tgl Selesai</th>
                <th class="col-catatan">Catatan Petugas</th>
            </tr>
        </thead>
        <tbody>
            {{-- --- PERBAIKAN BLOK PHP DI SINI --- --}}
            @php
                $getStatusLabel = function ($status) {
                    return match ($status) {
                        'pending' => 'Menunggu Verifikasi',
                        'process' => 'Sedang Dikerjakan',
                        'done' => 'Selesai', // Pastikan ini 'done'
                        'rejected' => 'Ditolak',
                        'cancelled' => 'Dibatalkan',
                        default => ucfirst($status),
                    };
                };

                $getStatusClass = function ($status) {
                    return match ($status) {
                        'pending' => 'status-pending',
                        'process' => 'status-process',
                        'done' => 'status-done', // Pastikan kelas CSS ini ada
                        'rejected' => 'status-rejected',
                        'cancelled' => 'status-cancelled',
                        default => ''
                    };
                };
            @endphp

            @forelse ($maintenances as $item)
                <tr>
                    <td class="col-id">#{{ strtoupper(substr($item->id, -6)) }}</td>
                    <td class="col-tgl">
                        {{ $item->created_at->format('d/m/Y') }}<br><small>{{ $item->created_at->format('H:i') }}</small>
                    </td>
                    <td class="col-pelapor">
                        {{ $item->user->name ?? 'User Dihapus' }}
                        <br><small>{{ $item->user->email ?? '-' }}</small>
                        @if($item->user && $item->user->role === 'siswa')
                            <small> (NIS: {{ $item->user->nis ?? '-' }})</small>
                        @elseif($item->user && $item->user->role === 'guru')
                            <small> (NIP: {{ $item->user->nip ?? '-' }})</small>
                        @endif
                    </td>
                    <td class="col-fasilitas">
                        {{ $item->facility_name }}
                        @if($item->asset_id)
                            <br><small>Aset: {{ $item->asset->serial_number ?? '-' }}</small>
                        @endif
                    </td>
                    <td class="col-lokasi">{{ $item->room->name ?? '-' }}</td>
                    <td class="col-status">
                        {{-- --- PANGGIL FUNGSI HELPER DI SINI --- --}}
                        <span class="status-badge {{ $getStatusClass($item->status) }}">
                            {{ $getStatusLabel($item->status) }}
                        </span>
                    </td>
                    <td class="col-tgl-selesai">
                        {{ $item->completion_date ? $item->completion_date->format('d/m/Y') : '-' }}
                    </td>
                    <td class="col-catatan">{{ $item->repair_note ?? '-' }}</td>
                </tr>
            @empty
                <tr>
                    <td colspan="8" style="text-align: center; padding: 20px;">Tidak ada data yang sesuai filter.</td>
                </tr>
            @endforelse
        </tbody>
    </table>

    <!-- Tanda Tangan -->
    <div class="signature-section">
        <table class="signature-table">
            <tr>
                <td></td>
                <td>Baleendah, {{ \Illuminate\Support\Carbon::now()->translatedFormat('d F Y') }}</td>
            </tr>
            <tr>
                <td>Mengetahui,</td>
                <td></td>
            </tr>
            <tr>
                <td>Kepala Urusan Sarana Prasarana</td>
                <td>Disusun oleh,</td>
            </tr>
            <tr>
                <td colspan="2" class="signature-space"></td>
            </tr>
            <tr>
                <td><strong>(_________________________)</strong></td>
                <td><strong>( {{ Auth::user()->name ?? 'Petugas Sarpras' }} )</strong></td>
            </tr>
            <tr>
                <td>NIP. ...................................</td>
                <td>NIP. ...................................</td>
            </tr>
        </table>
    </div>

</body>

</html>