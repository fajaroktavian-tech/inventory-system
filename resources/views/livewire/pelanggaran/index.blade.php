<div class="space-y-6 p-4 md:p-6">
    <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
        <div>
            <h1 class="text-xl font-bold text-gray-900 dark:text-white">Rekap Poin Pelanggaran Siswa</h1>
            <p class="text-sm text-gray-500 dark:text-zinc-400">
                Pantau total poin akumulatif dan status ambang batas tindak lanjut per siswa.
            </p>
        </div>

        <a href="{{ route('pelanggaran.catat') }}" wire:navigate
            class="inline-flex items-center justify-center rounded-lg bg-blue-600 px-4 py-2 text-sm font-medium text-white hover:bg-blue-700">
            + Catat Pelanggaran Baru
        </a>
    </div>

    @if (session()->has('message'))
        <div class="rounded-lg border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800 dark:border-emerald-800 dark:bg-emerald-950 dark:text-emerald-200">
            {{ session('message') }}
        </div>
    @endif

    <div class="rounded-xl border border-gray-200 bg-white p-5 shadow-sm dark:border-zinc-700 dark:bg-zinc-900">
        <div class="mb-4 flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
            <h2 class="text-base font-semibold text-gray-900 dark:text-white">Daftar Rekap Akumulatif Siswa</h2>

            <div class="flex flex-wrap gap-2">
                @if (! $isWalikelasLocked)
                    <select wire:model.live="filterClassId"
                        class="rounded-lg border-gray-300 text-sm shadow-sm dark:border-zinc-700 dark:bg-zinc-800 dark:text-white">
                        <option value="">Semua Kelas</option>
                        @foreach ($classes as $cls)
                            <option value="{{ $cls->id }}">{{ $cls->name }}</option>
                        @endforeach
                    </select>
                @endif

                <input type="text" wire:model.live.debounce.300ms="search" placeholder="Cari nama atau NIS..."
                    class="w-56 rounded-lg border-gray-300 text-sm shadow-sm dark:border-zinc-700 dark:bg-zinc-800 dark:text-white">
            </div>
        </div>

        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-gray-200 text-sm dark:divide-zinc-700">
                <thead class="bg-gray-50 text-left text-xs font-semibold uppercase text-gray-600 dark:bg-zinc-800 dark:text-zinc-300">
                    <tr>
                        <th class="px-3 py-2">Siswa</th>
                        <th class="px-3 py-2">Kelas</th>
                        <th class="px-3 py-2 text-center">Jumlah Kejadian</th>
                        <th class="px-3 py-2 text-center">Total Poin</th>
                        <th class="px-3 py-2">Status Ambang Batas</th>
                        <th class="px-3 py-2 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100 dark:divide-zinc-800">
                    @forelse ($students as $student)
                        @php $pts = (int) ($student->total_points ?? 0); @endphp
                        <tr>
                            <td class="px-3 py-2.5">
                                <div class="font-medium text-gray-900 dark:text-white">{{ $student->name }}</div>
                                <div class="text-xs text-gray-500 dark:text-zinc-400">NIS: {{ $student->nis ?? '-' }}</div>
                            </td>
                            <td class="px-3 py-2.5 text-gray-700 dark:text-zinc-300">{{ $student->class?->name ?? '-' }}</td>
                            <td class="px-3 py-2.5 text-center text-gray-700 dark:text-zinc-300">{{ $student->verified_violations_count }}x</td>
                            <td class="px-3 py-2.5 text-center">
                                <span class="font-bold {{ $pts > 0 ? 'text-red-600 dark:text-red-400' : 'text-emerald-600 dark:text-emerald-400' }}">
                                    {{ $pts }}
                                </span>
                            </td>
                            <td class="px-3 py-2.5">
                                <span class="inline-flex rounded-full px-2.5 py-0.5 text-xs font-medium {{ $pts > 0 ? 'bg-amber-100 text-amber-800 dark:bg-amber-950 dark:text-amber-200' : 'bg-emerald-100 text-emerald-800 dark:bg-emerald-950 dark:text-emerald-200' }}">
                                    {{ $student->threshold_label }}
                                </span>
                            </td>
                            <td class="px-3 py-2.5 text-right whitespace-nowrap space-x-3">
                                <a href="{{ route('pelanggaran.catat', ['student_id' => $student->id]) }}" wire:navigate
                                    class="text-xs font-medium text-blue-600 hover:underline dark:text-blue-400">
                                    + Catat
                                </a>
                                <a href="{{ route('pelanggaran.riwayat', ['studentId' => $student->id]) }}" wire:navigate
                                    class="text-xs font-medium text-gray-700 hover:underline dark:text-zinc-300">
                                    Riwayat
                                </a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="px-3 py-6 text-center text-gray-500 dark:text-zinc-400">
                                Tidak ada data siswa yang cocok.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <div class="mt-4">
            {{ $students->links() }}
        </div>
    </div>
</div>