<div style="font-family:Arial,sans-serif;max-width:560px;margin:0 auto;color:#18181b">
    <div style="background:#991b1b;color:#fff;padding:20px 24px;border-radius:12px 12px 0 0">
        <div style="font-size:18px;font-weight:bold">Portal S7B &mdash; SMKN 7 Baleendah</div>
        <div style="font-size:13px;opacity:.85">Notifikasi poin pelanggaran siswa</div>
    </div>
    <div style="border:1px solid #e4e4e7;border-top:0;padding:24px;border-radius:0 0 12px 12px">
        <p>Assalamualaikum warahmatullahi wabarakatuh.</p>
        <p>Total poin pelanggaran siswa berikut baru saja mencapai level <strong>{{ $threshold->level_label }}</strong>:</p>
        <table style="width:100%;border-collapse:collapse;margin:16px 0">
            <tr><td style="padding:6px 0;color:#71717a;width:170px">Nama siswa</td><td style="padding:6px 0"><strong>{{ $student->name }}</strong></td></tr>
            <tr><td style="padding:6px 0;color:#71717a">Kelas</td><td style="padding:6px 0">{{ $student->class->name ?? '-' }}</td></tr>
            <tr><td style="padding:6px 0;color:#71717a">Total poin</td><td style="padding:6px 0"><strong>{{ $totalPoints }} poin</strong></td></tr>
            <tr><td style="padding:6px 0;color:#71717a">Level</td><td style="padding:6px 0">{{ $threshold->level_label }}</td></tr>
            @if($threshold->recommended_action)
                <tr><td style="padding:6px 0;color:#71717a">Rekomendasi tindakan</td><td style="padding:6px 0">{{ $threshold->recommended_action }}</td></tr>
            @endif
            <tr><td style="padding:6px 0;color:#71717a">Pelanggaran terakhir</td><td style="padding:6px 0">{{ $violation->violationType->name ?? '-' }} (+{{ $violation->points_awarded }} poin)</td></tr>
            <tr><td style="padding:6px 0;color:#71717a">Waktu kejadian</td><td style="padding:6px 0">{{ $violation->occurred_at?->translatedFormat('d F Y H:i') ?? '-' }}</td></tr>
            @if($violation->notes)
                <tr><td style="padding:6px 0;color:#71717a">Catatan</td><td style="padding:6px 0">{{ $violation->notes }}</td></tr>
            @endif
        </table>
        <p>Silakan tindak lanjuti sesuai rekomendasi di atas. Riwayat lengkapnya dapat dilihat di menu Pelanggaran pada Portal S7B.</p>
        <p style="color:#71717a;font-size:12px;margin-top:24px">Email ini dikirim otomatis oleh Portal S7B saat total poin siswa melewati ambang batas level berikutnya. Mohon tidak membalas email ini.</p>
    </div>
</div>
