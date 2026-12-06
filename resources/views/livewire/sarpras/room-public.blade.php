<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Inventaris Ruangan — {{ $room->name }} | SMKN 7 Baleendah</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>

<body class="bg-zinc-100 text-zinc-800 min-h-screen py-8 px-4">
    @php
        $totalUnits = $room->assets->count();
        $goodUnits = $room->assets->where('condition', 'baik')->count();
        $issueUnits = $room->assets->where('condition', '!=', 'baik')->count();
    @endphp

    <div class="max-w-3xl mx-auto bg-white rounded-2xl shadow-sm border border-zinc-200 overflow-hidden">
        <div class="p-6 border-b border-zinc-200 bg-zinc-50 flex items-start justify-between gap-4">
            <div>
                <p class="text-xs font-semibold uppercase tracking-wider text-zinc-500">SMKN 7 Baleendah • Daftar
                    Inventaris Ruangan</p>
                <h1 class="text-2xl font-bold text-zinc-900 mt-1">{{ $room->name }}</h1>
                <p class="text-sm text-zinc-600 mt-1">
                    Total Unit: <strong>{{ $totalUnits }}</strong> •
                    Baik: <strong class="text-emerald-700">{{ $goodUnits }}</strong> •
                    Rusak/Maintenance: <strong class="text-amber-700">{{ $issueUnits }}</strong>
                </p>
                <p class="text-xs text-zinc-500 mt-1">
                    Penanggung Jawab Ruangan: <strong class="text-zinc-700">{{ $room->pic->name ?? '-' }}</strong>
                </p>
            </div>

            @if(file_exists(public_path('images/LogoSMKN7BE.png')))
                <img src="{{ asset('images/LogoSMKN7BE.png') }}" alt="Logo SMKN 7 Baleendah"
                    class="w-12 h-12 sm:w-14 sm:h-14 object-contain shrink-0">
            @endif
        </div>

        <div class="p-6 space-y-4">
            @if($issueUnits > 0 || !empty($activeMaintenancesCount))
                <div class="p-3.5 rounded-xl bg-amber-50 border border-amber-200 text-amber-900 text-xs sm:text-sm">
                    <strong>Catatan Kondisi & Perbaikan:</strong>
                    Terdapat <strong>{{ $issueUnits }} unit</strong> dengan kondisi tidak baik / dalam pemeliharaan
                    @if(!empty($activeMaintenancesCount) && $activeMaintenancesCount > 0)
                        dan <strong>{{ $activeMaintenancesCount }} tiket laporan kerusakan</strong> yang sedang
                        diproses/menunggu penanganan tim Sarpras.
                    @else
                        di ruangan ini.
                    @endif
                </div>
            @endif
            <div class="overflow-x-auto">
                <table class="w-full text-sm text-left border-collapse">
                    <thead>
                        <tr class="border-b border-zinc-200 text-zinc-500 text-xs uppercase">
                            <th class="py-2.5 pr-3">No</th>
                            <th class="py-2.5 px-3">Nama Barang</th>
                            <th class="py-2.5 px-3 text-center">Jumlah</th>
                            <th class="py-2.5 pl-3">Kondisi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-zinc-100">
                        @forelse($groupedAssets as $index => $row)
                            <tr>
                                <td class="py-3 pr-3 text-zinc-500">{{ $index + 1 }}</td>
                                <td class="py-3 px-3 font-medium text-zinc-900">
                                    {{ $row['name'] }}
                                    @if($row['brand'])
                                        <span class="block text-xs text-zinc-400">{{ $row['brand'] }}</span>
                                    @endif
                                </td>
                                <td class="py-3 px-3 text-center font-semibold text-zinc-900">
                                    {{ $row['total'] }} unit
                                </td>
                                <td class="py-3 pl-3 text-xs">
                                    <span class="text-emerald-700 font-medium">Baik: {{ $row['good'] }}</span>
                                    @if($row['damaged'] > 0)
                                        <span class="block text-amber-700 font-medium">Rusak/Maintenance:
                                            {{ $row['damaged'] }}</span>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="4" class="py-8 text-center text-zinc-400 italic">
                                    Belum ada aset terdaftar di ruangan ini.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            <div
                class="pt-4 border-t border-zinc-100 flex flex-wrap items-center justify-between gap-3 text-xs text-zinc-500">
                <span>
                    Diperbarui: <strong>{{ $lastUpdated ?? now()->translatedFormat('d M Y, H:i') }}</strong>
                </span>
                <a href="{{ route('maintenance.create', ['room_id' => $room->id]) }}"
                    class="px-3.5 py-2 rounded-lg bg-zinc-900 text-white font-medium hover:bg-zinc-800">
                    Laporkan Kerusakan Fasilitas
                </a>
            </div>
        </div>
    </div>
</body>

</html>