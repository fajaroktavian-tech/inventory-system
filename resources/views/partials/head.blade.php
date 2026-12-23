<meta charset="utf-8" />
<meta name="viewport" content="width=device-width, initial-scale=1.0" />

@php
    $routeTitles = [
        'dashboard' => 'Dashboard Sarpras', 'dashboard-asset' => 'Dashboard Aset',
        'dashboard.absen' => 'Dashboard Absensi', 'library.dashboard' => 'Dashboard Perpustakaan',
        'library.report.index' => 'Laporan Perpustakaan', 'asset-loans.index' => 'Peminjaman Aset',
        'device.status' => 'Status Komputer', 'request.approval' => 'Persetujuan BHP',
        'sarpras.requests' => 'Pengajuan', 'request.history' => 'Riwayat Permintaan',
        'items.index' => 'Kelola BHP', 'asset-master.index' => 'Katalog Aset',
        'admin.assets' => 'Monitoring Unit', 'attendance.pkl' => 'Status PKL',
        'attendance.report' => 'Rekap Absensi', 'attendance.class' => 'Absensi Kelas',
        'attendance.piket' => 'Input Piket', 'profile.edit' => 'Profil Saya',
        'users.index' => 'User Login', 'students.index' => 'Data Siswa',
        'classes.index' => 'Data Kelas', 'prodis.index' => 'Program Keahlian',
    ];
    $pageTitle = $title ?? ($routeTitles[request()->route()?->getName()] ?? null);
@endphp
<title>{{ filled($pageTitle) ? $pageTitle.' - Portal S7B' : 'Portal S7B - SMKN 7 Baleendah' }}</title>

<!-- <link rel="icon" href="/favicon.ico" sizes="any"> -->
<link rel="icon" type="image/png" href="{{ asset('favicon.png') }}">
<!-- <link rel="icon" href="/favicon.svg" type="image/svg+xml"> -->
<link rel="apple-touch-icon" href="/apple-touch-icon.png">

<link rel="preconnect" href="https://fonts.bunny.net">
<link href="https://fonts.bunny.net/css?family=instrument-sans:400,500,600" rel="stylesheet" />

@vite(['resources/css/app.css', 'resources/js/app.js'])
@fluxAppearance

