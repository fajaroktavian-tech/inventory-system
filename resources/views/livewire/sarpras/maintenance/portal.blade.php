<div class="p-6 max-w-4xl mx-auto">
    <div class="mb-8">
        <flux:heading size="xl">{{ __('Laporkan Kerusakan Aset/Fasilitas') }}</flux:heading>
        <flux:subheading>
            {{ __('Temukan kerusakan di area SMKN 7 Baleendah? Laporkan di sini agar segera ditangani tim Sarpras.') }}
        </flux:subheading>
    </div>

    {{-- Card Container untuk Form --}}
    <form wire:submit.prevent="submitReport"
        class="space-y-6 bg-white p-8 rounded-xl shadow-sm border border-zinc-100 dark:bg-zinc-900 dark:border-zinc-700">

        {{-- Notifikasi Sukses (jika tidak pakai Flux toast) --}}
        @if (session()->has('message'))
            <flux:callout variant="success" class="mb-6">
                {{ session('message') }}
            </flux:callout>
        @endif

        {{-- Baris 1: Nama Fasilitas & Lokasi --}}
        <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
            <flux:input wire:model="facility_name" label="{{ __('Nama Barang / Fasilitas Rusak') }}"
                placeholder="{{ __('Contoh: Proyektor Epson - Lab RPL 1') }}" required />

            <flux:select wire:model="room_id" label="{{ __('Lokasi Ruangan') }}"
                placeholder="{{ __('Pilih Ruangan...') }}" searchable required>
                <option value="">{{ __('Pilih Ruangan...') }}</option>
                @foreach($rooms as $room)
                    <option value="{{ $room->id }}">{{ $room->name }}</option>
                @endforeach
            </flux:select>
        </div>

        {{-- Baris 2: Deskripsi --}}
        <flux:textarea wire:model="damage_description" label="{{ __('Detail Kerusakan') }}" rows="5"
            placeholder="{{ __('Jelaskan secara detail kerusakan yang terjadi, gejalanya, sejak kapan...') }}"
            required />

        {{-- Baris 3: Multiple Photo Upload --}}
        <div class="space-y-3">
            <flux:label>{{ __('Lampirkan Foto Bukti (Wajib)') }}</flux:label>
            <flux:subheading size="sm">
                {{ __('Anda dapat mengupload lebih dari satu foto. Format: JPG, PNG. Maksimal 10MB per foto.') }}
            </flux:subheading>

            <div class="flex items-center gap-4">
                <label for="photos"
                    class="cursor-pointer bg-zinc-100 text-zinc-700 dark:bg-zinc-800 dark:text-zinc-300 px-4 py-2 rounded-lg font-medium text-sm hover:bg-zinc-200 dark:hover:bg-zinc-700 transition flex items-center gap-2">
                    <flux:icon.photo class="w-5 h-5" />
                    {{ __('Pilih Foto...') }}
                </label>
                {{-- Pastikan wire:model mengarah ke properti publik yang benar --}}
                <input id="photos" type="file" wire:model="photos" multiple accept="image/*" class="sr-only" />

                <span class="text-sm text-zinc-500 dark:text-zinc-400">
                    {{-- Akses variabel langsung, bukan pakai $this-> --}}
                    @if($photos && count($photos) > 0)
                        {{ count($photos) }} {{ __('foto dipilih') }}
                    @else
                        {{ __('Belum ada foto dipilih') }}
                    @endif
                </span>
            </div>

            {{-- Pesan Error untuk Validasi Foto --}}
            @error('photos') <span class="text-sm text-red-600 block">{{ $message }}</span> @enderror
            @error('photos.*') <span class="text-sm text-red-600 block">{{ $message }}</span> @enderror

            {{-- Preview Foto yang Diupload --}}
            {{-- Akses variabel langsung, bukan pakai $this-> --}}
            @if ($photos && count($photos) > 0)
                <div
                    class="grid grid-cols-2 sm:grid-cols-3 md:grid-cols-4 gap-4 mt-4 pt-4 border-t border-zinc-100 dark:border-zinc-700">
                    @foreach ($photos as $index => $photo)
                        <div
                            class="relative group aspect-square rounded-lg overflow-hidden border border-zinc-200 dark:border-zinc-600 shadow-inner">
                            {{-- Gunakan temporaryUrl() untuk preview --}}
                            <img src="{{ $photo->temporaryUrl() }}" alt="Preview" class="w-full h-full object-cover">

                            {{-- Tombol Hapus Foto --}}
                            <button type="button" wire:click="removePhoto({{ $index }})"
                                class="absolute top-2 right-2 bg-red-600 text-white p-1 rounded-full opacity-0 group-hover:opacity-100 transition"
                                title="Hapus Foto">
                                <flux:icon.x-mark class="w-4 h-4" />
                            </button>
                        </div>
                    @endforeach
                </div>
            @endif
        </div>

        {{-- Tombol Submit --}}
        <div class="flex justify-end pt-6 border-t border-zinc-100 dark:border-zinc-700">
            <flux:button type="submit" variant="primary" class="w-full md:w-auto" wire:loading.attr="disabled">
                <flux:icon.arrow-path class="w-5 h-5 mr-2 animate-spin" wire:loading />
                {{ __('Kirim Laporan Kerusakan') }}
            </flux:button>
        </div>
    </form>
</div>