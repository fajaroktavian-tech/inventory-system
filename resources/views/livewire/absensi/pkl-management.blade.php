<div class="space-y-6">
    <div>
        <flux:heading size="xl">Status PKL Siswa</flux:heading>
        <flux:subheading>
            Siswa yang masuk periode PKL otomatis berstatus PKL: tidak dihitung alpa dan tidak kena poin pelanggaran.
            Periode boleh berbeda per program keahlian/kelas. Hari ini ada {{ $activeToday }} siswa berstatus PKL.
        </flux:subheading>
    </div>

    @if (session('message'))
        <flux:callout color="green" icon="check-circle">{{ session('message') }}</flux:callout>
    @endif

    <flux:card class="space-y-4">
        <flux:heading size="lg">Tugaskan PKL per Kelas</flux:heading>

        <div class="grid gap-4 md:grid-cols-3">
            <flux:input type="date" label="Tanggal mulai" wire:model="startDate" />
            <flux:input type="date" label="Tanggal selesai" wire:model="endDate" />
            <flux:input label="Tempat PKL (opsional, berlaku untuk semua terpilih)" wire:model="place"
                placeholder="mis. PT Contoh / bengkel mitra" />
        </div>

        <flux:select label="Saring kelas berdasarkan program keahlian" wire:model.live="filterProdi"
            placeholder="Semua program keahlian">
            @foreach ($prodis as $prodi)
                <flux:select.option value="{{ $prodi->id }}">{{ $prodi->name }} ({{ $prodi->alias }})</flux:select.option>
            @endforeach
        </flux:select>

        <div>
            <flux:label>Pilih kelas yang berangkat PKL pada periode ini</flux:label>
            <div class="mt-2 grid gap-2 sm:grid-cols-2 lg:grid-cols-3">
                @forelse ($classes as $class)
                    <label class="flex items-center gap-2 rounded-lg border border-zinc-200 px-3 py-2 dark:border-zinc-700">
                        <input type="checkbox" wire:model="selectedClasses" value="{{ $class->id }}"
                            class="rounded border-zinc-300 text-emerald-600 focus:ring-emerald-500">
                        <span class="text-sm">
                            {{ $class->name }}
                            <span class="text-zinc-500">({{ $class->prodi?->alias ?? 'tanpa prodi' }}, {{ $class->active_students_count }} siswa)</span>
                        </span>
                    </label>
                @empty
                    <p class="text-sm text-zinc-500">Tidak ada kelas pada program keahlian ini.</p>
                @endforelse
            </div>
            @error('selectedClasses') <flux:error>{{ $message }}</flux:error> @enderror
        </div>

        <flux:button variant="primary" icon="briefcase" wire:click="assign"
            wire:confirm="Tugaskan PKL ke semua siswa aktif di kelas terpilih pada periode ini?">
            Tugaskan PKL
        </flux:button>
    </flux:card>

    <flux:card class="space-y-4">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <flux:heading size="lg">Daftar Penugasan PKL</flux:heading>
            <flux:input wire:model.live.debounce.300ms="search" icon="magnifying-glass"
                placeholder="Cari nama siswa..." class="max-w-xs" />
        </div>

        <flux:table>
            <flux:table.columns>
                <flux:table.column>Siswa</flux:table.column>
                <flux:table.column>Kelas</flux:table.column>
                <flux:table.column>Periode</flux:table.column>
                <flux:table.column>Tempat</flux:table.column>
                <flux:table.column>Status hari ini</flux:table.column>
                <flux:table.column></flux:table.column>
            </flux:table.columns>
            <flux:table.rows>
                @forelse ($assignments as $assignment)
                    <flux:table.row :key="$assignment->id">
                        <flux:table.cell font="medium">{{ $assignment->student?->name ?? '-' }}</flux:table.cell>
                        <flux:table.cell>
                            {{ $assignment->student?->class?->name ?? '-' }}
                            <span class="text-zinc-500">({{ $assignment->student?->class?->prodi?->alias ?? '-' }})</span>
                        </flux:table.cell>
                        <flux:table.cell>
                            {{ $assignment->start_date->translatedFormat('d M Y') }} – {{ $assignment->end_date->translatedFormat('d M Y') }}
                        </flux:table.cell>
                        <flux:table.cell>{{ $assignment->place ?? '-' }}</flux:table.cell>
                        <flux:table.cell>
                            @if ($assignment->start_date->toDateString() <= $today && $assignment->end_date->toDateString() >= $today)
                                <flux:badge color="sky" size="sm">Sedang PKL</flux:badge>
                            @elseif ($assignment->start_date->toDateString() > $today)
                                <flux:badge color="zinc" size="sm">Belum mulai</flux:badge>
                            @else
                                <flux:badge color="zinc" size="sm">Selesai</flux:badge>
                            @endif
                        </flux:table.cell>
                        <flux:table.cell>
                            <flux:button variant="filled" size="sm" icon="trash"
                                wire:click="delete({{ $assignment->id }})"
                                wire:confirm="Hapus penugasan PKL siswa ini?" />
                        </flux:table.cell>
                    </flux:table.row>
                @empty
                    <flux:table.row>
                        <flux:table.cell colspan="6" class="text-center text-zinc-500">
                            Belum ada penugasan PKL.
                        </flux:table.cell>
                    </flux:table.row>
                @endforelse
            </flux:table.rows>
        </flux:table>

        {{ $assignments->links() }}
    </flux:card>
</div>
