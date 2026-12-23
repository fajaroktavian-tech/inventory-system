<div class="min-h-screen bg-zinc-50 py-8 px-4">
    <div class="max-w-2xl mx-auto space-y-6">
        <div class="flex items-center justify-between">
            <div>
                <p class="text-xs font-bold uppercase tracking-wider text-red-600">Identitas Aset Sarpras</p>
                <h1 class="text-2xl font-black text-zinc-900">Detail Unit Aset</h1>
            </div>
            <a href="{{ route('home') }}" class="text-xs font-bold text-zinc-500 hover:text-zinc-800">
                ← Portal Utama
            </a>
        </div>

        @if(!$asset)
            <div class="bg-white border border-red-200 rounded-2xl p-8 text-center shadow-sm space-y-2">
                <p class="font-bold text-red-600 text-lg">QR Code / Aset Tidak Ditemukan</p>
                <p class="text-sm text-zinc-500">Kode <span class="font-mono">{{ $token }}</span> tidak terdaftar pada sistem inventaris.</p>
            </div>
        @else
            @php
                $condColor = match ($asset->condition) {
                    'baik' => 'green',
                    'rusak_ringan' => 'amber',
                    'rusak_berat' => 'red',
                    default => 'zinc',
                };
                $statusColor = match ($asset->status) {
                    'tersedia' => 'green',
                    'dipinjam' => 'blue',
                    'diserahkan' => 'purple',
                    'hilang' => 'red',
                    default => 'zinc',
                };

                // Ambil foto dari katalog AssetItem (atau foto unit jika ada)
                $rawPhoto = $asset->image ?? $asset->photo ?? $asset->itemInfo?->image ?? null;
                $photoUrl = null;
                if ($rawPhoto) {
                    $photoUrl = (str_starts_with($rawPhoto, 'http://') || str_starts_with($rawPhoto, 'https://'))
                        ? $rawPhoto
                        : Storage::url($rawPhoto);
                }
            @endphp

            <div class="bg-white border border-zinc-200 rounded-2xl overflow-hidden shadow-sm">
                {{-- FOTO BARANG UTAMA --}}
                <div class="relative bg-zinc-100 border-b border-zinc-200">
                    @if($photoUrl)
                        <a href="{{ $photoUrl }}" target="_blank" title="Klik untuk melihat ukuran penuh"
                            class="block group relative aspect-[16/10] w-full overflow-hidden bg-zinc-900/5">
                            <img src="{{ $photoUrl }}" alt="{{ $asset->itemInfo->name ?? 'Foto Aset' }}"
                                class="w-full h-full object-contain group-hover:scale-[1.02] transition-transform duration-300" />
                            <span class="absolute bottom-3 right-3 px-3 py-1 rounded-full bg-black/70 text-white text-[11px] font-semibold backdrop-blur-sm">
                                Lihat Foto Penuh ↗
                            </span>
                        </a>
                    @else
                        <div class="aspect-[16/8] w-full flex flex-col items-center justify-center text-zinc-400 bg-gradient-to-br from-zinc-100 to-zinc-200">
                            <flux:icon name="photo" class="size-12 mb-1.5 text-zinc-400" />
                            <span class="text-xs font-semibold">Belum ada foto katalog barang</span>
                        </div>
                    @endif
                </div>

                {{-- INFORMASI DETAIL ASET --}}
                <div class="p-6 space-y-5">
                    <div class="space-y-2">
                        <div class="flex flex-wrap items-center gap-2">
                            <flux:badge :color="$condColor" size="sm">
                                {{ strtoupper(str_replace('_', ' ', $asset->condition)) }}
                            </flux:badge>
                            <flux:badge :color="$statusColor" size="sm" variant="outline">
                                {{ \App\Support\StatusLabel::label($asset->status) }}
                            </flux:badge>
                            @if($asset->itemInfo?->category)
                                <flux:badge size="sm" color="zinc">{{ $asset->itemInfo->category->name }}</flux:badge>
                            @endif
                        </div>

                        <h2 class="text-xl font-black text-zinc-900">{{ $asset->itemInfo->name ?? '-' }}</h2>
                        <p class="text-xs font-mono text-zinc-500">
                            SN: {{ $asset->serial_number ?? '-' }} • Token: {{ $asset->barcode_token ?? '-' }}
                        </p>
                        @if($asset->itemInfo?->brand)
                            <p class="text-sm text-zinc-600">Merk: <strong>{{ $asset->itemInfo->brand }}</strong></p>
                        @endif
                    </div>

                    @if($asset->itemInfo?->specification)
                        <div class="p-3.5 rounded-xl bg-zinc-50 border border-zinc-100 text-sm text-zinc-700">
                            <p class="text-[11px] font-bold uppercase tracking-wider text-zinc-400 mb-1">Spesifikasi</p>
                            <p>{{ $asset->itemInfo->specification }}</p>
                        </div>
                    @endif

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 text-sm pt-2 border-t border-zinc-100">
                        <div class="p-3 rounded-xl bg-zinc-50">
                            <span class="text-xs text-zinc-500 block">Lokasi Ruangan</span>
                            <span class="font-bold text-zinc-900">{{ $asset->room->name ?? '-' }}</span>
                        </div>
                        <div class="p-3 rounded-xl bg-zinc-50">
                            <span class="text-xs text-zinc-500 block">Penanggung Jawab (PIC)</span>
                            <span class="font-bold text-zinc-900">{{ $asset->pic->name ?? '-' }}</span>
                        </div>
                        <div class="p-3 rounded-xl bg-zinc-50">
                            <span class="text-xs text-zinc-500 block">Tahun Perolehan</span>
                            <span class="font-bold text-zinc-900">{{ $asset->acquisition_year ?? '-' }}</span>
                        </div>
                        <div class="p-3 rounded-xl bg-zinc-50">
                            <span class="text-xs text-zinc-500 block">Tanggal BAST</span>
                            <span class="font-bold text-zinc-900">
                                {{ $asset->bast_date ? \Carbon\Carbon::parse($asset->bast_date)->translatedFormat('d M Y') : '-' }}
                            </span>
                        </div>
                    </div>

                    <div class="pt-2 flex flex-wrap gap-3">
                        <a href="{{ route('maintenance.create') }}"
                            class="inline-flex items-center justify-center px-4 py-2.5 rounded-xl bg-amber-500 hover:bg-amber-600 text-white text-sm font-bold transition">
                            Laporkan Kerusakan Aset
                        </a>
                    </div>
                </div>
            </div>
        @endif
    </div>
</div>