<div class="space-y-6 p-4 md:p-6">
    <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
        <div>
            <h1 class="text-xl font-bold text-gray-900 dark:text-white">Catat Pelanggaran Baru</h1>
            <p class="text-sm text-gray-500 dark:text-zinc-400">
                Ketik nama siswa, NIS, atau RFID UID; bobot poin otomatis terisi dari master dan langsung terverifikasi.
            </p>
        </div>

        <a href="{{ route('pelanggaran.index') }}" wire:navigate
            class="inline-flex items-center justify-center rounded-lg bg-gray-100 px-4 py-2 text-sm font-medium text-gray-700 hover:bg-gray-200 dark:bg-zinc-800 dark:text-zinc-200">
            Kembali ke Rekap
        </a>
    </div>

    <div class="max-w-2xl rounded-xl border border-gray-200 bg-white p-6 shadow-sm dark:border-zinc-700 dark:bg-zinc-900">
        <form wire:submit="save" class="space-y-4">
            {{-- INPUT NAMA SISWA / NIS / RFID UID --}}
            <div class="relative">
                <label class="mb-1 block text-xs font-medium text-gray-700 dark:text-zinc-300">
                    Nama Siswa / NIS / RFID UID *
                </label>

                <div class="flex gap-2">
                    <input
                        type="text"
                        wire:model.live.debounce.250ms="studentQuery"
                        placeholder="Ketik nama siswa, NIS, atau scan/ketik RFID UID..."
                        autocomplete="off"
                        class="w-full rounded-lg border-gray-300 text-sm shadow-sm dark:border-zinc-700 dark:bg-zinc-800 dark:text-white"
                    >
                    @if ($selectedStudent || $studentQuery !== '')
                        <button
                            type="button"
                            wire:click="clearStudent"
                            class="rounded-lg bg-gray-100 px-3 py-2 text-xs font-medium text-gray-700 hover:bg-gray-200 dark:bg-zinc-800 dark:text-zinc-300"
                        >
                            Hapus
                        </button>
                    @endif
                </div>

                @error('student_id') <span class="text-xs text-red-600">{{ $message }}</span> @enderror

                {{-- Kartu Info Siswa Terpilih --}}
                @if ($selectedStudent)
                    <div class="mt-2 flex items-center justify-between rounded-lg border border-emerald-200 bg-emerald-50/70 px-3.5 py-2.5 text-xs dark:border-emerald-800 dark:bg-emerald-950/50">
                        <div>
                            <div class="font-semibold text-emerald-950 dark:text-emerald-200">
                                {{ $selectedStudent->name }}
                            </div>
                            <div class="text-emerald-800 dark:text-emerald-300">
                                Kelas: {{ $selectedStudent->class?->name ?? '-' }}
                                • NIS: {{ $selectedStudent->nis ?? '-' }}
                                @if ($selectedStudent->rfid_uid)
                                    • RFID: <span class="font-mono">{{ $selectedStudent->rfid_uid }}</span>
                                @endif
                            </div>
                        </div>
                        <span class="rounded-full bg-emerald-600 px-2.5 py-0.5 text-[11px] font-medium text-white">
                            Terpilih
                        </span>
                    </div>
                @elseif (trim($studentQuery) !== '')
                    <div class="mt-1.5 overflow-hidden rounded-lg border border-gray-200 bg-white shadow-md dark:border-zinc-700 dark:bg-zinc-800">
                        @forelse ($candidateStudents as $cand)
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
                                Siswa dengan kata kunci/RFID tersebut tidak ditemukan.
                            </div>
                        @endforelse
                    </div>
                @endif
            </div>

            <div>
                <label class="mb-1 block text-xs font-medium text-gray-700 dark:text-zinc-300">Jenis Pelanggaran *</label>
                <select wire:model.live="violation_type_id"
                    class="w-full rounded-lg border-gray-300 text-sm shadow-sm dark:border-zinc-700 dark:bg-zinc-800 dark:text-white">
                    <option value="">-- Pilih Jenis Pelanggaran --</option>
                    @foreach ($violationTypes as $vt)
                        <option value="{{ $vt->id }}">
                            {{ $vt->code ? '[' . $vt->code . '] ' : '' }}{{ $vt->name }} (+{{ $vt->default_points }} poin)
                        </option>
                    @endforeach
                </select>
                @error('violation_type_id') <span class="text-xs text-red-600">{{ $message }}</span> @enderror
            </div>

            <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                <div>
                    <label class="mb-1 block text-xs font-medium text-gray-700 dark:text-zinc-300">Poin Kejadian *</label>
                    <input type="number" min="1" max="1000" wire:model="points_awarded"
                        class="w-full rounded-lg border-gray-300 text-sm shadow-sm dark:border-zinc-700 dark:bg-zinc-800 dark:text-white">
                    @error('points_awarded') <span class="text-xs text-red-600">{{ $message }}</span> @enderror
                </div>

                <div>
                    <label class="mb-1 block text-xs font-medium text-gray-700 dark:text-zinc-300">Waktu Kejadian *</label>
                    <input type="datetime-local" wire:model="occurred_at"
                        class="w-full rounded-lg border-gray-300 text-sm shadow-sm dark:border-zinc-700 dark:bg-zinc-800 dark:text-white">
                    @error('occurred_at') <span class="text-xs text-red-600">{{ $message }}</span> @enderror
                </div>
            </div>

            <div>
                <label class="mb-1 block text-xs font-medium text-gray-700 dark:text-zinc-300">Catatan / Kronologi</label>
                <textarea wire:model="notes" rows="3" placeholder="Opsional: keterangan tambahan atau catatan pembinaan..."
                    class="w-full rounded-lg border-gray-300 text-sm shadow-sm dark:border-zinc-700 dark:bg-zinc-800 dark:text-white"></textarea>
                @error('notes') <span class="text-xs text-red-600">{{ $message }}</span> @enderror
            </div>

            <div class="flex items-center gap-2 pt-2">
                <button type="submit"
                    class="rounded-lg bg-blue-600 px-4 py-2 text-sm font-medium text-white hover:bg-blue-700">
                    Simpan Pelanggaran
                </button>
                <button type="button" wire:click="resetForm"
                    class="rounded-lg bg-gray-100 px-4 py-2 text-sm font-medium text-gray-700 hover:bg-gray-200 dark:bg-zinc-800 dark:text-zinc-300">
                    Reset Form
                </button>
            </div>
        </form>
    </div>
</div>