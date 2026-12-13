<div class="py-6 max-w-7xl mx-auto px-4 lg:px-8 space-y-6">
    <!-- Header Halaman -->
    <div class="flex flex-col md:flex-row md:items-center justify-between gap-4">
        <div>
            <flux:heading size="xl">Catat Pelanggaran Baru</flux:heading>
            <flux:subheading>
                Ketik nama siswa, NIS, atau RFID UID; bobot poin otomatis terisi dari master dan langsung terverifikasi.
            </flux:subheading>
        </div>

        <flux:button :href="route('pelanggaran.index')" variant="outline" icon="arrow-left" wire:navigate>
            Kembali ke Rekap
        </flux:button>
    </div>

    <!-- Form Pencatatan -->
    <flux:card class="max-w-2xl">
        <form wire:submit="save" class="space-y-5">
            {{-- INPUT NAMA SISWA / NIS / RFID UID --}}
            <flux:field>
                <flux:label>Nama Siswa / NIS / RFID UID *</flux:label>

                <div class="flex items-center gap-2">
                    <div class="flex-1">
                        <flux:input
                            type="text"
                            wire:model.live.debounce.250ms="studentQuery"
                            icon="magnifying-glass"
                            placeholder="Ketik nama siswa, NIS, atau scan/ketik RFID UID..."
                            autocomplete="off"
                        />
                    </div>

                    @if ($selectedStudent || $studentQuery !== '')
                        <flux:button type="button" wire:click="clearStudent" variant="subtle" icon="x-mark">
                            Hapus
                        </flux:button>
                    @endif
                </div>

                <flux:error name="student_id" />

                {{-- Kartu Info Siswa Terpilih --}}
                @if ($selectedStudent)
                    <div class="mt-2.5 flex items-center justify-between gap-3 rounded-lg border border-emerald-200 bg-emerald-50/70 px-3.5 py-2.5 dark:border-emerald-800/80 dark:bg-emerald-950/50">
                        <div>
                            <div class="text-sm font-semibold text-emerald-950 dark:text-emerald-200">
                                {{ $selectedStudent->name }}
                            </div>
                            <div class="mt-0.5 text-xs text-emerald-800 dark:text-emerald-300">
                                Kelas: {{ $selectedStudent->class?->name ?? '-' }}
                                &bull; NIS: {{ $selectedStudent->nis ?? '-' }}
                                @if ($selectedStudent->rfid_uid)
                                    &bull; RFID: <span class="font-mono">{{ $selectedStudent->rfid_uid }}</span>
                                @endif
                            </div>
                        </div>

                        <flux:badge size="sm" color="emerald">Terpilih</flux:badge>
                    </div>
                @elseif (trim($studentQuery) !== '')
                    <div class="mt-2 overflow-hidden rounded-lg border border-zinc-200 bg-white shadow-sm dark:border-zinc-700 dark:bg-zinc-900">
                        @forelse ($candidateStudents as $cand)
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
                                Siswa dengan kata kunci/RFID tersebut tidak ditemukan.
                            </div>
                        @endforelse
                    </div>
                @endif
            </flux:field>

            {{-- JENIS PELANGGARAN --}}
            <flux:field>
                <flux:label>Jenis Pelanggaran *</flux:label>

                <flux:select wire:model.live="violation_type_id" placeholder="-- Pilih Jenis Pelanggaran --">
                    <flux:select.option value="">-- Pilih Jenis Pelanggaran --</flux:select.option>
                    @foreach ($violationTypes as $vt)
                        <flux:select.option value="{{ $vt->id }}">
                            {{ $vt->code ? '[' . $vt->code . '] ' : '' }}{{ $vt->name }} (+{{ $vt->default_points }} poin)
                        </flux:select.option>
                    @endforeach
                </flux:select>

                <flux:error name="violation_type_id" />
            </flux:field>

            {{-- POIN KEJADIAN & WAKTU KEJADIAN --}}
            <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                <flux:field>
                    <flux:label>Poin Kejadian *</flux:label>
                    <flux:input type="number" min="1" max="1000" wire:model="points_awarded" />
                    <flux:error name="points_awarded" />
                </flux:field>

                <flux:field>
                    <flux:label>Waktu Kejadian *</flux:label>
                    <flux:input type="datetime-local" wire:model="occurred_at" />
                    <flux:error name="occurred_at" />
                </flux:field>
            </div>

            {{-- CATATAN / KRONOLOGI --}}
            <flux:field>
                <flux:label>Catatan / Kronologi</flux:label>
                <flux:textarea
                    wire:model="notes"
                    rows="3"
                    placeholder="Opsional: keterangan tambahan atau catatan pembinaan..."
                />
                <flux:error name="notes" />
            </flux:field>
            {{-- FOTO BUKTI OPSIONAL --}}
            <flux:field>
                <flux:label>Foto Bukti Kejadian (Opsional)</flux:label>
                <flux:description>
                    Akan otomatis di-resize (maks. lebar 1280px) dan dikompresi agar ukuran file hemat penyimpanan.
                </flux:description>

                <div class="flex flex-wrap items-center gap-2">
                    <input
                        type="file"
                        accept="image/*"
                        wire:model="evidence_photo"
                        class="block w-full text-xs text-zinc-600 dark:text-zinc-300
                            file:mr-3 file:rounded-lg file:border-0 file:bg-zinc-100 file:px-3 file:py-2
                            file:text-xs file:font-medium file:text-zinc-800 hover:file:bg-zinc-200
                            dark:file:bg-zinc-800 dark:file:text-zinc-200 dark:hover:file:bg-zinc-700"
                    />
                </div>

                <div wire:loading wire:target="evidence_photo" class="mt-1 text-xs text-zinc-500 dark:text-zinc-400">
                    Memuat preview foto...
                </div>

                <flux:error name="evidence_photo" />

                @if ($evidence_photo && ! $errors->has('evidence_photo'))
                    <div class="mt-2.5 flex items-start gap-3 rounded-lg border border-zinc-200 bg-zinc-50 p-2.5 dark:border-zinc-700 dark:bg-zinc-800/60">
                        <img
                            src="{{ $evidence_photo->temporaryUrl() }}"
                            alt="Preview Foto Bukti"
                            class="h-20 w-24 rounded object-cover border border-zinc-200 dark:border-zinc-700"
                        >
                        <div class="flex-1 text-xs">
                            <div class="font-medium text-zinc-900 dark:text-white">
                                {{ $evidence_photo->getClientOriginalName() }}
                            </div>
                            <div class="mt-0.5 text-zinc-500 dark:text-zinc-400">
                                Ukuran awal: {{ number_format($evidence_photo->getSize() / 1024, 1) }} KB
                            </div>
                            <div class="mt-1.5">
                                <flux:button type="button" wire:click="clearPhoto" variant="subtle" size="xs" icon="trash">
                                    Hapus Foto
                                </flux:button>
                            </div>
                        </div>
                    </div>
                @endif
            </flux:field>

            {{-- AKSI --}}
            <div class="flex flex-wrap items-center gap-2 pt-1">
                <flux:button type="submit" variant="primary" icon="check">
                    Simpan Pelanggaran
                </flux:button>

                <flux:button type="button" wire:click="resetForm" variant="subtle" icon="arrow-path">
                    Reset Form
                </flux:button>
            </div>
        </form>
    </flux:card>
</div>