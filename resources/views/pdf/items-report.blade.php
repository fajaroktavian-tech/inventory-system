<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Daftar Inventaris Barang</title>
    <style>
        body { font-family: 'DejaVu Sans', sans-serif; font-size: 11px; color: #333; margin: 0; padding: 20px; }
        .header { text-align: center; margin-bottom: 24px; border-bottom: 2px solid #444; padding-bottom: 12px; position: relative; min-height: 70px; }
        .header-logo { position: absolute; left: 0; top: 0; width: 60px; height: auto; }
        .header-text { margin-left: 70px; }
        .header h2 { margin: 0 0 4px 0; text-transform: uppercase; font-size: 15px; }
        .header p { margin: 2px 0; font-size: 10px; }
        table { width: 100%; border-collapse: collapse; }
        th, td { border: 1px solid #ccc; padding: 7px 8px; text-align: left; }
        th { background-color: #f4f4f5; font-weight: bold; }
        .text-center { text-align: center; }
        .footer { margin-top: 20px; font-style: italic; font-size: 9px; color: #666; }
    </style>
</head>
<body>
    <div class="header">
        @php
            $logoPath = public_path('images/LogoSMKN7BE.png');
        @endphp
        @if(file_exists($logoPath))
            <img src="{{ $logoPath }}" alt="Logo SMKN 7 Baleendah" class="header-logo">
        @endif
        <div class="header-text">
            <h2>Daftar Inventaris Barang</h2>
            <p><strong>SMKN 7 BALEENDAH</strong></p>
            <p>
                Kategori: <strong>{{ $selectedCategory->name ?? 'Semua Kategori' }}</strong>
                @if(!empty($search))
                    | Pencarian: <strong>"{{ $search }}"</strong>
                @endif
                | Tanggal Cetak: {{ $date }}
            </p>
        </div>
    </div>

    <table>
        <thead>
            <tr>
                <th class="text-center" width="35">No</th>
                <th>Nama Barang</th>
                <th>Kategori</th>
                <th class="text-center" width="60">Stok</th>
                <th class="text-center" width="65">Satuan</th>
                <th class="text-center" width="75">Min. Stok</th>
            </tr>
        </thead>
        <tbody>
            @forelse($items as $index => $item)
            <tr>
                <td class="text-center">{{ $index + 1 }}</td>
                <td>{{ $item->name }}</td>
                <td>{{ $item->category->name ?? 'Tanpa Kategori' }}</td>
                <td class="text-center">{{ $item->stock }}</td>
                <td class="text-center">{{ $item->unit }}</td>
                <td class="text-center">{{ $item->min_stock }}</td>
            </tr>
            @empty
            <tr>
                <td colspan="6" class="text-center" style="padding: 16px;">Tidak ada data barang yang sesuai dengan filter.</td>
            </tr>
            @endforelse
        </tbody>
    </table>

    <div class="footer">
        Dicetak otomatis oleh Sistem Inventaris pada {{ \Illuminate\Support\Carbon::now()->translatedFormat('d/m/Y H:i:s') }}
    </div>
</body>
</html>