<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>Surat Panggilan Orang Tua - {{ $student->name }}</title>
    <style>
        body { font-family: DejaVu Sans, sans-serif; font-size: 12px; color: #111827; line-height: 1.55; }
        .kop { border-bottom: 3px double #111827; padding-bottom: 10px; margin-bottom: 18px; }
        .kop table { width: 100%; border-collapse: collapse; }
        .kop td { vertical-align: middle; border: none; padding: 0; }
        .logo { width: 64px; height: 64px; object-fit: contain; }
        .kop .sekolah { font-size: 16px; font-weight: bold; text-align: center; }
        .kop .alamat { font-size: 10px; text-align: center; color: #374151; }
        .judul { text-align: center; font-size: 14px; font-weight: bold; text-decoration: underline; margin-bottom: 4px; }
        .nomor { text-align: center; font-size: 11px; margin-bottom: 16px; }
        table.data { border-collapse: collapse; margin: 10px 0 14px 24px; }
        table.data td { padding: 2px 6px; vertical-align: top; }
        table.riwayat { width: 100%; border-collapse: collapse; margin: 12px 0; font-size: 10.5px; }
        table.riwayat th, table.riwayat td { border: 1px solid #9ca3af; padding: 5px 7px; text-align: left; }
        table.riwayat th { background: #f3f4f6; }
        .ttd { margin-top: 36px; }
        .ttd table { width: 100%; border-collapse: collapse; }
        .ttd td { border: none; padding: 0; vertical-align: top; }
        .nama-ttd { margin-top: 64px; font-weight: bold; text-decoration: underline; }
        .catatan { font-size: 10px; color: #6b7280; margin-top: 28px; }
    </style>
</head>
<body>
    <div class="kop">
        <table>
            <tr>
                <td style="width:76px">
                    @if($logoBase64)
                        <img src="{{ $logoBase64 }}" class="logo" alt="Logo SMKN 7 Baleendah">
                    @endif
                </td>
                <td>
                    <div class="sekolah">SMK NEGERI 7 BALEENDAH</div>
                    <div class="alamat">Jl. Siliwangi No. Km.15, Manggahang, Kec. Baleendah, Kabupaten Bandung, Jawa Barat 40375</div>
                </td>
                <td style="width:76px"></td>
            </tr>
        </table>
    </div>

    <div class="judul">SURAT PANGGILAN ORANG TUA / WALI SISWA</div>
    <div class="nomor">Nomor: ......./SMKN7-BE/BK/{{ now('Asia/Jakarta')->format('Y') }}</div>

    <p>Kepada Yth.<br>
    Bapak/Ibu Orang Tua/Wali dari siswa:<br>
    di tempat</p>

    <p>Assalamualaikum warahmatullahi wabarakatuh.</p>

    <p>Dengan hormat, sehubungan dengan akumulasi poin pelanggaran tata tertib sekolah yang telah mencapai
    <strong>{{ $totalPoints }} poin</strong> (level: <strong>{{ $threshold->level_label ?? '-' }}</strong>),
    kami mengundang Bapak/Ibu untuk hadir ke sekolah guna membicarakan pembinaan putra/putri Bapak/Ibu:</p>

    <table class="data">
        <tr><td style="width:150px">Nama siswa</td><td>: <strong>{{ $student->name }}</strong></td></tr>
        <tr><td>NIS</td><td>: {{ $student->nis ?? '-' }}</td></tr>
        <tr><td>Kelas</td><td>: {{ $student->class->name ?? '-' }}</td></tr>
        <tr><td>Total poin</td><td>: {{ $totalPoints }} poin</td></tr>
        <tr><td>Level</td><td>: {{ $threshold->level_label ?? '-' }}</td></tr>
        @if($threshold?->recommended_action)
            <tr><td>Rekomendasi tindakan</td><td>: {{ $threshold->recommended_action }}</td></tr>
        @endif
    </table>

    <p>Adapun riwayat pelanggaran terverifikasi siswa tersebut adalah sebagai berikut:</p>

    <table class="riwayat">
        <thead>
            <tr>
                <th style="width:28px">No</th>
                <th style="width:110px">Tanggal</th>
                <th>Jenis Pelanggaran</th>
                <th style="width:52px">Poin</th>
                <th>Catatan</th>
            </tr>
        </thead>
        <tbody>
            @forelse($violations as $i => $v)
                <tr>
                    <td>{{ $i + 1 }}</td>
                    <td>{{ $v->occurred_at?->translatedFormat('d F Y') ?? '-' }}</td>
                    <td>{{ $v->violationType->name ?? '-' }}</td>
                    <td>{{ $v->points_awarded }}</td>
                    <td>{{ $v->notes ?? '-' }}</td>
                </tr>
            @empty
                <tr><td colspan="5">Tidak ada pelanggaran terverifikasi.</td></tr>
            @endforelse
        </tbody>
    </table>

    <p>Kami mohon kehadiran Bapak/Ibu pada hari dan jam kerja sekolah, menemui Guru BK / Wali Kelas.
    Atas perhatian dan kerja sama Bapak/Ibu, kami ucapkan terima kasih.</p>

    <p>Wassalamualaikum warahmatullahi wabarakatuh.</p>

    <div class="ttd">
        <table>
            <tr>
                <td style="width:50%"></td>
                <td>
                    Baleendah, {{ now('Asia/Jakarta')->translatedFormat('d F Y') }}<br>
                    Guru BK / Wali Kelas
                    <div class="nama-ttd">{{ $signerName }}</div>
                    NIP. ..............................
                </td>
            </tr>
        </table>
    </div>

    <p class="catatan">Dicetak otomatis dari Portal S7B pada {{ $printedAt }}. Nomor surat dan NIP diisi manual sebelum surat diserahkan.</p>
</body>
</html>
