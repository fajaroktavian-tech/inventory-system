<div class="py-6 max-w-7xl mx-auto px-4 lg:px-8 space-y-6">
    <!-- Header Halaman -->
    <div class="flex flex-col md:flex-row md:items-center justify-between gap-4">
        <div>
            <flux:heading size="xl">Riwayat Pelanggaran Siswa</flux:heading>
            <flux:subheading>
                Ketik nama siswa, NIS, atau RFID UID untuk langsung membuka riwayat dan poin akumulatif siswa.
            </flux:subheading>
        </div>

       @if ($student)
            <div class="flex flex-wrap items-center gap-2">
                <flux:button type="button" wire:click="exportPdf" variant="outline" icon="document-arrow-down">
                    Export PDF
                </flux:button>

                <flux:button type="button" wire:click="exportSuratPanggilan" variant="outline" icon="envelope">
                    Surat Panggilan Ortu
                </flux:button>

                <flux:button :href="route('pelanggaran.catat', ['student_id' => $student->id])" variant="primary" icon="plus" wire:navigate>
                    Catat Pelanggaran
                </flux:button>
            </div>
        @endif

    </div>

    {{-- KOLOM PENCARIAN LANGSUNG SISWA --}}
    <flux:card class="max-w-xl">
        <flux:field>
            <flux:label>Cari Siswa (Nama / NIS / RFID UID)</flux:label>

            <div class="flex items-center gap-2">
                <div class="flex-1">
                    <flux:input
                        type="text"
                        wire:model.live.debounce.250ms="studentSearch"
                        icon="magnifying-glass"
                        placeholder="Ketik nama siswa, NIS, atau scan RFID UID..."
                        autocomplete="off"
                    />
                </div>

                @if ($studentSearch !== '' || $student)
                    <flux:button type="button" wire:click="clearSearch" variant="subtle" icon="x-mark">
                        Bersihkan
                    </flux:button>
                @endif
            </div>
        </flux:field>

        @if (! $student && trim($studentSearch) !== '')
            <div class="mt-2 overflow-hidden rounded-lg border border-zinc-200 bg-white shadow-sm dark:border-zinc-700 dark:bg-zinc-900">
                @forelse ($candidates as $cand)
                    <button
                        type="button"
                        wire:click="pickStudent({{ $cand->id }})"
                        class="flex w-full items-center justify-between gap-3 border-b border-zinc-100 px-3.5 py-2.5 text-left text-xs transition last:border-b-0 hover:bg-zinc-50 dark:border-zinc-800 dark:hover:bg-zinc-800/70"
                    >
                        <div>
                            <div class="font-semibold text-zinc-900 dark:text-white">{{ $cand->name }}</div>
                            <div class="mt-0.5 text-zinc-500 dark:text-zinc-400">
                                NIS: {{ $cand->nis ?? '-' }}
                                @if ($cand->rfid_uid)
                                    &bull; RFID: <span class="font-mono">{{ $cand->rfid_uid }}</span>
                                @endif
                            </div>
                        </div>

                        <flux:badge size="sm" color="zinc">
                            {{ $cand->class?->name ?? '-' }}
                        </flux:badge>
                    </button>
                @empty
                    <div class="px-3.5 py-3 text-xs text-zinc-500 dark:text-zinc-400">
                        Siswa tidak ditemukan.
                    </div>
                @endforelse
            </div>
        @endif
    </flux:card>

    @if (session()->has('message'))
        <div class="rounded-lg border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800 dark:border-emerald-800 dark:bg-emerald-950/60 dark:text-emerald-200">
            {{ session('message') }}
        </div>
    @endif

    @if ($student)
        <!-- Ringkasan Utama Siswa -->
        <div class="grid grid-cols-1 gap-4 sm:grid-cols-3">
            <flux:card class="space-y-1">
                <div class="text-xs font-semibold uppercase tracking-wider text-zinc-500 dark:text-zinc-400">
                    Identitas Siswa
                </div>
                <div class="text-base font-bold text-zinc-900 dark:text-white">{{ $student->name }}</div>
                <div class="text-xs text-zinc-500 dark:text-zinc-400">
                    NIS: {{ $student->nis ?? '-' }} &bull; Kelas: {{ $student->class?->name ?? '-' }}
                </div>
            </flux:card>

            <flux:card class="space-y-1">
                <div class="text-xs font-semibold uppercase tracking-wider text-zinc-500 dark:text-zinc-400">
                    Total Poin Akumulatif
                </div>
                <div class="text-2xl font-bold {{ $totalPoints > 0 ? 'text-rose-600 dark:text-rose-400' : 'text-emerald-600 dark:text-emerald-400' }}">
                    {{ $totalPoints }} Poin
                </div>
                <div class="text-xs text-zinc-500 dark:text-zinc-400">
                    Akumulasi kejadian terverifikasi
                </div>
            </flux:card>

            <flux:card class="space-y-1">
                <div class="text-xs font-semibold uppercase tracking-wider text-amber-600 dark:text-amber-400">
                    Status & Rekomendasi Tindak Lanjut
                </div>
                <div class="text-sm font-semibold text-zinc-900 dark:text-white">
                    {{ $threshold?->level_label ?? ($totalPoints > 0 ? 'Melewati Batas' : 'Aman') }}
                </div>
                <div class="text-xs text-zinc-500 dark:text-zinc-400">
                    {{ $threshold?->recommended_action ?? 'Belum ada tindak lanjut khusus.' }}
                </div>
            </flux:card>
        </div>

        <!-- Breakdown Poin per Kategori / Jenis -->
        <div class="grid grid-cols-1 gap-4 sm:grid-cols-3">
            <flux:card class="py-3.5 px-4">
                <div class="flex items-center justify-between">
                    <span class="text-xs font-semibold uppercase tracking-wider text-amber-600 dark:text-amber-400">
                        Terlambat (PLG-01)
                    </span>
                    <flux:badge size="sm" color="amber">{{ $breakdown['late']['count'] }}x</flux:badge>
                </div>
                <div class="mt-1 text-lg font-bold text-zinc-900 dark:text-white">
                    +{{ $breakdown['late']['points'] }} Poin
                </div>
            </flux:card>

            <flux:card class="py-3.5 px-4">
                <div class="flex items-center justify-between">
                    <span class="text-xs font-semibold uppercase tracking-wider text-rose-600 dark:text-rose-400">
                        Alpa (PLG-03)
                    </span>
                    <flux:badge size="sm" color="rose">{{ $breakdown['alpha']['count'] }}x</flux:badge>
                </div>
                <div class="mt-1 text-lg font-bold text-zinc-900 dark:text-white">
                    +{{ $breakdown['alpha']['points'] }} Poin
                </div>
            </flux:card>

            <flux:card class="py-3.5 px-4">
                <div class="flex items-center justify-between">
                    <span class="text-xs font-semibold uppercase tracking-wider text-indigo-600 dark:text-indigo-400">
                        Pelanggaran Lainnya
                    </span>
                    <flux:badge size="sm" color="indigo">{{ $breakdown['other']['count'] }}x</flux:badge>
                </div>
                <div class="mt-1 text-lg font-bold text-zinc-900 dark:text-white">
                    +{{ $breakdown['other']['points'] }} Poin
                </div>
            </flux:card>
        </div>

        <!-- Daftar Riwayat Kejadian + Filter -->
        <flux:card class="p-0 overflow-hidden">
            <div class="flex flex-col gap-3 border-b border-zinc-200 dark:border-zinc-700 p-4 lg:flex-row lg:items-center lg:justify-between">
                <flux:heading size="lg">Daftar Riwayat Kejadian</flux:heading>

                <div class="flex flex-wrap items-center gap-2">
                    <div class="w-36">
                        <flux:select wire:model.live="statusFilter">
                            <flux:select.option value="">Semua Status</flux:select.option>
                            <flux:select.option value="verified">Verified</flux:select.option>
                            <flux:select.option value="cancelled">Cancelled</flux:select.option>
                        </flux:select>
                    </div>

                    <div class="w-48">
                        <flux:select wire:model.live="violationTypeFilter">
                            <flux:select.option value="">Semua Jenis</flux:select.option>
                            @foreach ($violationTypes as $vt)
                                <flux:select.option value="{{ $vt->id }}">
                                    {{ $vt->code ? '[' . $vt->code . '] ' : '' }}{{ $vt->name }}
                                </flux:select.option>
                            @endforeach
                        </flux:select>
                    </div>

                    <flux:input type="date" wire:model.live="dateFrom" class="w-36" />
                    <span class="text-xs text-zinc-400">s/d</span>
                    <flux:input type="date" wire:model.live="dateTo" class="w-36" />

                    @if ($statusFilter !== '' || $violationTypeFilter !== '' || $dateFrom !== '' || $dateTo !== '')
                        <flux:button type="button" wire:click="resetHistoryFilters" variant="subtle" size="sm" icon="arrow-path">
                            Reset
                        </flux:button>
                    @endif
                </div>
            </div>

            <div class="overflow-x-auto">
                <table class="w-full text-left border-collapse">
                    <thead>
                        <tr class="border-b border-zinc-200 dark:border-zinc-700 bg-zinc-50 dark:bg-zinc-800/50 text-xs font-semibold text-zinc-600 dark:text-zinc-400 uppercase tracking-wider">
                            <th class="py-3 px-4">Tanggal</th>
                            <th class="py-3 px-4">Jenis Pelanggaran</th>
                            <th class="py-3 px-4">Catatan</th>
                            <th class="py-3 px-4 text-center">Poin</th>
                            <th class="py-3 px-4 text-center">Status</th>
                            <th class="py-3 px-4">Pencatat</th>
                            @if ($canCancel)
                                <th class="py-3 px-4 text-right">Aksi</th>
                            @endif
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-zinc-200 dark:divide-zinc-700 text-sm text-zinc-800 dark:text-zinc-200">
                        @forelse ($violations as $v)
                            <tr class="hover:bg-zinc-50 dark:hover:bg-zinc-800/50 transition">
                                <td class="py-3 px-4 text-xs text-zinc-600 dark:text-zinc-400 whitespace-nowrap">
                                    {{ $v->occurred_at?->format('d/m/Y H:i') }}
                                </td>
                                <td class="py-3 px-4 font-semibold text-zinc-900 dark:text-white">
                                    {{ $v->violationType?->name ?? '-' }}
                                </td>
                                <td class="py-3 px-4 text-xs text-zinc-600 dark:text-zinc-400">
                                    <div>{{ $v->notes ?? '-' }}</div>
                                    @if (! empty($v->evidence_photo))
                                        <div class="mt-1">
                                            <button
                                                type="button"
                                                wire:click="openEvidenceModal(@js($v->evidence_photo), @js(($v->violationType?->name ?? 'Pelanggaran') . ' - ' . ($v->occurred_at?->format('d/m/Y H:i') ?? '')))"
                                                class="inline-flex items-center gap-1 text-[11px] font-medium text-sky-600 hover:underline dark:text-sky-400"
                                            >
                                                <span>Lihat Foto Bukti</span>
                                            </button>
                                        </div>
                                    @endif
                                </td>
                                <td class="py-3 px-4 text-center font-bold text-zinc-900 dark:text-white">
                                    +{{ $v->points_awarded }}
                                </td>
                                <td class="py-3 px-4 text-center">
                                    @if ($v->status === 'verified')
                                        <flux:badge size="sm" color="emerald">Verified</flux:badge>
                                    @elseif ($v->status === 'cancelled')
                                        <flux:badge size="sm" color="rose">Cancelled</flux:badge>
                                    @else
                                        <flux:badge size="sm" color="zinc">{{ ucfirst($v->status) }}</flux:badge>
                                    @endif
                                </td>
                                <td class="py-3 px-4 text-xs text-zinc-600 dark:text-zinc-400">
                                    {{ $v->recorder?->name ?? '-' }}
                                </td>
                                @if ($canCancel)
                                    <td class="py-3 px-4 text-right whitespace-nowrap">
                                        @if ($v->status === 'verified')
                                            <flux:button
                                                type="button"
                                                wire:click="cancelViolation({{ $v->id }})"
                                                wire:confirm="Batalkan catatan pelanggaran ini?"
                                                variant="subtle"
                                                size="sm"
                                                icon="x-circle"
                                            >
                                                Batalkan
                                            </flux:button>
                                        @else
                                            <span class="text-xs text-zinc-400">-</span>
                                        @endif
                                    </td>
                                @endif
                            </tr>
                        @empty
                            <tr>
                                <td colspan="{{ $canCancel ? 7 : 6 }}" class="py-8 text-center text-zinc-500">
                                    Tidak ada catatan pelanggaran yang sesuai dengan filter.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </flux:card>
    @else
        <flux:card class="py-8 text-center text-sm text-zinc-500 dark:text-zinc-400">
            Ketik nama siswa, NIS, atau RFID UID di kolom pencarian di atas untuk melihat riwayat pelanggarannya.
        </flux:card>
    @endif
    @if ($previewPhotoUrl)
        <div class="fixed inset-0 z-50 flex items-center justify-center bg-black/70 p-4" wire:click.self="closeEvidenceModal">
            <flux:card class="max-w-lg w-full space-y-3">
                <div class="flex items-center justify-between gap-2">
                    <flux:heading size="md">{{ $previewPhotoTitle ?: 'Foto Bukti Pelanggaran' }}</flux:heading>
                    <flux:button type="button" wire:click="closeEvidenceModal" variant="subtle" size="sm" icon="x-mark" />
                </div>

                <div class="overflow-hidden rounded-lg border border-zinc-200 dark:border-zinc-700 bg-zinc-100 dark:bg-zinc-950">
                    <img src="{{ $previewPhotoUrl }}" alt="Foto Bukti" class="max-h-[70vh] w-full object-contain">
                </div>

                <div class="flex justify-end">
                    <flux:button type="button" wire:click="closeEvidenceModal" variant="outline" size="sm">
                        Tutup
                    </flux:button>
                </div>
            </flux:card>
        </div>
    @endif
</div>