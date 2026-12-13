<div class="py-6 max-w-7xl mx-auto px-4 lg:px-8 space-y-6">
    <!-- Header Halaman -->
    <div class="flex flex-col md:flex-row md:items-center justify-between gap-4">
        <div>
            <flux:heading size="xl">Log Kejadian Pelanggaran</flux:heading>
            <flux:subheading>
                Daftar seluruh log pencatatan pelanggaran siswa, pencatat, status verifikasi, dan sinkronisasi absensi.
            </flux:subheading>
        </div>

        <flux:button :href="route('pelanggaran.catat')" variant="primary" color="blue" icon="plus" wire:navigate>
            Catat Pelanggaran Baru
        </flux:button>
    </div>

    <!-- Panel Sinkronisasi Absensi -->
    @if ($canSync)
        <flux:card>
            <form wire:submit="syncAttendance" class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
                <div class="flex flex-wrap items-start gap-5">
                    <flux:field class="w-44">
                        <flux:label for="syncDate">Sinkronkan Absensi Tanggal</flux:label>
                        <flux:input id="syncDate" type="date" wire:model="syncDate" />
                        <flux:error name="syncDate" />
                    </flux:field>

                    <div class="flex flex-col gap-2 pt-0.5">
                        <flux:checkbox wire:model="forceHoliday" label="Proses walau hari libur (jadwal dadakan)" />
                        <flux:checkbox wire:model="allowEmptyDay" label="Tetap proses walau absensi kosong" />
                    </div>
                </div>

                <flux:button type="submit" variant="primary" color="green" icon="arrow-path" class="shrink-0 self-start sm:self-center" wire:loading.attr="disabled" wire:target="syncAttendance">
                    <span wire:loading.remove wire:target="syncAttendance">Sinkronkan Absensi</span>
                    <span wire:loading wire:target="syncAttendance">Menyinkronkan...</span>
                </flux:button>
            </form>
        </flux:card>
    @endif

    @if (session()->has('sync_warning'))
        <div class="rounded-lg border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-800 dark:border-amber-800 dark:bg-amber-950/60 dark:text-amber-200">
            {{ session('sync_warning') }}
        </div>
    @endif

    @if (session()->has('message'))
        <div class="rounded-lg border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800 dark:border-emerald-800 dark:bg-emerald-950/60 dark:text-emerald-200">
            {{ session('message') }}
        </div>
    @endif

    <!-- Kartu Ringkasan Log Sesuai Filter Aktif -->
    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-4">
        <flux:card class="space-y-1">
            <div class="text-xs font-semibold uppercase tracking-wider text-zinc-500 dark:text-zinc-400">
                Total Kejadian
            </div>
            <div class="text-2xl font-bold text-zinc-900 dark:text-white">
                {{ $summary['total_logs'] ?? 0 }}
            </div>
            <div class="text-xs text-zinc-500 dark:text-zinc-400">
                Sesuai filter log aktif
            </div>
        </flux:card>

        <flux:card class="space-y-1">
            <div class="text-xs font-semibold uppercase tracking-wider text-emerald-600 dark:text-emerald-400">
                Kejadian Verified
            </div>
            <div class="text-2xl font-bold text-emerald-600 dark:text-emerald-400">
                {{ $summary['verified_count'] ?? 0 }}
            </div>
            <div class="text-xs text-zinc-500 dark:text-zinc-400">
                Terhitung ke poin siswa
            </div>
        </flux:card>

        <flux:card class="space-y-1">
            <div class="text-xs font-semibold uppercase tracking-wider text-rose-600 dark:text-rose-400">
                Kejadian Cancelled
            </div>
            <div class="text-2xl font-bold text-rose-600 dark:text-rose-400">
                {{ $summary['cancelled_count'] ?? 0 }}
            </div>
            <div class="text-xs text-zinc-500 dark:text-zinc-400">
                Dibatalkan / tidak dihitung
            </div>
        </flux:card>

        <flux:card class="space-y-1">
            <div class="text-xs font-semibold uppercase tracking-wider text-indigo-600 dark:text-indigo-400">
                Total Poin Aktif
            </div>
            <div class="text-2xl font-bold text-indigo-600 dark:text-indigo-400">
                +{{ $summary['active_points'] ?? 0 }}
            </div>
            <div class="text-xs text-zinc-500 dark:text-zinc-400">
                Hanya dari status verified
            </div>
        </flux:card>
    </div>

    <!-- Tabel Log Kejadian -->
    <flux:card class="p-0 overflow-hidden">
        <div class="space-y-3 border-b border-zinc-200 dark:border-zinc-700 p-4">
            <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
                <flux:heading size="lg">Log Kejadian</flux:heading>

                @if (! $isWalikelasLocked && $filterClassId || $filterStatus !== '' || $filterSource !== '' || $dateFrom !== '' || $dateTo !== '' || $search !== '')
                    <flux:button type="button" wire:click="resetFilters" variant="subtle" size="sm" icon="arrow-path">
                        Reset Filter
                    </flux:button>
                @endif
            </div>

            <div class="flex flex-wrap items-center gap-2">
                @if (! $isWalikelasLocked)
                    <div class="w-40">
                        <flux:select wire:model.live="filterClassId">
                            <flux:select.option value="">Semua Kelas</flux:select.option>
                            @foreach ($classes as $cls)
                                <flux:select.option value="{{ $cls->id }}">{{ $cls->name }}</flux:select.option>
                            @endforeach
                        </flux:select>
                    </div>
                @endif

                <div class="w-36">
                    <flux:select wire:model.live="filterStatus">
                        <flux:select.option value="">Semua Status</flux:select.option>
                        <flux:select.option value="verified">Verified</flux:select.option>
                        <flux:select.option value="cancelled">Cancelled</flux:select.option>
                    </flux:select>
                </div>

                <div class="w-44">
                    <flux:select wire:model.live="filterSource">
                        <flux:select.option value="">Semua Sumber</flux:select.option>
                        <flux:select.option value="auto_sync">Auto-Sync Absensi</flux:select.option>
                        <flux:select.option value="manual">Pencatatan Manual</flux:select.option>
                    </flux:select>
                </div>

                <flux:input type="date" wire:model.live="dateFrom" class="w-36" />
                <span class="text-xs text-zinc-400">s/d</span>
                <flux:input type="date" wire:model.live="dateTo" class="w-36" />

                <div class="w-56">
                    <flux:input wire:model.live.debounce.300ms="search" icon="magnifying-glass"
                        placeholder="Cari siswa / NIS / jenis..." />
                </div>
            </div>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse">
                <thead>
                    <tr class="border-b border-zinc-200 dark:border-zinc-700 bg-zinc-50 dark:bg-zinc-800/50 text-xs font-semibold text-zinc-600 dark:text-zinc-400 uppercase tracking-wider">
                        <th class="py-3 px-4">Tanggal</th>
                        <th class="py-3 px-4">Siswa</th>
                        <th class="py-3 px-4">Jenis Pelanggaran</th>
                        <th class="py-3 px-4 text-center">Poin</th>
                        <th class="py-3 px-4 text-center">Status</th>
                        <th class="py-3 px-4">Pencatat</th>
                        <th class="py-3 px-4 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-zinc-200 dark:divide-zinc-700 text-sm text-zinc-800 dark:text-zinc-200">
                    @forelse ($logs as $log)
                        <tr class="hover:bg-zinc-50 dark:hover:bg-zinc-800/50 transition">
                            <td class="py-3 px-4 text-xs text-zinc-600 dark:text-zinc-400 whitespace-nowrap">
                                {{ $log->occurred_at?->format('d/m/Y H:i') }}
                            </td>
                            <td class="py-3 px-4">
                                <div class="font-semibold text-zinc-900 dark:text-white">{{ $log->student?->name ?? '-' }}</div>
                                <div class="text-xs text-zinc-500 dark:text-zinc-400">{{ $log->student?->class?->name ?? '-' }}</div>
                            </td>
                            <td class="py-3 px-4">
                                <div class="flex flex-wrap items-center gap-1.5">
                                    <span class="font-medium text-zinc-900 dark:text-white">
                                        {{ $log->violationType?->name ?? '-' }}
                                    </span>
                                    @if ($log->is_auto_sync)
                                        <flux:badge size="sm" color="sky">Auto-Sync</flux:badge>
                                    @else
                                        <flux:badge size="sm" color="green">Manual</flux:badge>
                                    @endif
                                </div>
                                @if ($log->notes)
                                    <div class="mt-0.5 text-xs text-zinc-500 dark:text-zinc-400">{{ $log->notes }}</div>
                                @endif
                                @if (! empty($log->evidence_photo))
                                    <div class="mt-1">
                                        <button
                                            type="button"
                                            wire:click="openEvidenceModal(@js($log->evidence_photo), @js(($log->student?->name ?? 'Siswa') . ' - ' . ($log->violationType?->name ?? 'Pelanggaran')))"
                                            class="inline-flex items-center gap-1 text-[11px] font-medium text-sky-600 hover:underline dark:text-sky-400"
                                        >
                                            <span>Lihat Foto Bukti</span>
                                        </button>
                                    </div>
                                @endif
                            </td>
                            <td class="py-3 px-4 text-center font-bold text-zinc-900 dark:text-white">
                                +{{ $log->points_awarded }}
                            </td>
                            <td class="py-3 px-4 text-center">
                                @if ($log->status === 'verified')
                                    <flux:badge size="sm" color="emerald">Verified</flux:badge>
                                @elseif ($log->status === 'cancelled')
                                    <flux:badge size="sm" color="rose">Cancelled</flux:badge>
                                @else
                                    <flux:badge size="sm" color="zinc">{{ ucfirst($log->status) }}</flux:badge>
                                @endif
                            </td>
                            <td class="py-3 px-4 text-xs text-zinc-600 dark:text-zinc-400">
                                {{ $log->recorder?->name ?? '-' }}
                            </td>
                            <td class="py-3 px-4 text-right whitespace-nowrap">
                                <div class="inline-flex items-center justify-end gap-2">
                                    @if ($log->student_id)
                                        <flux:button
                                            :href="route('pelanggaran.riwayat', ['studentId' => $log->student_id])"
                                            variant="subtle"
                                            size="sm"
                                            icon="clock"
                                            wire:navigate
                                        >
                                            Riwayat
                                        </flux:button>
                                    @endif

                                    @if ($canCancel && $log->status === 'verified')
                                        <flux:button
                                            type="button"
                                            wire:click="cancelViolation({{ $log->id }})"
                                            wire:confirm="Batalkan catatan pelanggaran ini? Total poin akumulatif siswa akan otomatis berkurang."
                                            variant="danger"
                                            size="sm"
                                            icon="x-circle"
                                        >
                                            Batalkan
                                        </flux:button>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="py-8 text-center text-zinc-500">
                                Belum ada log kejadian pelanggaran.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <div class="p-4 border-t border-zinc-200 dark:border-zinc-700">
            {{ $logs->links() }}
        </div>
    </flux:card>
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