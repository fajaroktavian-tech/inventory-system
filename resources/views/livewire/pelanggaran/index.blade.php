<div class="py-6 max-w-7xl mx-auto px-4 lg:px-8 space-y-6">
    <!-- Header Halaman -->
    <div class="flex flex-col md:flex-row md:items-center justify-between gap-4">
        <div>
            <flux:heading size="xl">Rekap Poin Pelanggaran Siswa</flux:heading>
            <flux:subheading>Pantau total poin akumulatif dan status ambang batas tindak lanjut per siswa.</flux:subheading>
        </div>

        <div class="flex flex-wrap items-center gap-2">
            <flux:dropdown>
                <flux:button variant="outline" icon="arrow-down-tray" icon-trailing="chevron-down">
                    Export
                </flux:button>

                <flux:menu>
                    <flux:menu.item wire:click="exportExcel" icon="table-cells">
                        Export Excel (.xlsx)
                    </flux:menu.item>
                    <flux:menu.item wire:click="exportPdf" icon="document-arrow-down">
                        Export PDF (.pdf)
                    </flux:menu.item>
                </flux:menu>
            </flux:dropdown>

            <flux:button :href="route('pelanggaran.catat')" variant="primary" color="blue" icon="plus" wire:navigate>
                Catat Pelanggaran Baru
            </flux:button>
        </div>
    </div>

    @if (session()->has('message'))
        <div class="rounded-lg border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800 dark:border-emerald-800 dark:bg-emerald-950/60 dark:text-emerald-200">
            {{ session('message') }}
        </div>
    @endif

    <!-- Kartu Ringkasan -->
    <div class="grid grid-cols-1 gap-4 sm:grid-cols-3">
        <flux:card class="space-y-1">
            <div class="text-xs font-semibold uppercase tracking-wider text-zinc-500 dark:text-zinc-400">
                Total Siswa Terpantau
            </div>
            <div class="text-2xl font-bold text-zinc-900 dark:text-white">
                {{ $summary['total_students'] ?? 0 }}
            </div>
            <div class="text-xs text-zinc-500 dark:text-zinc-400">
                Siswa aktif sesuai filter saat ini
            </div>
        </flux:card>

        <flux:card class="space-y-1">
            <div class="text-xs font-semibold uppercase tracking-wider text-amber-600 dark:text-amber-400">
                Siswa Punya Poin
            </div>
            <div class="text-2xl font-bold text-amber-600 dark:text-amber-400">
                {{ $summary['with_points'] ?? 0 }}
            </div>
            <div class="text-xs text-zinc-500 dark:text-zinc-400">
                Memiliki minimal 1 poin terverifikasi
            </div>
        </flux:card>

        <flux:card class="space-y-1">
            <div class="text-xs font-semibold uppercase tracking-wider text-rose-600 dark:text-rose-400">
                Masuk Ambang Batas
            </div>
            <div class="text-2xl font-bold text-rose-600 dark:text-rose-400">
                {{ $summary['threshold_reached'] ?? 0 }}
            </div>
            <div class="text-xs text-zinc-500 dark:text-zinc-400">
                Perlu perhatian / tindak lanjut pembinaan
            </div>
        </flux:card>
    </div>

    <!-- Tabel Rekapitulasi -->
    <flux:card class="p-0 overflow-hidden">
        <div class="flex flex-col gap-3 border-b border-zinc-200 dark:border-zinc-700 p-4 sm:flex-row sm:items-center sm:justify-between">
            <flux:heading size="lg">Daftar Rekap Akumulatif Siswa</flux:heading>

            <div class="flex flex-wrap items-center gap-2">
                @if (! $isWalikelasLocked)
                    <div class="w-44">
                        <flux:select wire:model.live="filterClassId" placeholder="Semua Kelas">
                            <flux:select.option value="">Semua Kelas</flux:select.option>
                            @foreach ($classes as $cls)
                                <flux:select.option value="{{ $cls->id }}">{{ $cls->name }}</flux:select.option>
                            @endforeach
                        </flux:select>
                    </div>
                @endif

                <div class="w-60">
                    <flux:input wire:model.live.debounce.300ms="search" icon="magnifying-glass"
                        placeholder="Cari nama atau NIS..." />
                </div>
            </div>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse">
                <thead>
                    <tr class="border-b border-zinc-200 dark:border-zinc-700 bg-zinc-50 dark:bg-zinc-800/50 text-xs font-semibold text-zinc-600 dark:text-zinc-400 uppercase tracking-wider">
                        <th class="py-3 px-4">Siswa</th>
                        <th class="py-3 px-4">Kelas</th>
                        <th class="py-3 px-4 text-center">Jumlah Kejadian</th>
                        <th class="py-3 px-4 text-center">Total Poin</th>
                        <th class="py-3 px-4">Status Ambang Batas</th>
                        <th class="py-3 px-4 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-zinc-200 dark:divide-zinc-700 text-sm text-zinc-800 dark:text-zinc-200">
                    @forelse ($students as $student)
                        @php $pts = (int) ($student->total_points ?? 0); @endphp
                        <tr class="hover:bg-zinc-50 dark:hover:bg-zinc-800/50 transition">
                            <td class="py-3.5 px-4">
                                <div class="font-semibold text-zinc-900 dark:text-white">{{ $student->name }}</div>
                                <div class="text-xs text-zinc-500 dark:text-zinc-400">NIS: {{ $student->nis ?? '-' }}</div>
                            </td>
                            <td class="py-3.5 px-4 text-zinc-600 dark:text-zinc-400">
                                {{ $student->class?->name ?? '-' }}
                            </td>
                            <td class="py-3.5 px-4 text-center font-medium">
                                <flux:badge size="sm" color="zinc">{{ $student->verified_violations_count }}x</flux:badge>
                            </td>
                            <td class="py-3.5 px-4 text-center">
                                <span class="font-bold {{ $pts > 0 ? 'text-rose-600 dark:text-rose-400' : 'text-emerald-600 dark:text-emerald-400' }}">
                                    {{ $pts }}
                                </span>
                            </td>
                            <td class="py-3.5 px-4">
                                <flux:badge size="sm" :color="$pts > 0 ? 'amber' : 'emerald'">
                                    {{ $student->threshold_label }}
                                </flux:badge>
                            </td>
                            <td class="py-3.5 px-4 text-right whitespace-nowrap">
                                <div class="inline-flex items-center justify-end gap-2">
                                    <flux:button :href="route('pelanggaran.catat', ['student_id' => $student->id])"
                                        variant="subtle" size="sm" icon="plus" wire:navigate>
                                        Catat
                                    </flux:button>
                                    <flux:button :href="route('pelanggaran.riwayat', ['studentId' => $student->id])"
                                        variant="subtle" size="sm" icon="clock" wire:navigate>
                                        Riwayat
                                    </flux:button>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="py-8 text-center text-zinc-500">
                                Tidak ada data siswa yang cocok.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <div class="p-4 border-t border-zinc-200 dark:border-zinc-700">
            {{ $students->links() }}
        </div>
    </flux:card>
</div>