<div class="p-6 lg:p-8 max-w-[1600px] mx-auto">
    <div class="flex items-center justify-between gap-4 mb-8">
        <div>
            <flux:heading size="xl">{{ __('Daftar Laporan Masuk') }}</flux:heading>
            <flux:subheading>{{ __('Kelola dan pantau status laporan kerusakan fasilitas dari warga sekolah.') }}
            </flux:subheading>
        </div>
    </div>

    {{-- --- FILTER & SEARCH CARD (SUDAH DIRAPIHKAN) --- --}}
    <div
        class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-[1fr,auto,auto,auto] gap-4 mb-6 p-5 bg-white dark:bg-zinc-900 rounded-xl border border-zinc-200 dark:border-zinc-700 shadow-sm items-end">

        {{-- 1. Input Pencarian (Paling Lebar di Desktop) --}}
        <div class="relative col-span-1 sm:col-span-2 lg:col-span-1">
            <flux:input wire:model.live.debounce.300ms="search" icon="magnifying-glass"
                placeholder="{{ __('Cari fasilitas atau pelapor...') }}" class="w-full" />
        </div>

        {{-- 2. Filter Status --}}
        <div class="col-span-1">
            <flux:select wire:model.live="statusFilter" placeholder="{{ __('Semua Status') }}" class="w-full lg:w-40">
                <option value="">{{ __('Semua Status') }}</option>
                <option value="pending">{{ __('Menunggu') }}</option>
                <option value="process">{{ __('Dikerjakan') }}</option>
                <option value="done">{{ __('Selesai') }}</option>
                <option value="rejected">{{ __('Ditolak') }}</option>
            </flux:select>
        </div>

        {{-- 3. Filter Tanggal (Dari & Sampai) --}}
        <div class="col-span-1 grid grid-cols-2 gap-3">
            <div class="flex items-center gap-2">
                <flux:label class="text-sm font-medium text-zinc-500 dark:text-zinc-400 whitespace-nowrap">
                    {{ __('Dari:') }}</flux:label>
                <flux:input type="date" wire:model.live="dateStart" class="w-full" />
            </div>
            <div class="flex items-center gap-2">
                <flux:label class="text-sm font-medium text-zinc-500 dark:text-zinc-400 whitespace-nowrap">
                    {{ __('Sampai:') }}</flux:label>
                <flux:input type="date" wire:model.live="dateEnd" class="w-full" />
            </div>
        </div>

        <div class="col-span-1 flex gap-2 justify-end sm:justify-start lg:justify-end pt-3 sm:pt-0">
            <flux:button as="a"
                href="{{ route('maintenance.export-excel', ['dateStart' => $dateStart, 'dateEnd' => $dateEnd, 'statusFilter' => $statusFilter]) }}"
                target="_blank" variant="primary" color="emerald" icon="document-arrow-down"
                class="text-black-700 dark:text-emerald-400 hover:bg-emerald-50 dark:hover:bg-emerald-950/30 border-emerald-200 dark:border-emerald-800 flex-grow sm:flex-grow-0"
                title="{{ __('Export Excel') }}">
            </flux:button>

            <flux:button as="a"
                href="{{ route('maintenance.export-pdf-rekap', ['dateStart' => $dateStart, 'dateEnd' => $dateEnd, 'statusFilter' => $statusFilter]) }}"
                target="_blank" color="red" variant="primary" icon="document-text"
                class="text-black-700 dark:text-red-400 hover:bg-red-50 dark:hover:bg-red-950/30 border-red-200 dark:border-red-800 flex-grow sm:flex-grow-0"
                title="{{ __('Cetak Rekap PDF') }}">
            </flux:button>
        </div>
    </div>
    {{-- ---------------------------------------------------- --}}

    {{-- Tabel Data (Flux Table) - Tidak Ada Perubahan --}}
    <div
        class="bg-white dark:bg-zinc-900 rounded-xl border border-zinc-200 dark:border-zinc-700 shadow-sm overflow-x-auto">
        <flux:table :paginate="$maintenances">
            {{-- ... (Isi kolom dan baris tabel tetap sama) ... --}}
            <flux:table.columns>
                <flux:table.column sortable>{{ __('ID Tiket') }}</flux:table.column>
                <flux:table.column sortable>{{ __('Pelapor') }}</flux:table.column>
                <flux:table.column sortable>{{ __('Fasilitas/Area') }}</flux:table.column>
                <flux:table.column sortable>{{ __('Ruangan') }}</flux:table.column>
                <flux:table.column sortable>{{ __('Tanggal Lapor') }}</flux:table.column>
                <flux:table.column sortable>{{ __('Status') }}</flux:table.column>
                <flux:table.column class="text-right">{{ __('Aksi') }}</flux:table.column>
            </flux:table.columns>

            <flux:table.rows>
                @forelse ($maintenances as $ticket)
                    <flux:table.row wire:key="ticket-{{ $ticket->id }}">
                        <flux:table.cell class="font-mono text-xs text-zinc-600 dark:text-zinc-400">
                            #{{ strtoupper(substr($ticket->id, -6)) }}
                        </flux:table.cell>

                        <flux:table.cell>
                            <div class="flex items-center gap-3">
                                <flux:avatar name="{{ $ticket->user->name ?? '?' }}" size="sm" />
                                <div>
                                    <div class="font-medium text-zinc-950 dark:text-white">
                                        {{ $ticket->user->name ?? __('User Dihapus') }}</div>
                                    <div class="text-sm text-zinc-600 dark:text-zinc-400">{{ $ticket->user->email ?? '-' }}
                                    </div>
                                </div>
                            </div>
                        </flux:table.cell>

                        <flux:table.cell>
                            <div class="font-medium text-zinc-950 dark:text-white line-clamp-2">
                                {{ $ticket->facility_name }}
                            </div>
                            <div class="text-sm text-zinc-600 dark:text-zinc-400 line-clamp-1"
                                title="{{ $ticket->damage_description }}">
                                {{ Str::limit($ticket->damage_description, 60) }}
                            </div>
                        </flux:table.cell>

                        <flux:table.cell class="text-zinc-600 dark:text-zinc-400">
                            {{ $ticket->room->name ?? '-' }}
                        </flux:table.cell>

                        <flux:table.cell class="text-sm text-zinc-600 dark:text-zinc-400"
                            title="{{ $ticket->created_at->translatedFormat('d M Y H:i') }}">
                            {{ $ticket->created_at->format('d/m/Y') }}
                        </flux:table.cell>

                        <flux:table.cell>
                            <flux:badge color="{{ $this->getStatusColor($ticket->status) }}" size="sm" variant="soft"
                                inset="top bottom">
                                {{ $this->getStatusLabel($ticket->status) }}
                            </flux:badge>
                        </flux:table.cell>

                        <flux:table.cell class="text-right flex items-center justify-end gap-2">
                            {{-- Dropdown Ubah Status --}}
                            <flux:dropdown>
                                <flux:button icon="chevron-down" icon-trailing="chevron-down" size="sm" variant="subtle"
                                    inset="top bottom">
                                    {{ __('Ubah Status') }}
                                </flux:button>

                                <flux:menu>
                                    <flux:menu.item wire:click="updateStatus('{{ $ticket->id }}', 'pending')"
                                        class="text-amber-600">
                                        {{ __('Set Menunggu') }}
                                    </flux:menu.item>
                                    <flux:menu.item wire:click="updateStatus('{{ $ticket->id }}', 'process')"
                                        class="text-sky-600">
                                        {{ __('Set Dikerjakan') }}
                                    </flux:menu.item>
                                    <flux:menu.item wire:click="updateStatus('{{ $ticket->id }}', 'done')"
                                        class="text-emerald-600">
                                        {{ __('Set Selesai') }}
                                    </flux:menu.item>
                                    <flux:menu.item wire:click="updateStatus('{{ $ticket->id }}', 'rejected')"
                                        class="text-red-600">
                                        {{ __('Tolak Laporan') }}
                                    </flux:menu.item>
                                </flux:menu>
                            </flux:dropdown>

                            <flux:button size="sm" variant="ghost" icon="eye" wire:click="viewDetails('{{ $ticket->id }}')"
                                title="{{ __('Lihat Detail Lengkap') }}"></flux:button>
                        </flux:table.cell>
                    </flux:table.row>
                @empty
                    <flux:table.row>
                        <flux:table.cell colspan="7" class="text-center py-12 text-zinc-500 dark:text-zinc-400">
                            <flux:icon.document-magnifying-glass class="w-12 h-12 mx-auto mb-4 opacity-50" />
                            {{ __('Belum ada laporan kerusakan yang sesuai kriteria.') }}
                        </flux:table.cell>
                    </flux:table.row>
                @endforelse
            </flux:table.rows>
        </flux:table>
    </div>

    <flux:modal wire:model="modalDetails" name="modal-details" class="md:max-w-4xl p-8 space-y-6">
        @if ($selectedTicket)
            {{-- Header Modal --}}
            <div class="flex items-center justify-between gap-4">
                <div>
                    <flux:heading size="lg">{{ __('Detail Laporan Kerusakan') }}</flux:heading>
                    <flux:subheading class="font-mono text-sm">
                        #{{ strtoupper(substr($selectedTicket->id, -6)) }} - Dibuat pada
                        {{ $selectedTicket->created_at->translatedFormat('d M Y H:i') }}
                    </flux:subheading>
                </div>
                <flux:badge color="{{ $this->getStatusColor($selectedTicket->status) }}" size="lg">
                    {{ $this->getStatusLabel($selectedTicket->status) }}
                </flux:badge>
            </div>

            {{-- Grid Informasi Utama --}}
            <div class="grid grid-cols-1 md:grid-cols-3 gap-6 border-t border-b border-zinc-100 dark:border-zinc-700 py-6">
                {{-- Informasi Pelapor --}}
                <div
                    class="col-span-1 space-y-3 bg-zinc-50 dark:bg-zinc-800/50 p-5 rounded-lg border border-zinc-100 dark:border-zinc-700">
                    <flux:heading level="4">{{ __('Informasi Pelapor') }}</flux:heading>
                    <div class="flex items-center gap-3">
                        <flux:avatar name="{{ $selectedTicket->user->name ?? '?' }}" size="lg" />
                        <div>
                            <div class="font-semibold text-zinc-950 dark:text-white">
                                {{ $selectedTicket->user->name ?? __('User Dihapus') }}</div>
                            <div class="text-sm text-zinc-600 dark:text-zinc-400">{{ $selectedTicket->user->email ?? '-' }}
                            </div>
                        </div>
                    </div>
                    <div
                        class="text-sm text-zinc-600 dark:text-zinc-400 border-t pt-3 mt-3 border-zinc-100 dark:border-zinc-700">
                        <strong class="text-zinc-950 dark:text-white block">{{ __('Peran:') }}</strong>
                        {{ ucfirst($selectedTicket->user->role ?? '-') }}
                    </div>
                </div>

                {{-- Informasi Lokasi & Fasilitas --}}
                <div class="col-span-2 space-y-3 p-5 rounded-lg border border-zinc-100 dark:border-zinc-700">
                    <flux:heading level="4">{{ __('Detail Fasilitas') }}</flux:heading>
                    <div class="flex gap-4">
                        <strong
                            class="text-zinc-950 dark:text-white w-36 flex-shrink-0">{{ __('Nama Fasilitas:') }}</strong>
                        <div class="text-zinc-900 dark:text-zinc-100 font-medium">{{ $selectedTicket->facility_name }}</div>
                    </div>
                    <div class="flex gap-4">
                        <strong
                            class="text-zinc-950 dark:text-white w-36 flex-shrink-0">{{ __('Lokasi Ruangan:') }}</strong>
                        <div class="text-zinc-600 dark:text-zinc-400">{{ $selectedTicket->room->name ?? '-' }}</div>
                    </div>
                    <div class="border-t pt-3 mt-3 border-zinc-100 dark:border-zinc-700">
                        <strong class="text-zinc-950 dark:text-white block mb-2">{{ __('Detail Kerusakan:') }}</strong>
                        <p class="text-zinc-600 dark:text-zinc-400 leading-relaxed whitespace-pre-line">
                            {{ $selectedTicket->damage_description }}</p>
                    </div>
                </div>
            </div>

            {{-- Foto Bukti Kerusakan Awal (Pelapor) --}}
            @if ($selectedTicket->photos && count($selectedTicket->photos) > 0)
                <div class="space-y-3">
                    <flux:heading level="4">{{ __('Foto Bukti Kerusakan (Awal)') }}</flux:heading>
                    <div class="grid grid-cols-2 sm:grid-cols-3 md:grid-cols-4 gap-4">
                        @foreach ($selectedTicket->photos as $photoPath)
                            <div class="relative group aspect-square rounded-lg overflow-hidden border border-zinc-200 dark:border-zinc-600 cursor-zoom-in"
                                wire:click="openPhotoPreview('{{ $photoPath }}')">
                                <img src="{{ asset('storage/' . $photoPath) }}" alt="Foto Kerusakan"
                                    class="w-full h-full object-cover transition-transform duration-300 group-hover:scale-105">
                                <div
                                    class="absolute inset-0 bg-black/20 opacity-0 group-hover:opacity-100 flex items-center justify-center transition-opacity">
                                    <flux:icon.magnifying-glass-plus class="w-8 h-8 text-white" />
                                </div>
                            </div>
                        @endforeach
                    </div>
                </div>
            @endif

            {{-- Bukti & Catatan Perbaikan yang Sudah Tersimpan --}}
            @if ($selectedTicket->repair_note || ($selectedTicket->admin_photos && count($selectedTicket->admin_photos) > 0))
                <div
                    class="space-y-4 p-5 rounded-xl bg-emerald-50/50 dark:bg-emerald-950/20 border border-emerald-200 dark:border-emerald-800">
                    <div class="flex items-center justify-between gap-2">
                        <flux:heading level="4" class="text-emerald-800 dark:text-emerald-300">
                            {{ __('Bukti & Catatan Perbaikan Tersimpan') }}
                        </flux:heading>
                        @if ($selectedTicket->completion_date)
                            <span class="text-xs text-emerald-700 dark:text-emerald-400">
                                {{ __('Selesai:') }} {{ $selectedTicket->completion_date->format('d/m/Y H:i') }}
                            </span>
                        @endif
                    </div>

                    @if ($selectedTicket->repair_note)
                        <p class="text-sm text-zinc-700 dark:text-zinc-300 whitespace-pre-line">
                            {{ $selectedTicket->repair_note }}
                        </p>
                    @endif

                    @if ($selectedTicket->admin_photos && count($selectedTicket->admin_photos) > 0)
                        <div class="grid grid-cols-2 sm:grid-cols-3 md:grid-cols-4 gap-4 pt-1">
                            @foreach ($selectedTicket->admin_photos as $adminPhoto)
                                <div class="relative group aspect-square rounded-lg overflow-hidden border border-emerald-300 dark:border-emerald-700 cursor-zoom-in"
                                    wire:click="openPhotoPreview('{{ $adminPhoto }}')">
                                    <img src="{{ asset('storage/' . $adminPhoto) }}" alt="Bukti Perbaikan"
                                        class="w-full h-full object-cover transition-transform duration-300 group-hover:scale-105">
                                    <div
                                        class="absolute inset-0 bg-black/20 opacity-0 group-hover:opacity-100 flex items-center justify-center transition-opacity">
                                        <flux:icon.magnifying-glass-plus class="w-8 h-8 text-white" />
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    @endif
                </div>
            @endif

            {{-- Form Upload Foto Perbaikan & Catatan (Khusus Admin / Petugas Sarpras) --}}
            @if(in_array(auth()->user()->role, ['admin', 'petugas_sarpras']))
                <div
                    class="space-y-4 p-5 rounded-xl bg-zinc-50 dark:bg-zinc-800/40 border border-zinc-200 dark:border-zinc-700">
                    <flux:heading level="4">{{ __('Input Hasil Perbaikan & Bukti Foto') }}</flux:heading>

                    <flux:textarea wire:model="repairNote" label="{{ __('Catatan Perbaikan') }}"
                        placeholder="{{ __('Contoh: Kabel grounding disambung ulang dan stop kontak diganti baru.') }}"
                        rows="3" />

                    <flux:input type="file" wire:model="adminPhotos" label="{{ __('Upload Foto Bukti Setelah Diperbaiki') }}"
                        multiple accept="image/*" />

                    {{-- Preview sementara foto baru sebelum disimpan --}}
                    @if (!empty($adminPhotos))
                        <div class="grid grid-cols-2 sm:grid-cols-4 gap-3 pt-1">
                            @foreach ($adminPhotos as $tempPhoto)
                                <div class="aspect-square rounded-lg overflow-hidden border border-dashed border-sky-400">
                                    <img src="{{ $tempPhoto->temporaryUrl() }}" alt="Preview Baru" class="w-full h-full object-cover">
                                </div>
                            @endforeach
                        </div>
                    @endif

                    <div class="flex justify-end pt-2">
                        <flux:button wire:click="saveCompletion" variant="primary" icon="check">
                            {{ __('Simpan & Tandai Selesai') }}
                        </flux:button>
                    </div>
                </div>
            @endif

            {{-- Footer Modal dengan Tombol Aksi --}}
            <div class="flex justify-end pt-4 border-t border-zinc-100 dark:border-zinc-700 gap-3 mt-6">
                <flux:button as="a" href="{{ route('maintenance.print-pdf', $selectedTicket->id) }}" target="_blank"
                    variant="primary" icon="printer">
                    {{ __('Cetak Laporan (PDF)') }}
                </flux:button>

                <flux:button variant="ghost" onclick="Flux::modal('modal-details').close()">
                    {{ __('Tutup Detail') }}
                </flux:button>
            </div>
        @else
            <div class="text-center py-12 text-zinc-500">{{ __('Memuat data...') }}</div>
        @endif
    </flux:modal>

    {{-- Modal Preview Foto Lightbox --}}
    <flux:modal wire:model="modalPhotoPreview" name="modal-photo-preview"
        class="p-0 bg-transparent shadow-none max-w-7xl w-auto">
        <div class="relative flex items-center justify-center">
            <button onclick="Flux::modal('modal-photo-preview').close()"
                class="absolute -top-12 -right-12 text-white p-2 rounded-full bg-black/50 hover:bg-black/80 transition">
                <flux:icon.x-mark class="w-6 h-6" />
            </button>
            @if($currentPhotoUrl)
                <img src="{{ $currentPhotoUrl }}" alt="Full Preview"
                    class="max-w-full max-h-[90vh] rounded-lg shadow-2xl object-contain">
            @endif
        </div>
    </flux:modal>
</div>