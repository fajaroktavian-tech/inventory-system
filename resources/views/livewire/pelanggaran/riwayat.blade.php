<div class="space-y-6 p-4 md:p-6">
    <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
        <div>
            <h1 class="text-xl font-bold text-gray-900 dark:text-white">Riwayat Pelanggaran Siswa</h1>
            <p class="text-sm text-gray-500 dark:text-zinc-400">
                Ketik nama siswa, NIS, atau RFID UID untuk langsung membuka riwayat dan poin akumulatif siswa.
            </p>
        </div>

        @if ($student)
            <a href="{{ route('pelanggaran.catat', ['student_id' => $student->id]) }}" wire:navigate
                class="inline-flex items-center justify-center rounded-lg bg-blue-600 px-3.5 py-2 text-sm font-medium text-white hover:bg-blue-700">
                + Catat Pelanggaran
            </a>
        @endif
    </div>

    {{-- KOLOM PENCARIAN LANGSUNG SISWA --}}
    <div class="max-w-xl rounded-xl border border-gray-200 bg-white p-4 shadow-sm dark:border-zinc-700 dark:bg-zinc-900">
        <label class="mb-1.5 block text-xs font-medium text-gray-700 dark:text-zinc-300">
            Cari Siswa (Nama / NIS / RFID UID)
        </label>
        <div class="flex gap-2">    
        <input
                type="text"
                wire:model.live.debounce.250ms="studentSearch"
                placeholder="Ketik nama siswa, NIS, atau scan RFID UID..."
                autocomplete="off"
                class="w-full rounded-lg border-gray-300 text-sm shadow-sm dark:border-zinc-700 dark:bg-zinc-800 dark:text-white"
            >
            @if ($studentSearch !== '' || $student)
                <button
                    type="button"
                    wire:click="clearSearch"
                    class="rounded-lg bg-gray-100 px-3.5 py-2 text-xs font-medium text-gray-700 hover:bg-gray-200 dark:bg-zinc-800 dark:text-zinc-300"
                >
                    Bersihkan
                </button>
            @endif
        </div>

        @if (! $student && trim($studentSearch) !== '')
            <div class="mt-2 overflow-hidden rounded-lg border border-gray-200 bg-white shadow-sm dark:border-zinc-700 dark:bg-zinc-800">
                @forelse ($candidates as $cand)
                    <button
                        type="button"
                        wire:click="pickStudent({{ $cand->id }})"
                        class="flex w-full items-center justify-between border-b border-gray-100 px-3.5 py-2.5 text-left text-xs last:border-b-0 hover:bg-blue-50 dark:border-zinc-700 dark:hover:bg-zinc-700/70"
                    >
                        <div>
                            <div class="font-medium text-gray-900 dark:text-white">{{ $cand->name }}</div>
                            <div class="text-gray-500 dark:text-zinc-400">
                                NIS: {{ $cand->nis ?? '-' }}
                                @if ($cand->rfid_uid)
                                    • RFID: <span class="font-mono">{{ $cand->rfid_uid }}</span>
                                @endif
                            </div>
                        </div>
                        <span class="rounded bg-gray-100 px-2 py-0.5 text-[11px] text-gray-700 dark:bg-zinc-900 dark:text-zinc-300">
                            {{ $cand->class?->name ?? '-' }}
                        </span>
                    </button>
                @empty
                    <div class="px-3.5 py-3 text-xs text-gray-500 dark:text-zinc-400">
                        Siswa tidak ditemukan.
                    </div>
                @endforelse
            </div>
        @endif
    </div>

    @if (session()->has('message'))
        <div class="rounded-lg border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800 dark:border-emerald-800 dark:bg-emerald-950 dark:text-emerald-200">
            {{ session('message') }}
        </div>
    @endif

    @if ($student)
        <div class="grid grid-cols-1 gap-4 sm:grid-cols-3">
            <div class="rounded-xl border border-gray-200 bg-white p-4 shadow-sm dark:border-zinc-700 dark:bg-zinc-900">
                <div class="text-xs text-gray-500 dark:text-zinc-400">Identitas Siswa</div>
                <div class="mt-1 text-base font-bold text-gray-900 dark:text-white">{{ $student->name }}</div>
                <div class="text-xs text-gray-600 dark:text-zinc-300">
                    NIS: {{ $student->nis ?? '-' }} • Kelas: {{ $student->class?->name ?? '-' }}
                </div>
            </div>

            <div class="rounded-xl border border-gray-200 bg-white p-4 shadow-sm dark:border-zinc-700 dark:bg-zinc-900">
                <div class="text-xs text-gray-500 dark:text-zinc-400">Total Poin Akumulatif</div>
                <div class="mt-1 text-2xl font-bold {{ $totalPoints > 0 ? 'text-red-600 dark:text-red-400' : 'text-emerald-600 dark:text-emerald-400' }}">
                    {{ $totalPoints }} Poin
                </div>
            </div>

            <div class="rounded-xl border border-gray-200 bg-white p-4 shadow-sm dark:border-zinc-700 dark:bg-zinc-900">
                <div class="text-xs text-gray-500 dark:text-zinc-400">Status & Rekomendasi Tindak Lanjut</div>
                <div class="mt-1 text-sm font-semibold text-amber-700 dark:text-amber-300">
                    {{ $threshold?->level_label ?? ($totalPoints > 0 ? 'Melewati Batas' : 'Aman') }}
                </div>
                <div class="mt-0.5 text-xs text-gray-600 dark:text-zinc-400">
                    {{ $threshold?->recommended_action ?? 'Belum ada tindak lanjut khusus.' }}
                </div>
            </div>
        </div>

        <div class="rounded-xl border border-gray-200 bg-white p-5 shadow-sm dark:border-zinc-700 dark:bg-zinc-900">
            <h2 class="mb-4 text-base font-semibold text-gray-900 dark:text-white">Daftar Riwayat Kejadian</h2>

            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-gray-200 text-sm dark:divide-zinc-700">
                    <thead class="bg-gray-50 text-left text-xs font-semibold uppercase text-gray-600 dark:bg-zinc-800 dark:text-zinc-300">
                        <tr>
                            <th class="px-3 py-2">Tanggal</th>
                            <th class="px-3 py-2">Jenis Pelanggaran</th>
                            <th class="px-3 py-2">Catatan</th>
                            <th class="px-3 py-2 text-center">Poin</th>
                            <th class="px-3 py-2 text-center">Status</th>
                            <th class="px-3 py-2">Pencatat</th>
                            @if ($canCancel)
                                <th class="px-3 py-2 text-right">Aksi</th>
                            @endif
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100 dark:divide-zinc-800">
                        @forelse ($violations as $v)
                            <tr>
                                <td class="px-3 py-2 text-xs text-gray-600 dark:text-zinc-400 whitespace-nowrap">
                                    {{ $v->occurred_at?->format('d/m/Y H:i') }}
                                </td>
                                <td class="px-3 py-2 font-medium text-gray-900 dark:text-white">
                                    {{ $v->violationType?->name ?? '-' }}
                                </td>
                                <td class="px-3 py-2 text-xs text-gray-600 dark:text-zinc-400">
                                    {{ $v->notes ?? '-' }}
                                </td>
                                <td class="px-3 py-2 text-center font-semibold text-gray-900 dark:text-white">
                                    +{{ $v->points_awarded }}
                                </td>
                                <td class="px-3 py-2 text-center">
                                    @if ($v->status === 'verified')
                                        <span class="rounded-full bg-emerald-100 px-2 py-0.5 text-xs font-medium text-emerald-800 dark:bg-emerald-950 dark:text-emerald-200">
                                            Verified
                                        </span>
                                    @elseif ($v->status === 'cancelled')
                                        <span class="rounded-full bg-red-100 px-2 py-0.5 text-xs font-medium text-red-800 dark:bg-red-950 dark:text-red-200">
                                            Cancelled
                                        </span>
                                    @else
                                        <span class="rounded-full bg-gray-100 px-2 py-0.5 text-xs font-medium text-gray-700">
                                            {{ ucfirst($v->status) }}
                                        </span>
                                    @endif
                                </td>
                                <td class="px-3 py-2 text-xs text-gray-600 dark:text-zinc-400">
                                    {{ $v->recorder?->name ?? '-' }}
                                </td>
                                @if ($canCancel)
                                    <td class="px-3 py-2 text-right whitespace-nowrap">
                                        @if ($v->status === 'verified')
                                            <button type="button" wire:click="cancelViolation({{ $v->id }})"
                                                wire:confirm="Batalkan catatan pelanggaran ini?"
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
                                    Siswa ini belum memiliki catatan pelanggaran.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    @else
        <div class="rounded-xl border border-gray-200 bg-white p-6 text-center text-sm text-gray-500 dark:border-zinc-700 dark:bg-zinc-900 dark:text-zinc-400">
            Ketik nama siswa, NIS, atau RFID UID di kolom pencarian di atas untuk melihat riwayat pelanggarannya.
        </div>
    @endif
</div>