<div class="p-6 lg:p-8 max-w-[1600px] mx-auto">
    {{-- Header Halaman --}}
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 mb-8">
        <div>
            <flux:heading size="xl">{{ __('Riwayat Laporan Kerusakan Anda') }}</flux:heading>
            <flux:subheading>{{ __('Pantau perkembangan dan hasil perbaikan fasilitas yang telah Anda laporkan.') }}</flux:subheading>
        </div>

        <flux:button :href="route('maintenance.create')" variant="primary" icon="plus" wire:navigate>
            {{ __('Buat Laporan Baru') }}
        </flux:button>
    </div>

    <div class="grid grid-cols-2 lg:grid-cols-4 gap-4 mb-6">
        <div class="p-4 bg-white dark:bg-zinc-900 rounded-xl border border-zinc-200 dark:border-zinc-700 shadow-sm">
            <div class="text-xs font-medium text-zinc-500 dark:text-zinc-400">{{ __('Total Laporan') }}</div>
            <div class="text-2xl font-bold text-zinc-950 dark:text-white mt-1">{{ $stats['total'] }}</div>
        </div>
        <div class="p-4 bg-white dark:bg-zinc-900 rounded-xl border border-zinc-200 dark:border-zinc-700 shadow-sm">
            <div class="text-xs font-medium text-amber-600 dark:text-amber-400">{{ __('Menunggu Verifikasi') }}</div>
            <div class="text-2xl font-bold text-zinc-950 dark:text-white mt-1">{{ $stats['pending'] }}</div>
        </div>
        <div class="p-4 bg-white dark:bg-zinc-900 rounded-xl border border-zinc-200 dark:border-zinc-700 shadow-sm">
            <div class="text-xs font-medium text-sky-600 dark:text-sky-400">{{ __('Sedang Dikerjakan') }}</div>
            <div class="text-2xl font-bold text-zinc-950 dark:text-white mt-1">{{ $stats['process'] }}</div>
        </div>
        <div class="p-4 bg-white dark:bg-zinc-900 rounded-xl border border-zinc-200 dark:border-zinc-700 shadow-sm">
            <div class="text-xs font-medium text-emerald-600 dark:text-emerald-400">{{ __('Selesai Diperbaiki') }}</div>
            <div class="text-2xl font-bold text-zinc-950 dark:text-white mt-1">{{ $stats['done'] }}</div>
        </div>
    </div>

    <div class="grid grid-cols-1 md:grid-cols-[1fr,auto] gap-4 mb-6 p-4 bg-white dark:bg-zinc-900 rounded-xl border border-zinc-200 dark:border-zinc-700 shadow-sm">
        <flux:input
            wire:model.live.debounce.300ms="search"
            icon="magnifying-glass"
            placeholder="{{ __('Cari nama fasilitas atau deskripsi kerusakan...') }}"
            class="w-full"
        />

        <flux:select wire:model.live="statusFilter" class="w-full md:w-52">
            <option value="">{{ __('Semua Status') }}</option>
            <option value="pending">{{ __('Menunggu Verifikasi') }}</option>
            <option value="process">{{ __('Sedang Dikerjakan') }}</option>
            <option value="done">{{ __('Selesai') }}</option>
            <option value="rejected">{{ __('Ditolak') }}</option>
            <option value="cancelled">{{ __('Dibatalkan') }}</option>
        </flux:select>
    </div>

    <div class="bg-white dark:bg-zinc-900 rounded-xl border border-zinc-200 dark:border-zinc-700 shadow-sm overflow-x-auto">
        <flux:table :paginate="$maintenances">
            <flux:table.columns>
                <flux:table.column>{{ __('ID Tiket') }}</flux:table.column>
                <flux:table.column>{{ __('Fasilitas / Kerusakan') }}</flux:table.column>
                <flux:table.column>{{ __('Ruangan') }}</flux:table.column>
                <flux:table.column>{{ __('Tanggal Lapor') }}</flux:table.column>
                <flux:table.column>{{ __('Status') }}</flux:table.column>
                <flux:table.column>{{ __('Tgl Selesai') }}</flux:table.column>
                <flux:table.column class="text-right">{{ __('Aksi') }}</flux:table.column>
            </flux:table.columns>

            <flux:table.rows>
                @forelse ($maintenances as $ticket)
                    <flux:table.row wire:key="history-{{ $ticket->id }}">
                        <flux:table.cell class="font-mono text-xs text-zinc-600 dark:text-zinc-400">
                            #{{ strtoupper(substr($ticket->id, -6)) }}
                        </flux:table.cell>

                        <flux:table.cell>
                            <div class="font-medium text-zinc-950 dark:text-white line-clamp-1">
                                {{ $ticket->facility_name }}
                            </div>
                            <div class="text-sm text-zinc-600 dark:text-zinc-400 line-clamp-1">
                                {{ Str::limit($ticket->damage_description, 65) }}
                            </div>
                        </flux:table.cell>

                        <flux:table.cell class="text-zinc-600 dark:text-zinc-400">
                            {{ $ticket->room->name ?? '-' }}
                        </flux:table.cell>

                        <flux:table.cell class="text-sm text-zinc-600 dark:text-zinc-400">
                            {{ $ticket->created_at->format('d/m/Y H:i') }}
                        </flux:table.cell>

                        <flux:table.cell>
                            <flux:badge color="{{ $this->getStatusColor($ticket->status) }}" size="sm" variant="soft">
                                {{ $this->getStatusLabel($ticket->status) }}
                            </flux:badge>
                        </flux:table.cell>

                        <flux:table.cell class="text-sm text-zinc-600 dark:text-zinc-400">
                            {{ $ticket->completion_date ? $ticket->completion_date->format('d/m/Y') : '-' }}
                        </flux:table.cell>

                        <flux:table.cell class="text-right">
                            <div class="flex items-center justify-end gap-2">
                                <flux:button
                                    size="sm"
                                    variant="subtle"
                                    icon="eye"
                                    wire:click="viewDetails('{{ $ticket->id }}')">
                                    {{ __('Detail') }}
                                </flux:button>

                                @if ($ticket->status === 'pending')
                                    <flux:button
                                        size="sm"
                                        variant="ghost"
                                        icon="x-circle"
                                        class="text-red-600 hover:text-red-700"
                                        wire:click="cancelTicket('{{ $ticket->id }}')"
                                        wire:confirm="{{ __('Batalkan laporan kerusakan ini?') }}"
                                        title="{{ __('Batalkan Laporan') }}">
                                    </flux:button>
                                @endif
                            </div>
                        </flux:table.cell>
                    </flux:table.row>
                @empty
                    <flux:table.row>
                        <flux:table.cell colspan="7" class="text-center py-12 text-zinc-500 dark:text-zinc-400">
                            <flux:icon.clipboard-document-list class="w-12 h-12 mx-auto mb-3 opacity-50" />
                            <div>{{ __('Belum ada riwayat laporan kerusakan.') }}</div>
                        </flux:table.cell>
                    </flux:table.row>
                @endforelse
            </flux:table.rows>
        </flux:table>
    </div>

    <flux:modal wire:model="modalDetails" name="history-modal-details" class="md:max-w-4xl p-8 space-y-6">
        @if ($selectedTicket)
            <div class="flex items-center justify-between gap-4">
                <div>
                    <flux:heading size="lg">{{ __('Detail Laporan Kerusakan') }}</flux:heading>
                    <flux:subheading class="font-mono text-sm">
                        #{{ strtoupper(substr($selectedTicket->id, -6)) }} • Dilaporkan {{ $selectedTicket->created_at->translatedFormat('d M Y H:i') }}
                    </flux:subheading>
                </div>
                <flux:badge color="{{ $this->getStatusColor($selectedTicket->status) }}" size="lg">
                    {{ $this->getStatusLabel($selectedTicket->status) }}
                </flux:badge>
            </div>

            <div class="space-y-3 p-5 rounded-xl bg-zinc-50 dark:bg-zinc-800/50 border border-zinc-200 dark:border-zinc-700">
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <div class="text-xs text-zinc-500 dark:text-zinc-400">{{ __('Fasilitas / Aset') }}</div>
                        <div class="font-semibold text-zinc-950 dark:text-white">{{ $selectedTicket->facility_name }}</div>
                    </div>
                    <div>
                        <div class="text-xs text-zinc-500 dark:text-zinc-400">{{ __('Lokasi Ruangan') }}</div>
                        <div class="font-medium text-zinc-950 dark:text-white">{{ $selectedTicket->room->name ?? '-' }}</div>
                    </div>
                </div>

                <div class="border-t border-zinc-200 dark:border-zinc-700 pt-3">
                    <div class="text-xs text-zinc-500 dark:text-zinc-400 mb-1">{{ __('Deskripsi Kerusakan Anda') }}</div>
                    <p class="text-sm text-zinc-800 dark:text-zinc-200 whitespace-pre-line leading-relaxed">
                        {{ $selectedTicket->damage_description }}
                    </p>
                </div>
            </div>

            @if ($selectedTicket->photos && count($selectedTicket->photos) > 0)
                <div class="space-y-3">
                    <flux:heading level="4">{{ __('Foto Bukti yang Anda Lampirkan') }}</flux:heading>
                    <div class="grid grid-cols-2 sm:grid-cols-3 md:grid-cols-4 gap-4">
                        @foreach ($selectedTicket->photos as $photoPath)
                            <div class="relative group aspect-square rounded-lg overflow-hidden border border-zinc-200 dark:border-zinc-600 cursor-zoom-in"
                                 wire:click="openPhotoPreview('{{ $photoPath }}')">
                                <img src="{{ asset('storage/' . $photoPath) }}" alt="Foto Kerusakan" class="w-full h-full object-cover transition-transform duration-300 group-hover:scale-105">
                                <div class="absolute inset-0 bg-black/20 opacity-0 group-hover:opacity-100 flex items-center justify-center transition-opacity">
                                    <flux:icon.magnifying-glass-plus class="w-8 h-8 text-white" />
                                </div>
                            </div>
                        @endforeach
                    </div>
                </div>
            @endif

            @if ($selectedTicket->status === 'done' || $selectedTicket->repair_note || ($selectedTicket->admin_photos && count($selectedTicket->admin_photos) > 0))
                <div class="space-y-4 p-5 rounded-xl bg-emerald-50/60 dark:bg-emerald-950/20 border border-emerald-200 dark:border-emerald-800">
                    <div class="flex items-center justify-between gap-2">
                        <flux:heading level="4" class="text-emerald-800 dark:text-emerald-300">
                            {{ __('Hasil & Bukti Perbaikan Petugas') }}
                        </flux:heading>
                        @if ($selectedTicket->completion_date)
                            <span class="text-xs font-medium text-emerald-700 dark:text-emerald-400">
                                {{ __('Selesai:') }} {{ $selectedTicket->completion_date->format('d/m/Y H:i') }}
                            </span>
                        @endif
                    </div>

                    @if ($selectedTicket->repair_note)
                        <div>
                            <div class="text-xs text-emerald-700 dark:text-emerald-400 mb-1">{{ __('Catatan Petugas:') }}</div>
                            <p class="text-sm text-zinc-800 dark:text-zinc-200 whitespace-pre-line leading-relaxed">
                                {{ $selectedTicket->repair_note }}
                            </p>
                        </div>
                    @endif

                    @if ($selectedTicket->admin_photos && count($selectedTicket->admin_photos) > 0)
                        <div>
                            <div class="text-xs text-emerald-700 dark:text-emerald-400 mb-2">{{ __('Foto Setelah Diperbaiki:') }}</div>
                            <div class="grid grid-cols-2 sm:grid-cols-3 md:grid-cols-4 gap-4">
                                @foreach ($selectedTicket->admin_photos as $adminPhoto)
                                    <div class="relative group aspect-square rounded-lg overflow-hidden border border-emerald-300 dark:border-emerald-700 cursor-zoom-in"
                                         wire:click="openPhotoPreview('{{ $adminPhoto }}')">
                                        <img src="{{ asset('storage/' . $adminPhoto) }}" alt="Bukti Perbaikan" class="w-full h-full object-cover transition-transform duration-300 group-hover:scale-105">
                                        <div class="absolute inset-0 bg-black/20 opacity-0 group-hover:opacity-100 flex items-center justify-center transition-opacity">
                                            <flux:icon.magnifying-glass-plus class="w-8 h-8 text-white" />
                                        </div>
                                    </div>
                                @endforeach
                            </div>
                        </div>
                    @endif
                </div>
            @elseif ($selectedTicket->status === 'rejected')
                <div class="p-4 rounded-xl bg-red-50 dark:bg-red-950/20 border border-red-200 dark:border-red-800 text-sm text-red-700 dark:text-red-300">
                    {{ __('Laporan ini ditolak oleh petugas Sarpras.') }}
                    @if ($selectedTicket->repair_note)
                        <div class="mt-1 font-medium">{{ __('Alasan:') }} {{ $selectedTicket->repair_note }}</div>
                    @endif
                </div>
            @endif

            <div class="flex justify-end pt-4 border-t border-zinc-100 dark:border-zinc-700 gap-3">
                @if ($selectedTicket->status === 'pending')
                    <flux:button
                        variant="danger"
                        icon="x-circle"
                        wire:click="cancelTicket('{{ $selectedTicket->id }}')"
                        wire:confirm="{{ __('Batalkan laporan kerusakan ini?') }}">
                        {{ __('Batalkan Laporan') }}
                    </flux:button>
                @endif

                <flux:button variant="ghost" onclick="Flux::modal('history-modal-details').close()">
                    {{ __('Tutup') }}
                </flux:button>
            </div>
        @else
            <div class="text-center py-12 text-zinc-500">{{ __('Memuat data...') }}</div>
        @endif
    </flux:modal>

    <flux:modal wire:model="modalPhotoPreview" name="history-modal-photo-preview" class="p-0 bg-transparent shadow-none max-w-7xl w-auto">
        <div class="relative flex items-center justify-center">
            <button onclick="Flux::modal('history-modal-photo-preview').close()" class="absolute -top-12 -right-12 text-white p-2 rounded-full bg-black/50 hover:bg-black/80 transition">
                <flux:icon.x-mark class="w-6 h-6" />
            </button>
            @if ($currentPhotoUrl)
                <img src="{{ $currentPhotoUrl }}" alt="Full Preview" class="max-w-full max-h-[90vh] rounded-lg shadow-2xl object-contain">
            @endif
        </div>
    </flux:modal>
</div>