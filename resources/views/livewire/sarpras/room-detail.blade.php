<div class="p-6 space-y-6">
    {{-- HEADER & NAVIGASI --}}
    <div class="flex flex-wrap items-start justify-between gap-4">
        <div class="flex items-start gap-3">
            <flux:button variant="ghost" icon="arrow-left" :href="route('rooms.index')" wire:navigate
                title="Kembali ke Daftar Ruangan" />
            <div>
                <div class="flex items-center gap-2">
                    <flux:heading size="xl" level="1">{{ $room->name }}</flux:heading>
                    <flux:badge size="sm" color="zinc">{{ $allAssets->count() }} Unit</flux:badge>
                </div>
                <flux:subheading>
                    Penanggung Jawab:
                    <strong class="text-zinc-800 dark:text-zinc-200">{{ $room->pic->name ?? 'Belum ditentukan' }}</strong>
                </flux:subheading>
            </div>
        </div>

        <div class="flex flex-wrap items-center gap-2">
            <flux:button variant="filled" icon="qr-code" x-on:click="$flux.modal('room-detail-qr-modal').show()">
                Cetak QR A4
            </flux:button>

            <a href="{{ route('print.room.dir', $room->id) }}" target="_blank"
                class="inline-flex items-center px-4 py-2 bg-zinc-800 text-white rounded-lg text-sm font-medium hover:bg-zinc-700">
                <flux:icon name="printer" class="mr-2 w-4 h-4" />
                Cetak DIR (PDF)
            </a>
        </div>
    </div>

    @if (session()->has('message'))
        <div class="p-3 text-sm text-white bg-green-600 rounded-lg shadow-sm flex items-center gap-2">
            <flux:icon name="check-circle" variant="mini" />
            {{ session('message') }}
        </div>
    @endif

    {{-- KARTU RINGKASAN STATISTIK --}}
    <div class="grid grid-cols-2 md:grid-cols-4 gap-4">
        <div class="p-4 border border-zinc-200 dark:border-zinc-700 rounded-xl bg-white dark:bg-zinc-900">
            <p class="text-xs text-zinc-500">Total Unit</p>
            <p class="text-2xl font-bold mt-1">{{ $allAssets->count() }}</p>
        </div>
        <div class="p-4 border border-green-200 rounded-xl bg-green-50 dark:bg-green-950/20">
            <p class="text-xs text-green-600">Kondisi Baik</p>
            <p class="text-2xl font-bold text-green-700 mt-1">
                {{ $allAssets->where('condition', 'baik')->count() }}
            </p>
        </div>
        <div class="p-4 border border-orange-200 rounded-xl bg-orange-50 dark:bg-orange-950/20">
            <p class="text-xs text-orange-600">Rusak / Maintenance</p>
            <p class="text-2xl font-bold text-orange-700 mt-1">
                {{ $allAssets->where('condition', '!=', 'baik')->count() }}
            </p>
        </div>
        <div class="p-4 border border-blue-200 rounded-xl bg-blue-50 dark:bg-blue-950/20">
            <p class="text-xs text-blue-600 italic">Nilai Total Aset</p>
            <p class="text-xl font-black text-blue-800 dark:text-blue-400 mt-1">
                Rp {{ number_format($totalValue, 0, ',', '.') }}
            </p>
        </div>
    </div>

    {{-- BARIS 2: PENANGGUNG JAWAB & GALERI FOTO RUANGAN --}}
    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
        {{-- PANEL PENANGGUNG JAWAB RUANGAN --}}
        <div class="p-5 bg-white dark:bg-zinc-900 border border-zinc-200 dark:border-zinc-700 rounded-xl space-y-4">
            <div>
                <flux:heading size="md">Penanggung Jawab Ruangan</flux:heading>
                <flux:subheading size="sm">PIC pengelola ruangan dan pengesahan DIR.</flux:subheading>
            </div>

            <form wire:submit="updatePic" class="space-y-4">
                <flux:select wire:model="pic_id" label="Pilih Guru / Staff">
                    <option value="">-- Belum ditentukan --</option>
                    @foreach($picCandidates as $user)
                        <option value="{{ $user->id }}">{{ $user->name }} ({{ strtoupper($user->role) }})</option>
                    @endforeach
                </flux:select>

                <flux:button type="submit" variant="primary" class="w-full">
                    Simpan Penanggung Jawab
                </flux:button>
            </form>
        </div>

        {{-- PANEL FOTO KONDISI RUANGAN --}}
        <div class="lg:col-span-2 p-5 bg-white dark:bg-zinc-900 border border-zinc-200 dark:border-zinc-700 rounded-xl space-y-4">
            <div class="flex flex-wrap items-center justify-between gap-2">
                <div>
                    <flux:heading size="md">Dokumentasi Foto Ruangan</flux:heading>
                    <flux:subheading size="sm">Foto kondisi fisik dan tata letak ruangan (maks. 10MB/foto).</flux:subheading>
                </div>
            </div>

            <form wire:submit="uploadPhotos" class="flex flex-wrap items-center gap-3">
                <label for="room-photos-input"
                    class="cursor-pointer bg-zinc-100 text-zinc-700 dark:bg-zinc-800 dark:text-zinc-300 px-4 py-2 rounded-lg font-medium text-sm hover:bg-zinc-200 dark:hover:bg-zinc-700 transition inline-flex items-center gap-2">
                    <flux:icon name="photo" class="w-4 h-4" />
                    Pilih Foto...
                </label>
                <input id="room-photos-input" type="file" wire:model="newPhotos" multiple accept="image/*" class="sr-only" />

                <span class="text-xs text-zinc-500">
                    @if($newPhotos && count($newPhotos) > 0)
                        {{ count($newPhotos) }} foto siap diunggah
                    @else
                        Belum ada file dipilih
                    @endif
                </span>

                @if($newPhotos && count($newPhotos) > 0)
                    <flux:button type="submit" variant="primary" size="sm" wire:loading.attr="disabled">
                        Unggah Foto
                    </flux:button>
                @endif
            </form>

            @error('newPhotos') <p class="text-xs text-red-600">{{ $message }}</p> @enderror
            @error('newPhotos.*') <p class="text-xs text-red-600">{{ $message }}</p> @enderror

            {{-- GRID GALERI FOTO --}}
            @if(!empty($room->photos) && count($room->photos) > 0)
                <div class="grid grid-cols-2 sm:grid-cols-3 md:grid-cols-4 gap-3 pt-2">
                    @foreach($room->photos as $index => $photoPath)
                        @php $photoUrl = \Illuminate\Support\Facades\Storage::url($photoPath); @endphp
                        <div class="relative group aspect-video rounded-lg overflow-hidden border border-zinc-200 dark:border-zinc-700 bg-zinc-100">
                            <img src="{{ $photoUrl }}" alt="Foto {{ $room->name }}"
                                wire:click="openLightbox('{{ $photoUrl }}')"
                                class="w-full h-full object-cover cursor-zoom-in group-hover:scale-105 transition-transform" />

                            <button type="button" wire:click="deletePhoto({{ $index }})"
                                wire:confirm="Hapus foto ruangan ini?"
                                class="absolute top-1.5 right-1.5 bg-red-600/90 hover:bg-red-600 text-white p-1 rounded-md opacity-0 group-hover:opacity-100 transition"
                                title="Hapus Foto">
                                <flux:icon name="trash" class="w-3.5 h-3.5" />
                            </button>
                        </div>
                    @endforeach
                </div>
            @else
                <div class="py-8 text-center border border-dashed border-zinc-200 dark:border-zinc-700 rounded-lg text-xs text-zinc-400">
                    Belum ada foto ruangan yang diunggah.
                </div>
            @endif
        </div>
    </div>

    {{-- DAFTAR UNIT ASET DI RUANGAN --}}
    <div class="p-5 bg-white dark:bg-zinc-900 border border-zinc-200 dark:border-zinc-700 rounded-xl space-y-4">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div>
                <flux:heading size="md">Daftar Unit Aset di {{ $room->name }}</flux:heading>
                <flux:subheading size="sm">Seluruh unit aset yang terdaftar di lokasi ini.</flux:subheading>
            </div>

            <div class="flex flex-wrap items-center gap-2">
                <flux:input wire:model.live="searchAsset" icon="magnifying-glass" placeholder="Cari barang / SN..."
                    class="w-48" />
                <flux:select wire:model.live="filterCondition" class="w-40">
                    <option value="">Semua Kondisi</option>
                    <option value="baik">Baik</option>
                    <option value="rusak_ringan">Rusak Ringan</option>
                    <option value="rusak_berat">Rusak Berat</option>
                </flux:select>
            </div>
        </div>

        <flux:table>
            <flux:table.columns>
                <flux:table.column width="50px">No</flux:table.column>
                <flux:table.column>Nama Barang</flux:table.column>
                <flux:table.column>No. Seri (SN)</flux:table.column>
                <flux:table.column>PIC Unit</flux:table.column>
                <flux:table.column>Sumber Dana</flux:table.column>
                <flux:table.column>Kondisi</flux:table.column>
            </flux:table.columns>
            <flux:table.rows>
                @forelse($filteredAssets as $index => $asset)
                    <flux:table.row :key="$asset->id">
                        <flux:table.cell class="text-zinc-500">{{ $index + 1 }}</flux:table.cell>
                        <flux:table.cell class="font-medium text-zinc-800 dark:text-white">
                            {{ $asset->itemInfo->name ?? '-' }}
                            @if($asset->itemInfo?->brand)
                                <span class="block text-xs text-zinc-400">{{ $asset->itemInfo->brand }}</span>
                            @endif
                        </flux:table.cell>
                        <flux:table.cell class="font-mono text-xs">{{ $asset->serial_number ?? '-' }}</flux:table.cell>
                        <flux:table.cell class="text-xs">{{ $asset->pic->name ?? '-' }}</flux:table.cell>
                        <flux:table.cell class="text-xs">{{ $asset->source_fund ?? '-' }}</flux:table.cell>
                        <flux:table.cell>
                            <flux:badge size="sm" color="{{ $asset->condition == 'baik' ? 'green' : 'orange' }}"
                                inset="top bottom">
                                {{ strtoupper(str_replace('_', ' ', $asset->condition)) }}
                            </flux:badge>
                        </flux:table.cell>
                    </flux:table.row>
                @empty
                    <flux:table.row>
                        <flux:table.cell colspan="6" class="text-center py-8 text-zinc-500 italic">
                            Tidak ada aset yang sesuai di ruangan ini.
                        </flux:table.cell>
                    </flux:table.row>
                @endforelse
            </flux:table.rows>
        </flux:table>
    </div>

    {{-- MODAL LIGHTBOX FOTO --}}
    <flux:modal name="photo-lightbox-modal" class="md:w-[750px]">
        @if($previewPhoto)
            <div class="space-y-4">
                <flux:heading size="lg">Foto Ruangan — {{ $room->name }}</flux:heading>
                <img src="{{ $previewPhoto }}" alt="Preview Foto Ruangan" class="w-full max-h-[70vh] object-contain rounded-lg" />
                <div class="flex justify-end">
                    <flux:button x-on:click="$flux.modal('photo-lightbox-modal').close()">Tutup</flux:button>
                </div>
            </div>
        @endif
    </flux:modal>

    {{-- MODAL QR CODE RUANGAN --}}
    <flux:modal name="room-detail-qr-modal" class="md:w-[420px]">
        @php
            $logoPath = public_path('images/LogoSMKN7BE.png');
            $logoBase64 = file_exists($logoPath)
                ? 'data:image/png;base64,' . base64_encode(file_get_contents($logoPath))
                : null;
        @endphp

        <div class="space-y-5 text-center" x-data="{
            printQr() {
                const area = this.$refs.qrPrintable;
                if (!area) return;

                const win = window.open('', '_blank', 'width=820,height=900');
                if (!win) {
                    alert('Izinkan pop-up di browser untuk mencetak QR Code.');
                    return;
                }

                win.document.open();
                win.document.write(`
                    <!DOCTYPE html>
                    <html lang='id'>
                    <head>
                        <meta charset='UTF-8'>
                        <title>Label QR Ruangan - {{ addslashes($room->name) }}</title>
                        <style>
                            @page { size: A4 portrait; margin: 15mm; }
                            * { box-sizing: border-box; }
                            body { font-family: Arial, Helvetica, sans-serif; margin: 0; padding: 0; color: #111827; background: #fff; }
                            .sheet { width: 100%; min-height: 250mm; display: flex; flex-direction: column; align-items: center; padding-top: 8mm; }
                            .sticker { width: 110mm; border: 2px solid #111827; border-radius: 10px; padding: 18px 20px; text-align: center; }
                            .sticker-header { display: flex; align-items: center; justify-content: center; gap: 10px; border-bottom: 1.5px solid #e5e7eb; padding-bottom: 10px; margin-bottom: 12px; }
                            .sticker-header img { width: 34px; height: 34px; object-fit: contain; }
                            .school-name { font-size: 11px; font-weight: 700; letter-spacing: 0.08em; text-transform: uppercase; color: #374151; text-align: left; }
                            .sub-label { font-size: 9px; color: #6b7280; text-align: left; margin-top: 1px; }
                            .room-title { font-size: 18px; font-weight: 800; color: #111827; margin: 6px 0 12px 0; }
                            .qr-box { display: inline-flex; padding: 10px; border: 1px dashed #9ca3af; border-radius: 8px; }
                            .qr-box svg { width: 190px !important; height: 190px !important; display: block; }
                            .scan-caption { font-size: 10px; font-weight: 600; color: #374151; margin-top: 12px; }
                            .url-text { font-size: 8.5px; color: #6b7280; margin-top: 4px; word-break: break-all; }
                        </style>
                    </head>
                    <body>
                        <div class='sheet'>
                            <div class='sticker'>
                                <div class='sticker-header'>
                                    @if($logoBase64)<img src='{{ $logoBase64 }}' alt='Logo'>@endif
                                    <div>
                                        <div class='school-name'>SMKN 7 BALEENDAH</div>
                                        <div class='sub-label'>Transparansi Inventaris Ruangan</div>
                                    </div>
                                </div>
                                <div class='room-title'>{{ $room->name }}</div>
                                <div class='qr-box'>${area.querySelector('.qr-svg-wrap')?.innerHTML ?? ''}</div>
                                <div class='scan-caption'>Scan QR Code untuk melihat daftar isi ruangan</div>
                                <div class='url-text'>{{ route('rooms.public', $room->id) }}</div>
                            </div>
                        </div>
                    </body>
                    </html>
                `);
                win.document.close();
                win.focus();
                setTimeout(() => { win.print(); }, 300);
            }
        }">
            <div>
                <flux:heading size="lg">QR Code Ruangan</flux:heading>
                <flux:subheading>Scan untuk melihat daftar isi ruangan</flux:subheading>
            </div>

            <div x-ref="qrPrintable" class="p-5 bg-white text-zinc-900 rounded-xl border border-zinc-200 inline-block mx-auto">
                <p class="text-[11px] font-bold tracking-wider uppercase text-zinc-500">SMKN 7 BALEENDAH</p>
                <p class="text-base font-extrabold mt-0.5 mb-3">{{ $room->name }}</p>
                <div class="qr-svg-wrap flex justify-center">
                    {!! $room->getQrCodeSvg(200) !!}
                </div>
                <p class="text-[10px] text-zinc-500 mt-2 break-all">{{ route('rooms.public', $room->id) }}</p>
            </div>

            <div class="flex justify-end gap-2 pt-2">
                <flux:button x-on:click="$flux.modal('room-detail-qr-modal').close()">Tutup</flux:button>
                <flux:button variant="primary" icon="printer" x-on:click="printQr()">Cetak A4</flux:button>
            </div>
        </div>
    </flux:modal>
</div>