<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>{{ $title }}</title>
    <style>
        * { box-sizing: border-box; }
        body { font-family: 'DejaVu Sans', sans-serif; font-size: 11px; color: #333; line-height: 1.4; margin: 0; padding-bottom: 24px; }

        /* Kop Surat dengan Logo */
        .header { text-align: center; border-bottom: 2px solid #444; padding-bottom: 10px; margin-bottom: 16px; position: relative; min-height: 75px; }
        .header-logo { position: absolute; left: 0; top: 0; width: 65px; height: auto; }
        .header-text { margin-left: 75px; }
        .header h1 { font-size: 16px; margin: 0 0 4px 0; }
        .header p { margin: 0; font-size: 10px; }

        .report-title { text-align: center; font-weight: bold; font-size: 13px; text-transform: uppercase; margin-bottom: 16px; }

        .details-table { width: 100%; border-collapse: collapse; margin-bottom: 16px; }
        .details-table td { padding: 5px 8px; vertical-align: top; border: 1px solid #ddd; }
        .details-table .label { width: 25%; font-weight: bold; background-color: #f9f9f9; }

        .section { margin-bottom: 16px; }
        .section-title { font-weight: bold; background-color: #eee; padding: 5px 8px; border: 1px solid #ddd; margin-bottom: 8px; }
        .box { border: 1px solid #ddd; padding: 8px 10px; min-height: 40px; }

        /* Pemisah Halaman */
        .page-break { page-break-before: always; }

        /* Grid Foto Seragam / Kotak untuk DomPDF */
        .photo-grid { width: 100%; table-layout: fixed; border-collapse: separate; border-spacing: 8px; margin-top: 6px; }
        .photo-cell { width: 33.33%; border: 1px solid #ddd; padding: 6px; text-align: center; vertical-align: middle; background-color: #fafafa; }
        .photo-img { width: 175px; height: 175px; display: block; margin: 0 auto; }
        .photo-label { font-size: 9px; margin-top: 4px; color: #666; }

        .signature-section { margin-top: 28px; width: 100%; page-break-inside: avoid; }
        .signature-table { width: 100%; }
        .signature-table td { width: 50%; text-align: center; padding-top: 6px; }
        .signature-space { height: 55px; }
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

    <table class="details-table">
        <tr>
            <td class="label">Nomor Tiket</td>
            <td><strong>#{{ strtoupper(substr($maintenance->id, -6)) }}</strong></td>
            <td class="label">Status</td>
            <td>
                @php
                    $badgeColor = match($maintenance->status) {
                        'pending' => 'color: #b45309;',
                        'process' => 'color: #0284c7;',
                        'done', 'repaired', 'replaced' => 'color: #16a34a;',
                        'rejected', 'cancelled' => 'color: #dc2626;',
                        default => 'color: #52525b;',
                    };
                @endphp
                <strong style="{{ $badgeColor }}">
                    {{ ucfirst($maintenance->status) }}
                </strong>
            </td>
        </tr>
        <tr>
            <td class="label">Pelapor</td>
            <td>{{ $maintenance->user->name }}<br><small>{{ $maintenance->user->email }}</small></td>
            <td class="label">Tanggal Lapor</td>
            <td>{{ $maintenance->created_at->translatedFormat('d F Y, H:i') }}</td>
        </tr>
        <tr>
            <td class="label">Fasilitas/Aset</td>
            <td colspan="3">
                {{ $maintenance->facility_name }}
                @if($maintenance->asset_id)
                    <br><small>No. Seri Aset: {{ $maintenance->asset->serial_number ?? '-' }}</small>
                @endif
            </td>
        </tr>
        <tr>
            <td class="label">Lokasi Ruangan</td>
            <td colspan="3">{{ $maintenance->room->name ?? '-' }}</td>
        </tr>
    </table>

    <div class="section">
        <div class="section-title">Deskripsi Kerusakan</div>
        <div class="box">
            {!! nl2br(e($maintenance->damage_description)) !!}
        </div>
    </div>

    @if ($maintenance->photos && count($maintenance->photos) > 0)
        <div class="section">
            <div class="section-title">Foto Bukti Kerusakan (Awal)</div>
            <table class="photo-grid">
                <tr>
                    @foreach ($maintenance->photos as $index => $photoPath)
                        <td class="photo-cell">
                            <img src="{{ public_path('storage/' . $photoPath) }}" alt="Foto Kerusakan {{ $index + 1 }}" class="photo-img">
                            <div class="photo-label">Foto {{ $index + 1 }}</div>
                        </td>
                        @if(($index + 1) % 3 == 0 && !$loop->last)
                            </tr><tr>
                        @endif
                    @endforeach
                    @php $remainder = count($maintenance->photos) % 3; @endphp
                    @if($remainder > 0)
                        @for($i = 0; $i < (3 - $remainder); $i++)
                            <td style="border: none; background: transparent;"></td>
                        @endfor
                    @endif
                </tr>
            </table>
        </div>
    @endif

    @if (in_array($maintenance->status, ['done', 'repaired', 'replaced']) || $maintenance->repair_note || ($maintenance->admin_photos && count($maintenance->admin_photos) > 0))
        <div class="page-break"></div>

        <div class="section" style="margin-top: 10px;">
            <div class="section-title" style="background-color: #d1fae5; border-color: #10b981;">LAPORAN PENYELESAIAN (Diisi Petugas)</div>

            <table class="details-table" style="border-color: #10b981;">
                <tr>
                    <td class="label" style="border-color: #10b981;">Tanggal Selesai</td>
                    <td style="border-color: #10b981;">
                        {{ $maintenance->completion_date ? $maintenance->completion_date->translatedFormat('d F Y') : '-' }}
                    </td>
                </tr>
                <tr>
                    <td class="label" style="border-color: #10b981;">Catatan Perbaikan</td>
                    <td style="border-color: #10b981;">
                        {!! nl2br(e($maintenance->repair_note ?? '-')) !!}
                    </td>
                </tr>
            </table>

            @if ($maintenance->admin_photos && count($maintenance->admin_photos) > 0)
                <div style="margin-top: 10px;">
                    <div class="photo-label" style="font-weight: bold;">Foto Bukti Perbaikan (Admin):</div>
                    <table class="photo-grid">
                        <tr>
                            @foreach ($maintenance->admin_photos as $index => $photoPath)
                                <td class="photo-cell" style="border-color: #10b981;">
                                    <img src="{{ public_path('storage/' . $photoPath) }}" alt="Foto Perbaikan {{ $index + 1 }}" class="photo-img">
                                    <div class="photo-label">Foto {{ $index + 1 }}</div>
                                </td>
                                @if(($index + 1) % 3 == 0 && !$loop->last)
                                    </tr><tr>
                                @endif
                            @endforeach
                            @php $adminRemainder = count($maintenance->admin_photos) % 3; @endphp
                            @if($adminRemainder > 0)
                                @for($i = 0; $i < (3 - $adminRemainder); $i++)
                                    <td style="border: none; background: transparent;"></td>
                                @endfor
                            @endif
                        </tr>
                    </table>
                </div>
            @endif
        </div>
    @endif

    <div class="signature-section">
        <table class="signature-table">
            <tr>
                <td>Mengetahui,</td>
                <td>Baleendah, {{ \Illuminate\Support\Carbon::now()->translatedFormat('d F Y') }}</td>
            </tr>
            <tr>
                <td>Kepala Urusan Sarana Prasarana</td>
                <td>Pelapor,</td>
            </tr>
            <tr>
                <td colspan="2" class="signature-space"></td>
            </tr>
            <tr>
                <td><strong>(_________________________)</strong></td>
                <td><strong>( {{ $maintenance->user->name }} )</strong></td>
            </tr>
            <tr>
                <td>NIP. ...................................</td>
                @if($maintenance->user->nip)
                    <td>NIP. {{ $maintenance->user->nip }}</td>
                @elseif($maintenance->user->nis)
                    <td>NIS. {{ $maintenance->user->nis }}</td>
                @else
                    <td></td>
                @endif
            </tr>
        </table>
    </div>

    <div style="position: fixed; bottom: 0; width: 100%; text-align: center; font-size: 9px; color: #999; border-top: 1px solid #eee; padding-top: 5px;">
        Dicetak dari Sistem Inventaris SMKN 7 Baleendah - {{ $generatedAt }}
    </div>

</body>
</html>