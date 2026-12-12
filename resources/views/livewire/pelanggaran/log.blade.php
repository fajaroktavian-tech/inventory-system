<div class="space-y-6 p-4 md:p-6">
    <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
        <div>
            <h1 class="text-xl font-bold text-gray-900 dark:text-white">Log Kejadian Pelanggaran</h1>
            <p class="text-sm text-gray-500 dark:text-zinc-400">
                Daftar seluruh log pencatatan pelanggaran siswa, pencatat, status verifikasi, dan pembatalan.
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
            <h2 class="text-base font-semibold text-gray-900 dark:text-white">Log Kejadian</h2>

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

                <select wire:model.live="filterStatus"
                    class="rounded-lg border-gray-300 text-sm shadow-sm dark:border-zinc-700 dark:bg-zinc-800 dark:text-white">
                    <option value="">Semua Status</option>
                    <option value="verified">Verified</option>
                    <option value="cancelled">Cancelled</option>
                </select>

                <input type="text" wire:model.live.debounce.300ms="search" placeholder="Cari siswa / NIS / jenis..."
                    class="w-56 rounded-lg border-gray-300 text-sm shadow-sm dark:border-zinc-700 dark:bg-zinc-800 dark:text-white">
            </div>
        </div>

        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-gray-200 text-sm dark:divide-zinc-700">
                <thead class="bg-gray-50 text-left text-xs font-semibold uppercase text-gray-600 dark:bg-zinc-800 dark:text-zinc-300">
                    <tr>
                        <th class="px-3 py-2">Tanggal</th>
                        <th class="px-3 py-2">Siswa</th>
                        <th class="px-3 py-2">Jenis Pelanggaran</th>
                        <th class="px-3 py-2 text-center">Poin</th>
                        <th class="px-3 py-2 text-center">Status</th>
                        <th class="px-3 py-2">Pencatat</th>
                        @if ($canCancel)
                            <th class="px-3 py-2 text-right">Aksi</th>
                        @endif
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100 dark:divide-zinc-800">
                    @forelse ($logs as $log)
                        <tr>
                            <td class="px-3 py-2 text-xs text-gray-600 dark:text-zinc-400 whitespace-nowrap">
                                {{ $log->occurred_at?->format('d/m/Y H:i') }}
                            </td>
                            <td class="px-3 py-2">
                                <div class="font-medium text-gray-900 dark:text-white">{{ $log->student?->name ?? '-' }}</div>
                                <div class="text-xs text-gray-500 dark:text-zinc-400">{{ $log->student?->class?->name ?? '-' }}</div>
                            </td>
                            <td class="px-3 py-2">
                                <div class="text-gray-900 dark:text-white">{{ $log->violationType?->name ?? '-' }}</div>
                                @if ($log->notes)
                                    <div class="text-xs text-gray-500 dark:text-zinc-400">{{ $log->notes }}</div>
                                @endif
                            </td>
                            <td class="px-3 py-2 text-center font-semibold text-gray-900 dark:text-white">
                                +{{ $log->points_awarded }}
                            </td>
                            <td class="px-3 py-2 text-center">
                                @if ($log->status === 'verified')
                                    <span class="rounded-full bg-emerald-100 px-2 py-0.5 text-xs font-medium text-emerald-800 dark:bg-emerald-950 dark:text-emerald-200">
                                        Verified
                                    </span>
                                @elseif ($log->status === 'cancelled')
                                    <span class="rounded-full bg-red-100 px-2 py-0.5 text-xs font-medium text-red-800 dark:bg-red-950 dark:text-red-200">
                                        Cancelled
                                    </span>
                                @else
                                    <span class="rounded-full bg-gray-100 px-2 py-0.5 text-xs font-medium text-gray-700">
                                        {{ ucfirst($log->status) }}
                                    </span>
                                @endif
                            </td>
                            <td class="px-3 py-2 text-xs text-gray-600 dark:text-zinc-400">
                                {{ $log->recorder?->name ?? '-' }}
                            </td>
                            @if ($canCancel)
                                <td class="px-3 py-2 text-right whitespace-nowrap">
                                    @if ($log->status === 'verified')
                                        <button type="button" wire:click="cancelViolation({{ $log->id }})"
                                            wire:confirm="Batalkan catatan pelanggaran ini? Total poin akumulatif siswa akan otomatis berkurang."
                                            class="text-xs font-medium text-red-600 hover:underline dark:text-red-400">
                                            Batalkan
                                        </button>
                                    @else
                                        <span class="text-xs text-gray-400">-</span>
                                    @endif
                                </td>
                            @endif
                        </tr>
                    @empty
                        <tr>
                            <td colspan="{{ $canCancel ? 7 : 6 }}" class="px-3 py-6 text-center text-gray-500 dark:text-zinc-400">
                                Belum ada log kejadian pelanggaran.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <div class="mt-4">
            {{ $logs->links() }}
        </div>
    </div>
</div>