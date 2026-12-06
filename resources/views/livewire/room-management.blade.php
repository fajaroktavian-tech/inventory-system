<div class="p-6">
    <div class="flex items-center gap-3 mb-1">
        <flux:icon name="home-modern" variant="outline" class="text-zinc-500" />
        <flux:heading size="xl" level="1">Kelola Data Ruangan</flux:heading>
    </div>
    <flux:subheading>Daftar ruangan atau lokasi penyimpanan aset di lingkungan sekolah.</flux:subheading>

    <div class="flex justify-between mt-8 mb-4">
        <flux:input wire:model.live="search" icon="magnifying-glass" placeholder="Cari ruangan..." class="max-w-xs" />
        <div class="flex gap-2">
            <flux:button icon="question-mark-circle" wire:click="$set('isRoomGuideOpen', true)" variant="ghost">Panduan
            </flux:button>
            <flux:button variant="primary" color="green" icon="plus" wire:click="create">Tambah Ruangan</flux:button>
        </div>
    </div>

    @if (session()->has('message'))
        <div class="p-3 mb-4 text-sm text-white bg-green-500 rounded-lg shadow-sm flex items-center gap-2">
            <flux:icon name="check-circle" variant="mini" />
            {{ session('message') }}
        </div>
    @endif

    @if (session()->has('error'))
        <div class="p-3 mb-4 text-sm text-white bg-red-600 rounded-lg shadow-sm flex items-center gap-2">
            <flux:icon name="exclamation-triangle" variant="mini" />
            {{ session('error') }}
        </div>
    @endif

    <flux:table>
        <flux:table.columns>
            <flux:table.column width="50px">No</flux:table.column>
            <flux:table.column>Nama Ruangan / Lokasi</flux:table.column>
            <flux:table.column>Jumlah Aset</flux:table.column>
            <flux:table.column>Aksi</flux:table.column>
        </flux:table.columns>

        <flux:table.rows>
            @forelse($rooms as $room)
                <flux:table.row :key="$room->id">
                    <flux:table.cell>
                        <span
                            class="text-zinc-500">{{ ($rooms->currentPage() - 1) * $rooms->perPage() + $loop->iteration }}</span>
                    </flux:table.cell>

                    <flux:table.cell>
                        <div class="flex items-center gap-2">
                            <div class="w-8 h-8 rounded-lg bg-zinc-100 dark:bg-zinc-800 flex items-center justify-center">
                                <flux:icon name="map-pin" variant="micro" class="text-zinc-500" />
                            </div>
                            <div>
                                <a href="{{ route('rooms.show', $room->id) }}" wire:navigate
                                    class="font-semibold text-zinc-800 dark:text-white hover:underline">
                                    {{ $room->name }}
                                </a>
                                <p class="text-xs text-zinc-500">PIC: {{ $room->pic->name ?? '-' }}</p>
                            </div>
                        </div>
                    </flux:table.cell>

                    <flux:table.cell>
                        <div class="flex flex-wrap items-center gap-1.5">
                            <flux:badge size="sm" color="zinc" inset="top bottom">
                                {{ $room->assets_count }} Unit
                            </flux:badge>

                            @if($room->good_assets_count > 0)
                                <flux:badge size="sm" color="green" variant="subtle" inset="top bottom">
                                    Baik: {{ $room->good_assets_count }}
                                </flux:badge>
                            @endif

                            @if($room->issue_assets_count > 0)
                                <flux:badge size="sm" color="orange" variant="subtle" inset="top bottom">
                                    Rusak/Maint: {{ $room->issue_assets_count }}
                                </flux:badge>
                            @endif
                        </div>
                    </flux:table.cell>

                    <flux:table.cell>
                        {{-- Tombol Edit, Hapus, Eye, dan QR Code tetap sama --}}
                        <div class="flex justify gap-2">
                            <flux:button variant="filled" size="sm" icon="pencil-square" wire:click="edit({{ $room->id }})"
                                style="background-color: #f59e0b; color: white; border: none;">
                            </flux:button>

                            <flux:button variant="filled" size="sm" icon="trash" wire:click="delete({{ $room->id }})"
                                wire:confirm="Hapus ruangan ini? Ruangan hanya bisa dihapus jika tidak memiliki aset."
                                style="background-color: #f43f5e; color: white; border: none;">
                            </flux:button>
                            <flux:button variant="ghost" size="sm" icon="eye" :href="route('rooms.show', $room->id)"
                                wire:navigate title="Detail Ruangan" />
                            <flux:button variant="ghost" size="sm" icon="qr-code" wire:click="showQr({{ $room->id }})"
                                title="Cetak QR Ruangan" />
                        </div>
                    </flux:table.cell>
                </flux:table.row>
            @empty
                <flux:table.row>
                    <flux:table.cell colspan="4" class="text-center py-10">
                        <div class="flex flex-col items-center">
                            <flux:icon name="magnifying-glass" class="mb-2 text-zinc-300" size="xl" />
                            <p class="text-zinc-500">Tidak ada data ruangan ditemukan.</p>
                        </div>
                    </flux:table.cell>
                </flux:table.row>
            @endforelse
        </flux:table.rows>
    </flux:table>

    <div class="mt-4">
        {{ $rooms->links() }}
    </div>

    {{-- MODAL FORM RUANGAN --}}
    <flux:modal wire:model="isModalOpen" class="md:w-[400px]">
        <form wire:submit="store" class="space-y-6">
            <div>
                <flux:heading size="lg">{{ $roomId ? 'Update Ruangan' : 'Tambah Ruangan Baru' }}</flux:heading>
                <flux:subheading>Pastikan nama ruangan spesifik (misal: Lab RPL 1).</flux:subheading>
            </div>

            <flux:input label="Nama Ruangan" wire:model="name" placeholder="Contoh: Lab Komputer 1, TU, dll"
                icon="home-modern" />

            <div class="flex gap-2">
                <flux:spacer />
                <flux:button variant="ghost" wire:click="$set('isModalOpen', false)">Batal</flux:button>
                <flux:button type="submit" variant="primary">Simpan Ruangan</flux:button>
            </div>
        </form>
    </flux:modal>

    <flux:modal name="room-assets-modal" class="md:w-[800px]">
        @if($selectedRoom)
            <div class="space-y-6">
                <div class="flex justify-between items-start">
                    <div>
                        <flux:heading size="lg">Inventaris: {{ $selectedRoom->name }}</flux:heading>
                        <flux:subheading>Daftar seluruh unit aset yang berada di lokasi ini.</flux:subheading>
                    </div>
                </div>

                {{-- Ringkasan Kondisi di Ruangan --}}
                <div class="grid grid-cols-2 md:grid-cols-4 gap-4">
                    <div class="p-3 border rounded-lg bg-zinc-50 dark:bg-zinc-900">
                        <p class="text-xs text-zinc-500">Total Unit</p>
                        <p class="text-xl font-bold">{{ $selectedRoom->assets->count() }}</p>
                    </div>
                    <div class="p-3 border rounded-lg border-green-200 bg-green-50 dark:bg-green-950/20">
                        <p class="text-xs text-green-600">Kondisi Baik</p>
                        <p class="text-xl font-bold text-green-700">
                            {{ $selectedRoom->assets->where('condition', 'baik')->count() }}
                        </p>
                    </div>
                    <div class="p-3 border rounded-lg border-orange-200 bg-orange-50 dark:bg-orange-950/20">
                        <p class="text-xs text-orange-600">Rusak/Maintenance</p>
                        <p class="text-xl font-bold text-orange-700">
                            {{ $selectedRoom->assets->where('condition', '!=', 'baik')->count() }}
                        </p>
                    </div>
                    <div class="p-3 border rounded-lg border-blue-200 bg-blue-50 dark:bg-blue-950/20">
                        <p class="text-xs text-blue-600 italic">Nilai Total Aset</p>
                        <p class="text-lg font-black text-blue-800 dark:text-blue-400">
                            Rp {{ number_format($totalValue, 0, ',', '.') }}
                        </p>
                    </div>
                </div>

                {{-- Tabel Daftar Barang --}}
                <div class="max-h-[400px] overflow-y-auto">
                    <flux:table>
                        <flux:table.columns>
                            <flux:table.column>Nama Barang</flux:table.column>
                            <flux:table.column>No. Seri (SN)</flux:table.column>
                            <flux:table.column>PIC</flux:table.column>
                            <flux:table.column>Kondisi</flux:table.column>
                        </flux:table.columns>
                        <flux:table.rows>
                            @forelse($selectedRoom->assets as $asset)
                                <flux:table.row>
                                    <flux:table.cell class="font-medium text-zinc-800 dark:text-white">
                                        {{ $asset->itemInfo->name }}
                                    </flux:table.cell>
                                    <flux:table.cell class="text-xs">
                                        {{ $asset->serial_number ?? '-' }}
                                    </flux:table.cell>
                                    <flux:table.cell class="text-xs">
                                        {{ $asset->pic->name ?? '-' }}
                                    </flux:table.cell>
                                    <flux:table.cell>
                                        <flux:badge size="sm" color="{{ $asset->condition == 'baik' ? 'green' : 'orange' }}"
                                            inset="top bottom">
                                            {{ strtoupper(str_replace('_', ' ', $asset->condition)) }}
                                        </flux:badge>
                                    </flux:table.cell>
                                </flux:table.row>
                            @empty
                                <flux:table.row>
                                    <flux:table.cell colspan="4" class="text-center py-4 text-zinc-500 italic">
                                        Belum ada aset di ruangan ini.
                                    </flux:table.cell>
                                </flux:table.row>
                            @endforelse
                        </flux:table.rows>
                    </flux:table>
                </div>

                <div class="flex mt-6">
                    <flux:spacer />
                    <a href="{{ route('print.room.dir', $selectedRoom->id) }}" target="_blank"
                        class="inline-flex items-center px-4 py-2 bg-zinc-800 text-white rounded-lg text-sm font-medium hover:bg-zinc-700">
                        <flux:icon name="printer" class="mr-2" />
                        Cetak DIR (PDF)
                    </a>
                </div>
            </div>
        @endif
    </flux:modal>

    {{-- AREA CETAK TERSEMBUNYI --}}
    <div id="printable-dir" class="hidden">
        <style>
            @media print {
                body * {
                    visibility: hidden;
                }

                #printable-dir,
                #printable-dir * {
                    visibility: visible;
                }

                #printable-dir {
                    position: absolute;
                    left: 0;
                    top: 0;
                    width: 100%;
                    padding: 20px;
                }

                table {
                    width: 100%;
                    border-collapse: collapse;
                    margin-top: 20px;
                }

                th,
                td {
                    border: 1px solid #000;
                    padding: 8px;
                    text-align: left;
                }
            }
        </style>
        <h2 style="text-align: center;">DAFTAR INVENTARIS RUANGAN: {{ $selectedRoom?->name }}</h2>
        <table>
            <thead>
                <tr>
                    <th>Nama Barang</th>
                    <th>SN</th>
                    <th>Kondisi</th>
                </tr>
            </thead>
            <tbody>
                @foreach($selectedRoom?->assets ?? [] as $asset)
                    <tr>
                        <td>{{ $asset->itemInfo->name }}</td>
                        <td>{{ $asset->serial_number ?? '-' }}</td>
                        <td>{{ strtoupper(str_replace('_', ' ', $asset->condition)) }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>

    <flux:modal wire:model="isRoomGuideOpen" class="md:w-[600px]">
        <div class="space-y-6">
            <flux:heading size="lg">Panduan Kelola Ruangan</flux:heading>

            <div class="space-y-4 text-sm text-zinc-600 dark:text-zinc-300">
                <p>Halaman ini berfungsi untuk mendata lokasi fisik aset di lingkungan sekolah.</p>

                <ul class="list-decimal list-inside space-y-2">
                    <li><strong>Naming Convention:</strong> Gunakan nama yang spesifik dan mudah dikenali (Contoh: "Lab
                        RPL 1" atau "TU - Lantai 2") agar memudahkan saat proses mutasi barang.</li>
                    <li><strong>Melihat Isi Ruangan:</strong> Klik ikon <strong>Mata (Eye)</strong> pada baris ruangan
                        untuk melihat detail daftar barang yang tersimpan di ruangan tersebut.</li>
                    <li><strong>Statistik Ruangan:</strong> Di dalam modal detail, Anda bisa memantau kondisi barang
                        (Baik/Rusak) dan total nilai aset secara real-time.</li>
                    <li><strong>Dokumentasi (DIR):</strong> Anda dapat menggunakan tombol <strong>Cetak DIR</strong>
                        untuk mendapatkan Daftar Inventaris Ruangan (DIR) dalam format A4, yang berguna untuk penempelan
                        daftar barang di pintu ruangan.</li>
                    <li><strong>Data Kaitan:</strong> Berhati-hatilah saat menghapus ruangan; pastikan aset yang ada di
                        dalamnya sudah dipindahkan ke lokasi lain agar data tidak hilang.</li>
                </ul>

                <div class="p-4 bg-zinc-50 dark:bg-zinc-800 rounded-lg border border-zinc-200">
                    <flux:heading size="sm" class="text-zinc-800 dark:text-zinc-100">Tips Operasional:</flux:heading>
                    <p class="mt-1 text-xs">Selalu perbarui daftar ini jika sekolah melakukan penambahan ruangan baru
                        atau perubahan fungsi ruangan agar pelaporan aset tetap akurat.</p>
                </div>
            </div>

            <div class="flex justify-end">
                <flux:button variant="primary" wire:click="$set('isRoomGuideOpen', false)">Mengerti</flux:button>
            </div>
        </div>
    </flux:modal>

    <flux:modal name="room-qr-modal" class="md:w-[420px]">
        @if($selectedRoom)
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
                                <title>Label QR Ruangan - {{ addslashes($selectedRoom->name) }}</title>
                                <style>
                                    @page {
                                        size: A4 portrait;
                                        margin: 15mm;
                                    }
                                    * {
                                        box-sizing: border-box;
                                    }
                                    body {
                                        font-family: Arial, Helvetica, sans-serif;
                                        margin: 0;
                                        padding: 0;
                                        color: #111827;
                                        background: #ffffff;
                                    }
                                    .sheet {
                                        width: 100%;
                                        min-height: 250mm;
                                        display: flex;
                                        flex-direction: column;
                                        align-items: center;
                                        justify-content: flex-start;
                                        padding-top: 8mm;
                                    }
                                    .sticker {
                                        width: 110mm;
                                        border: 2px solid #111827;
                                        border-radius: 10px;
                                        padding: 18px 20px;
                                        text-align: center;
                                        background: #ffffff;
                                    }
                                    .sticker-header {
                                        display: flex;
                                        align-items: center;
                                        justify-content: center;
                                        gap: 10px;
                                        border-bottom: 1.5px solid #e5e7eb;
                                        padding-bottom: 10px;
                                        margin-bottom: 12px;
                                    }
                                    .sticker-header img {
                                        width: 34px;
                                        height: 34px;
                                        object-fit: contain;
                                    }
                                    .school-name {
                                        font-size: 11px;
                                        font-weight: 700;
                                        letter-spacing: 0.08em;
                                        text-transform: uppercase;
                                        color: #374151;
                                        text-align: left;
                                    }
                                    .sub-label {
                                        font-size: 9px;
                                        color: #6b7280;
                                        text-align: left;
                                        margin-top: 1px;
                                    }
                                    .room-title {
                                        font-size: 18px;
                                        font-weight: 800;
                                        color: #111827;
                                        margin: 6px 0 12px 0;
                                        word-break: break-word;
                                    }
                                    .qr-box {
                                        display: inline-flex;
                                        align-items: center;
                                        justify-content: center;
                                        padding: 10px;
                                        border: 1px dashed #9ca3af;
                                        border-radius: 8px;
                                        background: #ffffff;
                                    }
                                    .qr-box svg {
                                        width: 190px !important;
                                        height: 190px !important;
                                        display: block;
                                    }
                                    .scan-caption {
                                        font-size: 10px;
                                        font-weight: 600;
                                        color: #374151;
                                        margin-top: 12px;
                                    }
                                    .url-text {
                                        font-size: 8.5px;
                                        color: #6b7280;
                                        margin-top: 4px;
                                        word-break: break-all;
                                    }
                                    .cut-hint {
                                        margin-top: 10px;
                                        font-size: 9px;
                                        color: #9ca3af;
                                    }
                                    @media print {
                                        .cut-hint {
                                            display: none;
                                        }
                                    }
                                </style>
                            </head>
                            <body>
                                <div class='sheet'>
                                    <div class='sticker'>
                                        <div class='sticker-header'>
                                            @if($logoBase64)
                                                <img src='{{ $logoBase64 }}' alt='Logo'>
                                            @endif
                                            <div>
                                                <div class='school-name'>SMKN 7 BALEENDAH</div>
                                                <div class='sub-label'>Transparansi Inventaris Ruangan</div>
                                            </div>
                                        </div>
                                        <div class='room-title'>{{ $selectedRoom->name }}</div>
                                        <div class='qr-box'>
                                            ${area.querySelector('.qr-svg-wrap')?.innerHTML ?? ''}
                                        </div>
                                        <div class='scan-caption'>Scan QR Code untuk melihat daftar isi ruangan</div>
                                    </div>
                                    <div class='cut-hint'>Ukuran label: 110mm pada kertas A4 (Potret)</div>
                                </div>
                            </body>
                            </html>
                        `);
                        win.document.close();
                        win.focus();

                        setTimeout(() => {
                            win.print();
                        }, 300);
                    }
                }">
                <div>
                    <flux:heading size="lg">QR Code Ruangan</flux:heading>
                    <flux:subheading>Scan untuk melihat daftar isi ruangan</flux:subheading>
                </div>

                <div x-ref="qrPrintable"
                    class="p-5 bg-white text-zinc-900 rounded-xl border border-zinc-200 inline-block mx-auto">
                    <p class="text-[11px] font-bold tracking-wider uppercase text-zinc-500">SMKN 7 BALEENDAH</p>
                    <p class="text-base font-extrabold mt-0.5 mb-3">{{ $selectedRoom->name }}</p>
                    <div class="qr-svg-wrap flex justify-center">
                        {!! $selectedRoom->getQrCodeSvg(200) !!}
                    </div>
                    <p class="text-[10px] text-zinc-500 mt-2 break-all">{{ route('rooms.public', $selectedRoom->id) }}</p>
                </div>

                <div class="flex justify-end gap-2 pt-2">
                    <flux:button variant="primary" color="blue" icon="printer" x-on:click="printQr()">
                        Cetak A4
                    </flux:button>
                </div>
            </div>
        @endif
    </flux:modal>
</div>