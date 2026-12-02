<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>{{ $title }}</title>
    <style>
        * { box-sizing: border-box; }
        body { font-family: 'DejaVu Sans', sans-serif; font-size: 12px; color: #333; line-height: 1.4; margin: 0; }

        /* Kop Surat dengan Logo */
        .header { text-align: center; border-bottom: 2px solid #444; padding-bottom: 10px; margin-bottom: 20px; position: relative; min-height: 80px; }
        .header-logo { position: absolute; left: 0; top: 0; width: 70px; height: auto; }
        .header-text { margin-left: 80px; } /* Beri jarak untuk logo */
        .header h1 { font-size: 18px; margin: 0 0 5px 0; }
        .header p { margin: 0; font-size: 10px; }

        .report-title { text-align: center; font-weight: bold; font-size: 14px; text-transform: uppercase; margin-bottom: 25px; }

        .details-table { width: 100%; border-collapse: collapse; margin-bottom: 25px; }
        .details-table td { padding: 6px 8px; vertical-align: top; border: 1px solid #ddd; }
        .details-table .label { width: 30%; font-weight: bold; background-color: #f9f9f9; }

        .section { margin-bottom: 20px; page-break-inside: avoid; }
        .section-title { font-weight: bold; background-color: #eee; padding: 5px 8px; border: 1px solid #ddd; margin-bottom: 8px; }
        .box { border: 1px solid #ddd; padding: 10px; min-height: 50px; }

        .photo-grid { width: 100%; border-collapse: separate; border-spacing: 10px; margin-top: 10px; }
        .photo-cell { width: 33.33%; border: 1px solid #ddd; padding: 5px; text-align: center; vertical-align: middle; }
        .photo-cell img { max-width: 100%; height: auto; display: block; }
        .photo-label { font-size: 10px; margin-top: 5px; color: #666; }

        .signature-section { margin-top: 40px; width: 100%; page-break-inside: avoid; }
        .signature-table { width: 100%; }
        .signature-table td { width: 50%; text-align: center; padding-top: 10px; }
        .signature-space { height: 60px; }
    </style>
</head>
<body>

    <!-- Kop Surat Diperbarui dengan Logo Publik -->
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
                        'repaired', 'replaced' => 'color: #16a34a;',
                        'rejected' => 'color: #dc2626;',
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
                            <img src="{{ public_path('storage/' . $photoPath) }}" alt="Foto Kerusakan {{ $index + 1 }}">
                            <div class="photo-label">Foto {{ $index + 1 }}</div>
                        </td>
                        @if(($index + 1) % 3 == 0 && !$loop->last)
                            </tr><tr>
                        @endif
                    @endforeach
                </tr>
            </table>
        </div>
    @endif

    @if ($maintenance->status === 'repaired' || $maintenance->status === 'replaced' || $maintenance->repair_note)
        <div class="section" style="margin-top: 30px;">
            <div class="section-title" style="background-color: #d1fae5; border-color: #10b981;">LAPORAN PENYELESAIAN (Diisi Petugas)</div>

            <table class="details-table" style="border-color: #10b981;">
                 <tr>
                    <td class="label" style="border-color: #10b981;">Tanggal Selesai</td>
                    <td style="border-color: #10b981;">
                        @if($maintenance->completion_date)
                            {{ $maintenance->completion_date->translatedFormat('d F Y') }}
                        @else
                            -
                        @endif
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
                <div style="margin-top: 15px;">
                    <div class="photo-label" style="font-weight: bold;">Foto Bukti Perbaikan (Admin):</div>
                     <table class="photo-grid">
                        <tr>
                            @foreach ($maintenance->admin_photos as $index => $photoPath)
                                <td class="photo-cell" style="border-color: #10b981;">
                                    <img src="{{ public_path('storage/' . $photoPath) }}" alt="Foto Perbaikan {{ $index + 1 }}">
                                    <div class="photo-label">Foto {{ $index + 1 }}</div>
                                </td>
                                @if(($index + 1) % 3 == 0 && !$loop->last)
                                    </tr><tr>
                                @endif
                            @endforeach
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
                {{-- PERBAIKAN DI SINI: Gunakan FQCN lengkap --}}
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