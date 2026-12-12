<div class="space-y-6 p-4 md:p-6">
    <div class="flex flex-col gap-2 sm:flex-row sm:items-center sm:justify-between">
        <div>
            <h1 class="text-xl font-bold text-gray-900">Master Pelanggaran & Ambang Batas Poin</h1>
            <p class="text-sm text-gray-500">Kelola nama pelanggaran, bobot poin dinamis, kategori, dan batas akumulasi poin.</p>
        </div>
    </div>

    @if (session()->has('message'))
        <div class="rounded-lg border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800">
            {{ session('message') }}
        </div>
    @endif

    {{-- Navigasi Tab --}}
    <div class="flex flex-wrap gap-2 border-b border-gray-200 pb-3">
        <button
            type="button"
            wire:click="setTab('types')"
            class="rounded-lg px-4 py-2 text-sm font-medium {{ $activeTab === 'types' ? 'bg-blue-600 text-white' : 'bg-gray-100 text-gray-700 hover:bg-gray-200' }}"
        >
            Jenis & Bobot Poin
        </button>
        <button
            type="button"
            wire:click="setTab('thresholds')"
            class="rounded-lg px-4 py-2 text-sm font-medium {{ $activeTab === 'thresholds' ? 'bg-blue-600 text-white' : 'bg-gray-100 text-gray-700 hover:bg-gray-200' }}"
        >
            Ambang Batas Akumulasi
        </button>
        <button
            type="button"
            wire:click="setTab('categories')"
            class="rounded-lg px-4 py-2 text-sm font-medium {{ $activeTab === 'categories' ? 'bg-blue-600 text-white' : 'bg-gray-100 text-gray-700 hover:bg-gray-200' }}"
        >
            Kategori
        </button>
    </div>

    {{-- TAB 1: JENIS PELANGGARAN --}}
    @if ($activeTab === 'types')
        <div class="grid grid-cols-1 gap-6 lg:grid-cols-3">
            <div class="rounded-xl border border-gray-200 bg-white p-5 shadow-sm lg:col-span-1">
                <h2 class="mb-4 text-base font-semibold text-gray-800">
                    {{ $editingTypeId ? 'Edit Jenis Pelanggaran' : 'Tambah Jenis Pelanggaran' }}
                </h2>

                <form wire:submit="saveType" class="space-y-4">
                    <div>
                        <label class="mb-1 block text-xs font-medium text-gray-700">Kode (Opsional)</label>
                        <input type="text" wire:model="type_code" placeholder="Contoh: PLG-06"
                            class="w-full rounded-lg border-gray-300 text-sm shadow-sm">
                        @error('type_code') <span class="text-xs text-red-600">{{ $message }}</span> @enderror
                    </div>

                    <div>
                        <label class="mb-1 block text-xs font-medium text-gray-700">Nama Pelanggaran *</label>
                        <input type="text" wire:model="type_name" placeholder="Tulis nama pelanggaran..."
                            class="w-full rounded-lg border-gray-300 text-sm shadow-sm">
                        @error('type_name') <span class="text-xs text-red-600">{{ $message }}</span> @enderror
                    </div>

                    <div>
                        <label class="mb-1 block text-xs font-medium text-gray-700">Kategori</label>
                        <select wire:model="violation_category_id" class="w-full rounded-lg border-gray-300 text-sm shadow-sm">
                            <option value="">-- Tanpa Kategori --</option>
                            @foreach ($categories as $cat)
                                <option value="{{ $cat->id }}">{{ $cat->name }}</option>
                            @endforeach
                        </select>
                        @error('violation_category_id') <span class="text-xs text-red-600">{{ $message }}</span> @enderror
                    </div>

                    <div>
                        <label class="mb-1 block text-xs font-medium text-gray-700">Bobot Poin Default *</label>
                        <input type="number" min="1" max="1000" wire:model="default_points"
                            class="w-full rounded-lg border-gray-300 text-sm shadow-sm">
                        @error('default_points') <span class="text-xs text-red-600">{{ $message }}</span> @enderror
                    </div>

                    <div>
                        <label class="mb-1 block text-xs font-medium text-gray-700">Keterangan</label>
                        <textarea wire:model="type_description" rows="2"
                            class="w-full rounded-lg border-gray-300 text-sm shadow-sm"></textarea>
                    </div>

                    <div class="flex items-center gap-2">
                        <input type="checkbox" id="type_is_active" wire:model="type_is_active" class="rounded border-gray-300">
                        <label for="type_is_active" class="text-sm text-gray-700">Aktif digunakan</label>
                    </div>

                    <div class="flex gap-2 pt-2">
                        <button type="submit" class="rounded-lg bg-blue-600 px-4 py-2 text-sm font-medium text-white hover:bg-blue-700">
                            {{ $editingTypeId ? 'Simpan Perubahan' : 'Simpan Jenis' }}
                        </button>
                        @if ($editingTypeId)
                            <button type="button" wire:click="resetTypeForm"
                                class="rounded-lg bg-gray-100 px-4 py-2 text-sm font-medium text-gray-700 hover:bg-gray-200">
                                Batal
                            </button>
                        @endif
                    </div>
                </form>
            </div>

            <div class="rounded-xl border border-gray-200 bg-white p-5 shadow-sm lg:col-span-2">
                <div class="mb-4 flex items-center justify-between gap-3">
                    <h2 class="text-base font-semibold text-gray-800">Daftar Jenis Pelanggaran</h2>
                    <input type="text" wire:model.live.debounce.300ms="search" placeholder="Cari nama / kode..."
                        class="w-56 rounded-lg border-gray-300 text-sm shadow-sm">
                </div>

                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-gray-200 text-sm">
                        <thead class="bg-gray-50 text-left text-xs font-semibold uppercase text-gray-600">
                            <tr>
                                <th class="px-3 py-2">Kode</th>
                                <th class="px-3 py-2">Nama Pelanggaran</th>
                                <th class="px-3 py-2">Kategori</th>
                                <th class="px-3 py-2 text-center">Poin</th>
                                <th class="px-3 py-2 text-center">Status</th>
                                <th class="px-3 py-2 text-right">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-100">
                            @forelse ($types as $type)
                                <tr>
                                    <td class="px-3 py-2 font-mono text-xs">{{ $type->code ?? '-' }}</td>
                                    <td class="px-3 py-2 font-medium text-gray-900">{{ $type->name }}</td>
                                    <td class="px-3 py-2 text-gray-600">{{ $type->category?->name ?? '-' }}</td>
                                    <td class="px-3 py-2 text-center font-semibold text-blue-700">+{{ $type->default_points }}</td>
                                    <td class="px-3 py-2 text-center">
                                        <button type="button" wire:click="toggleTypeActive({{ $type->id }})"
                                            class="rounded-full px-2.5 py-0.5 text-xs font-medium {{ $type->is_active ? 'bg-emerald-100 text-emerald-800' : 'bg-gray-100 text-gray-600' }}">
                                            {{ $type->is_active ? 'Aktif' : 'Nonaktif' }}
                                        </button>
                                    </td>
                                    <td class="px-3 py-2 text-right">
                                        <button type="button" wire:click="editType({{ $type->id }})"
                                            class="text-xs font-medium text-blue-600 hover:underline">
                                            Edit
                                        </button>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="6" class="px-3 py-6 text-center text-gray-500">Belum ada data jenis pelanggaran.</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

                <div class="mt-4">
                    {{ $types->links() }}
                </div>
            </div>
        </div>
    @endif

    {{-- TAB 2: AMBANG BATAS AKUMULASI --}}
    @if ($activeTab === 'thresholds')
        <div class="grid grid-cols-1 gap-6 lg:grid-cols-3">
            <div class="rounded-xl border border-gray-200 bg-white p-5 shadow-sm lg:col-span-1">
                <h2 class="mb-4 text-base font-semibold text-gray-800">
                    {{ $editingThresholdId ? 'Edit Ambang Batas' : 'Tambah Ambang Batas' }}
                </h2>

                <form wire:submit="saveThreshold" class="space-y-4">
                    <div class="grid grid-cols-2 gap-3">
                        <div>
                            <label class="mb-1 block text-xs font-medium text-gray-700">Poin Minimal *</label>
                            <input type="number" min="0" wire:model="min_points"
                                class="w-full rounded-lg border-gray-300 text-sm shadow-sm">
                            @error('min_points') <span class="text-xs text-red-600">{{ $message }}</span> @enderror
                        </div>
                        <div>
                            <label class="mb-1 block text-xs font-medium text-gray-700">Poin Maksimal</label>
                            <input type="number" min="0" wire:model="max_points" placeholder="Kosongkan jika &gt;="
                                class="w-full rounded-lg border-gray-300 text-sm shadow-sm">
                            @error('max_points') <span class="text-xs text-red-600">{{ $message }}</span> @enderror
                        </div>
                    </div>

                    <div>
                        <label class="mb-1 block text-xs font-medium text-gray-700">Label Status / Tahapan *</label>
                        <input type="text" wire:model="level_label" placeholder="Contoh: Panggilan Orang Tua"
                            class="w-full rounded-lg border-gray-300 text-sm shadow-sm">
                        @error('level_label') <span class="text-xs text-red-600">{{ $message }}</span> @enderror
                    </div>

                    <div>
                        <label class="mb-1 block text-xs font-medium text-gray-700">Rekomendasi Tindak Lanjut</label>
                        <textarea wire:model="recommended_action" rows="3"
                            class="w-full rounded-lg border-gray-300 text-sm shadow-sm"></textarea>
                    </div>

                    <div class="flex items-center gap-2">
                        <input type="checkbox" id="threshold_is_active" wire:model="threshold_is_active" class="rounded border-gray-300">
                        <label for="threshold_is_active" class="text-sm text-gray-700">Aktif</label>
                    </div>

                    <div class="flex gap-2 pt-2">
                        <button type="submit" class="rounded-lg bg-blue-600 px-4 py-2 text-sm font-medium text-white hover:bg-blue-700">
                            {{ $editingThresholdId ? 'Simpan Perubahan' : 'Simpan Ambang Batas' }}
                        </button>
                        @if ($editingThresholdId)
                            <button type="button" wire:click="resetThresholdForm"
                                class="rounded-lg bg-gray-100 px-4 py-2 text-sm font-medium text-gray-700 hover:bg-gray-200">
                                Batal
                            </button>
                        @endif
                    </div>
                </form>
            </div>

            <div class="rounded-xl border border-gray-200 bg-white p-5 shadow-sm lg:col-span-2">
                <h2 class="mb-4 text-base font-semibold text-gray-800">Daftar Ambang Batas Poin Akumulatif</h2>

                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-gray-200 text-sm">
                        <thead class="bg-gray-50 text-left text-xs font-semibold uppercase text-gray-600">
                            <tr>
                                <th class="px-3 py-2">Rentang Poin</th>
                                <th class="px-3 py-2">Label Tahapan</th>
                                <th class="px-3 py-2">Tindak Lanjut</th>
                                <th class="px-3 py-2 text-center">Status</th>
                                <th class="px-3 py-2 text-right">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-100">
                            @forelse ($thresholds as $item)
                                <tr>
                                    <td class="px-3 py-2 font-semibold text-gray-900">
                                        {{ $item->min_points }}{{ $item->max_points !== null ? ' - ' . $item->max_points : '+' }} poin
                                    </td>
                                    <td class="px-3 py-2 font-medium text-blue-700">{{ $item->level_label }}</td>
                                    <td class="px-3 py-2 text-gray-600">{{ $item->recommended_action ?? '-' }}</td>
                                    <td class="px-3 py-2 text-center">
                                        <span class="rounded-full px-2.5 py-0.5 text-xs font-medium {{ $item->is_active ? 'bg-emerald-100 text-emerald-800' : 'bg-gray-100 text-gray-600' }}">
                                            {{ $item->is_active ? 'Aktif' : 'Nonaktif' }}
                                        </span>
                                    </td>
                                    <td class="px-3 py-2 text-right">
                                        <button type="button" wire:click="editThreshold({{ $item->id }})"
                                            class="text-xs font-medium text-blue-600 hover:underline">
                                            Edit
                                        </button>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="5" class="px-3 py-6 text-center text-gray-500">Belum ada ambang batas poin.</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    @endif

    {{-- TAB 3: KATEGORI --}}
    @if ($activeTab === 'categories')
        <div class="grid grid-cols-1 gap-6 lg:grid-cols-3">
            <div class="rounded-xl border border-gray-200 bg-white p-5 shadow-sm lg:col-span-1">
                <h2 class="mb-4 text-base font-semibold text-gray-800">
                    {{ $editingCategoryId ? 'Edit Kategori' : 'Tambah Kategori' }}
                </h2>

                <form wire:submit="saveCategory" class="space-y-4">
                    <div>
                        <label class="mb-1 block text-xs font-medium text-gray-700">Kode</label>
                        <input type="text" wire:model="category_code" placeholder="Contoh: RINGAN"
                            class="w-full rounded-lg border-gray-300 text-sm shadow-sm">
                        @error('category_code') <span class="text-xs text-red-600">{{ $message }}</span> @enderror
                    </div>

                    <div>
                        <label class="mb-1 block text-xs font-medium text-gray-700">Nama Kategori *</label>
                        <input type="text" wire:model="category_name"
                            class="w-full rounded-lg border-gray-300 text-sm shadow-sm">
                        @error('category_name') <span class="text-xs text-red-600">{{ $message }}</span> @enderror
                    </div>

                    <div>
                        <label class="mb-1 block text-xs font-medium text-gray-700">Urutan</label>
                        <input type="number" min="0" wire:model="sort_order"
                            class="w-full rounded-lg border-gray-300 text-sm shadow-sm">
                    </div>

                    <div>
                        <label class="mb-1 block text-xs font-medium text-gray-700">Deskripsi</label>
                        <textarea wire:model="category_description" rows="2"
                            class="w-full rounded-lg border-gray-300 text-sm shadow-sm"></textarea>
                    </div>

                    <div class="flex gap-2 pt-2">
                        <button type="submit" class="rounded-lg bg-blue-600 px-4 py-2 text-sm font-medium text-white hover:bg-blue-700">
                            {{ $editingCategoryId ? 'Simpan Perubahan' : 'Simpan Kategori' }}
                        </button>
                        @if ($editingCategoryId)
                            <button type="button" wire:click="resetCategoryForm"
                                class="rounded-lg bg-gray-100 px-4 py-2 text-sm font-medium text-gray-700 hover:bg-gray-200">
                                Batal
                            </button>
                        @endif
                    </div>
                </form>
            </div>

            <div class="rounded-xl border border-gray-200 bg-white p-5 shadow-sm lg:col-span-2">
                <h2 class="mb-4 text-base font-semibold text-gray-800">Daftar Kategori</h2>
                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-gray-200 text-sm">
                        <thead class="bg-gray-50 text-left text-xs font-semibold uppercase text-gray-600">
                            <tr>
                                <th class="px-3 py-2">Urutan</th>
                                <th class="px-3 py-2">Kode</th>
                                <th class="px-3 py-2">Nama</th>
                                <th class="px-3 py-2 text-right">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-100">
                            @foreach ($categories as $cat)
                                <tr>
                                    <td class="px-3 py-2">{{ $cat->sort_order }}</td>
                                    <td class="px-3 py-2 font-mono text-xs">{{ $cat->code ?? '-' }}</td>
                                    <td class="px-3 py-2 font-medium text-gray-900">{{ $cat->name }}</td>
                                    <td class="px-3 py-2 text-right">
                                        <button type="button" wire:click="editCategory({{ $cat->id }})"
                                            class="text-xs font-medium text-blue-600 hover:underline">
                                            Edit
                                        </button>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    @endif
</div>