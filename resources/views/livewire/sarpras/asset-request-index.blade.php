<div class="p-6 max-w-full mx-auto">
    <div class="flex justify-between items-center mb-6">
        <div>
            <flux:heading size="xl">Pengajuan</flux:heading>
            <flux:subheading>Kelola pengadaan barang baru dan BHP (Barang habis Pakai)</flux:subheading>
        </div>
        <div class="flex gap-2">
            {{-- TOMBOL EXPORT (Hanya muncul untuk Admin/Petugas) --}}
            @if(Auth::user()->isAdmin() || Auth::user()->isPetugas())
                <flux:button
                    variant="primary"
                    icon="document-arrow-down"
                    class="bg-green-700 hover:bg-green-800"
                    wire:click="exportExcel"
                    wire:loading.attr="disabled"
                >
                    Export Excel
                </flux:button>
            @endif
            <flux:button variant="primary" icon="plus" wire:click="openModal">Buat Pengajuan Baru</flux:button>
        </div>
    </div>

    @if (session()->has('message'))
        <flux:callout variant="success" class="mb-4">{{ session('message') }}</flux:callout>
    @endif

    <div class="flex gap-4 mb-4">
        <flux:input wire:model.live.debounce.300ms="search" placeholder="Cari nama barang atau keterangan..."
            icon="magnifying-glass" class="max-w-xs" />
        <flux:select wire:model.live="filterStatus" class="max-w-xs">
            <option value="">Semua Status</option>
            <option value="pending">Pending</option>
            <option value="approved">Disetujui</option>
            <option value="approved_partially">Disetujui Sebagian</option>
            <option value="rejected">Ditolak</option>
            <option value="completed">Selesai</option>
            <option value="cancelled">Dibatalkan</option>
        </flux:select>
    </div>

    <div class="bg-white rounded-lg shadow overflow-hidden border">
        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse">
                <thead class="bg-zinc-50 border-b text-xs uppercase text-zinc-600">
                    <tr>
                        <th class="p-3 w-10 text-center">No</th>
                        <th class="p-3 w-20 text-center">Tanggal</th>
                        <th class="p-3 w-16">Bukti</th>
                        <th class="p-3 w-32">Pemohon</th>
                        <th class="p-3 min-w-[150px]">Nama Barang</th>
                        <th class="p-3 w-16 text-center">Qty Ajuan</th>
                        <th class="p-3 w-16 text-center font-bold text-green-700">Qty Setuju</th>
                        <th class="p-3 w-32 text-right">Estimasi (Satuan)</th>
                        <th class="p-3 w-32 text-right font-bold text-green-700">Total Setuju</th>
                        <th class="p-3 w-40">Spesifikasi & Alasan</th>
                        <th class="p-3 text-center w-32">Status</th>
                        <th class="p-3 text-center w-24">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y text-sm">
                    @forelse($procurements as $index => $item)
                        <tr class="hover:bg-zinc-50 align-top">
                            <td class="p-3 text-center text-zinc-500 pt-4">{{ $procurements->firstItem() + $index }}</td>

                            <td class="p-3 pt-4 text-xs text-zinc-600 whitespace-nowrap">
                                {{ $item->created_at->translatedFormat('d M Y') }}
                                <div class="text-zinc-400">{{ $item->created_at->format('H:i') }}</div>
                                @if($item->status === 'pending')
                                    @php $umurHari = (int) $item->created_at->copy()->startOfDay()->diffInDays(now()->startOfDay()); @endphp
                                    <div class="mt-1 inline-block rounded px-1.5 py-0.5 font-semibold
                                        {{ $umurHari >= 7 ? 'bg-red-100 text-red-700' : ($umurHari >= 3 ? 'bg-orange-100 text-orange-700' : 'bg-yellow-100 text-yellow-800') }}">
                                        {{ $umurHari === 0 ? 'Menunggu sejak hari ini' : 'Menunggu ' . $umurHari . ' hari' }}
                                    </div>
                                @endif
                            </td>

                            <td class="p-3 pt-4">
                                @if($item->photo)
                                    <a href="{{ Storage::url($item->photo) }}" target="_blank"
                                        class="block w-10 h-10 rounded overflow-hidden border hover:opacity-80 transition">
                                        <img src="{{ Storage::url($item->photo) }}" alt="Bukti"
                                            class="w-full h-full object-cover">
                                    </a>
                                @else
                                    <span class="text-xs text-zinc-400 italic">-</span>
                                @endif
                            </td>

                            <td class="p-3 pt-4 font-medium text-zinc-900">{{ $item->user->name ?? '-' }}</td>

                            <td class="p-3 pt-4">
                                <div class="font-semibold text-zinc-950">{{ $item->item_name }}</div>
                                <span
                                    class="px-2 py-0.5 text-xs rounded uppercase font-bold mt-1 inline-block {{ $item->type == 'aset' ? 'bg-blue-100 text-blue-700' : 'bg-amber-100 text-amber-700' }}">
                                    {{ $item->type == 'aset' ? 'Aset' : 'BHP' }}
                                </span>
                            </td>


                            <td class="p-3 pt-4 text-center text-zinc-600 font-medium">{{ $item->qty }}</td>

                            <td class="p-3 pt-4 text-center font-bold text-green-700">
                                @if($item->approved_qty !== null)
                                    {{ $item->approved_qty }}
                                @else
                                    <span class="text-zinc-400">-</span>
                                @endif
                            </td>

                            <td class="p-3 pt-4 text-right text-zinc-600 whitespace-nowrap">Rp
                                {{ number_format($item->estimated_price, 0, ',', '.') }}
                            </td>

                            <td class="p-3 pt-4 text-right font-bold text-green-700 whitespace-nowrap">
                                @if($item->approved_price > 0)
                                    Rp {{ number_format($item->approved_price, 0, ',', '.') }}
                                @else
                                    <span class="text-zinc-400">-</span>
                                @endif
                            </td>

                            <td class="p-3 pt-4 text-zinc-600 text-xs">{{ $item->reason }}</td>

                            {{-- STATUS & CATATAN (Disederhanakan sedikit agar bersih) --}}
                            <td class="p-3 pt-4 align-top text-center">
                                <div class="flex flex-col items-center gap-1">
                                    <span class="px-2 py-1 text-xs rounded font-medium w-full text-center
                                @if($item->status == 'pending') bg-yellow-100 text-yellow-800
                                @elseif($item->status == 'approved') bg-green-100 text-green-800 
                                @elseif($item->status == 'approved_partially') bg-orange-100 text-orange-800
                                @elseif($item->status == 'completed') bg-blue-100 text-blue-800
                                @elseif($item->status == 'rejected') bg-red-100 text-red-800 
                                @else bg-gray-100 text-gray-600 @endif">

                                        @if($item->status == 'approved') Disetujui
                                        @elseif($item->status == 'approved_partially') Disetujui Sebagian
                                        @elseif($item->status == 'rejected') Ditolak
                                        @else {{ ucfirst($item->status) }}
                                        @endif
                                    </span>

                                    @if($item->admin_note)
                                        <div class="text-xs text-red-600 bg-red-50 p-1 rounded border border-red-100 w-full text-left"
                                            title="Catatan Admin: {{ $item->admin_note }}">
                                            <strong class="font-bold">Catatan:</strong> {{ Str::limit($item->admin_note, 40) }}
                                        </div>
                                    @endif
                                </div>
                            </td>

                            {{-- TOMBOL AKSI (Dirapikan & Tambah Tooltip) --}}
                            <td class="p-3 pt-4 text-center align-top">
                                <div class="flex flex-col items-center gap-1.5 min-w-[90px]">
                                    @if(Auth::user()->isAdmin() || Auth::user()->isPetugas())
                                        @if($item->status === 'pending')
                                            <flux:button variant="primary" size="sm" icon="check-circle"
                                                class="bg-green-600 text-white hover:bg-green-700 w-full justify-start"
                                                wire:click="updateStatus({{ $item->id }}, 'approved')"
                                                wire:confirm="Setujui semua item dengan harga estimasi?" />

                                            <flux:button variant="primary" size="sm" icon="adjustments-horizontal"
                                                class="bg-orange-600 text-white hover:bg-orange-700 w-full justify-start"
                                                wire:click="updateStatus({{ $item->id }}, 'approved_partially')"
                                                wire:confirm="Setujui sebagian? Harap edit catatan nanti." />

                                            <flux:button variant="danger" size="sm" icon="x-circle"
                                                class="bg-red-600 text-white hover:bg-red-700 w-full justify-start"
                                                wire:click="updateStatus({{ $item->id }}, 'rejected')"
                                                wire:confirm="Yakin ingin menolak pengajuan ini?" />
                                        @else
                                            <flux:button variant="subtle" size="sm" icon="pencil"
                                                wire:click="openModal({{ $item->id }})" class="w-full justify-start">Edit
                                            </flux:button>
                                        @endif

                                        {{-- Hapus Permanen dipindah ke Modal Edit, atau gunakan tombol khusus Super Admin --}}
                                        @if(Auth::user()->role === 'admin')
                                            <flux:button variant="danger" size="sm" icon="trash"
                                                class="bg-red-50 text-red-600 hover:bg-red-100 border-0 w-full justify-start mt-1 text-xs"
                                                wire:click="deleteRequest({{ $item->id }})"
                                                wire:confirm="PERHATIAN! Hapus permanen? Data akan hilang selamanya."
                                                title="Hapus Permanen" />
                                        @endif
                                    @else
                                        @if($item->status === 'pending')
                                            <flux:button variant="filled" size="sm" icon="x-mark"
                                                class="bg-amber-700 text-white hover:bg-amber-800 w-full justify-start"
                                                wire:click="cancelRequest({{ $item->id }})"
                                                wire:confirm="Yakin batalkan pengajuan?" />
                                        @else
                                            <span class="text-xs text-zinc-400 italic">-</span>
                                        @endif
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="13" class="p-4 text-center text-zinc-500 bg-white rounded-b-lg shadow-sm border-t">
                                Belum ada pengajuan.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="p-4 border-t">{{ $procurements->links() }}</div>
    </div>
    <!-- MODAL FORM PENGAJUAN -->
    <flux:modal wire:model="isModalOpen" class="md:w-xl" wire:key="request-modal">
        <div class="space-y-4 p-2" wire:key="modal-content">
            <flux:heading size="lg">
                {{ $procurementId ? 'Edit Pengajuan' : 'Formulir Pengajuan Baru' }}
            </flux:heading>

            @if($procurementId && !$isAdmin)
                @if($item->status == 'pending')
                    <flux:callout variant="warning">
                        Pengajuan Anda masih dalam antrean (Pending). Anda masih dapat mengubah data barang di bawah ini.
                    </flux:callout>
                @elseif($item->status == 'approved' || $item->status == 'approved_partially')
                    <flux:callout variant="success">
                        Pengajuan Anda sudah disetujui Sarpras. Data di bawah ini bersifat read-only.
                    </flux:callout>
                @endif
            @endif

            <form wire:submit.prevent="saveProcurement" class="space-y-4">

                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <div
                        class="space-y-4 @if($procurementId && (Auth::user()->isAdmin() || Auth::user()->isPetugas())) opacity-70 pointer-events-none @endif">
                        <flux:select wire:model="type" label="Kategori Pengajuan" required>
                            <option value="aset">Aset Inventaris</option>
                            <option value="bhp">Barang Habis Pakai (BHP)</option>
                        </flux:select>
                        <flux:input wire:model="item_name" label="Nama Barang" required />
                        <div class="grid grid-cols-2 gap-2">
                            <flux:input wire:model="qty" type="number" label="Jumlah" min="1" required />
                            <flux:input wire:model="estimated_price" type="number" label="Estimasi Harga Satuan (Rp)" />
                        </div>
                        <flux:textarea wire:model="reason" label="Spesifikasi & Alasan" rows="3" required />
                        <div class="space-y-1">
                            <label class="text-sm font-medium text-zinc-700">Foto Pendukung</label>
                            <input type="file" wire:model="photoProcurement" accept="image/*"
                                class="block w-full text-xs ...">
                            @error('photoProcurement') <span class="text-xs text-red-600 block">{{ $message }}</span>
                            @enderror
                            @if ($photoProcurement)
                                <div class="mt-2 relative w-20 h-20 rounded border">
                                    <img src="{{ $photoProcurement->temporaryUrl() }}" class="w-full h-full object-cover">
                                </div>
                            @elseif($procurementId)
                                @php $existingPhoto = \App\Models\AssetProcurement::find($procurementId)->photo; @endphp
                                @if($existingPhoto)
                                    <a href="{{ Storage::url($existingPhoto) }}" target="_blank"
                                        class="text-xs text-blue-600 hover:underline mt-1 block">Lihat Foto Saat Ini</a>
                                @endif
                            @endif
                        </div>
                    </div>

                    {{-- KANAN: Khusus Admin/Petugas (Penyetujuan Anggaran) --}}
                    @if(Auth::user()->isAdmin() || Auth::user()->isPetugas())
                        <div class="space-y-4 p-4 bg-green-50 rounded-lg border border-green-100">
                            <flux:heading size="sm" class="text-green-900">Persetujuan Sarpras (Khusus Admin)</flux:heading>

                            {{-- Input Baru --}}
                            <flux:input wire:model="approved_price" type="number" label="Nominal Disetujui (Total Akhir)"
                                placeholder="Misal: 5000000" class="font-mono" />
                            <flux:input wire:model="approved_qty" type="number" label="Jumlah Disetujui (Qty)"
                                placeholder="Misal: 5" min="0" required />
                            <flux:input wire:model="budget_source" label="Sumber Anggaran"
                                placeholder="Misal: BOS Pusat 2024" />

                            <flux:select wire:model="status" label="Update Status Final">
                                <option value="pending">Pending</option>
                                <option value="approved">Disetujui</option>
                                <option value="rejected">Ditolak</option>
                                <option value="completed">Selesai / Barang Diterima</option>
                            </flux:select>
                            <flux:textarea wire:model="admin_note" label="Catatan Internal Admin (Opsional)" rows="2" />
                        </div>
                    @else
                        
                        @if($procurementId)
                            <div class="space-y-3 p-4 bg-zinc-50 rounded-lg border">
                                <flux:heading size="sm">Status Pengajuan Anda</flux:heading>
                                <div
                                    class="px-3 py-1.5 inline-block text-sm rounded font-medium 
                                                                    @if($item->status == 'pending') bg-yellow-100 text-yellow-800
                                                                    @elseif($item->status == 'approved') bg-green-100 text-green-800 @else bg-red-100 text-red-800 @endif">
                                    {{ ucfirst($item->status) }}
                                </div>
                                @if($admin_note)
                                    <div class="mt-2 text-xs p-2 bg-red-50 border border-red-100 rounded text-red-800">
                                        <strong>Catatan Admin:</strong> {{ $admin_note }}
                                    </div>
                                @endif
                            </div>
                        @endif
                    @endif
                </div>

                <div class="flex justify-end gap-2 pt-4 border-t">
                    <flux:modal.close>
                        <flux:button variant="subtle">Batal</flux:button>
                    </flux:modal.close>
                    <flux:button type="submit" variant="primary">Simpan Perubahan</flux:button>
                </div>
            </form>
        </div>
    </flux:modal>
</div>