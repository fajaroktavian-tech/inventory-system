<div class="p-6 space-y-6">
    <div class="flex flex-col md:flex-row md:items-center justify-between gap-4">
        <div>
            <flux:heading size="xl">Manajemen Persetujuan Permintaan</flux:heading>
            <flux:subheading>Kelola permintaan barang masuk dari siswa dan pantau riwayat keputusannya.
            </flux:subheading>
        </div>
        @if(in_array(auth()->user()->role, ['admin', 'petugas']))
            <flux:button variant="primary" icon="plus" wire:click="openCreateModal">
                Tambah Permintaan
            </flux:button>
        @endif
    </div>

    <!-- FILTER & PENCARIAN -->
    <div class="flex flex-col md:flex-row items-center justify-between gap-4 bg-white p-4 rounded-xl border shadow-sm">
        <div class="flex items-center gap-3 w-full md:w-auto flex-1">
            <flux:input wire:model.live.debounce.300ms="search" icon="magnifying-glass" placeholder="Cari nama siswa..."
                class="w-full md:max-w-xs" />
            <flux:select wire:model.live="filterStatus" class="w-auto min-w-[160px] md:max-w-[180px]">
                <option value="">Semua Status</option>
                <option value="pending">Pending (Menunggu)</option>
                <option value="approved">Disetujui</option>
                <option value="rejected">Ditolak</option>
            </flux:select>
        </div>
    </div>

    @if (session()->has('message'))
        <div class="p-3 text-sm text-white bg-green-500 rounded-lg shadow-sm">{{ session('message') }}</div>
    @endif
    @if (session()->has('error'))
        <div class="p-3 text-sm text-white bg-red-500 rounded-lg shadow-sm">{{ session('error') }}</div>
    @endif

    <div class="space-y-4">
        @forelse($requests as $request)
            <div class="bg-white border rounded-xl shadow-sm p-5 hover:border-blue-300 transition">
                <div class="flex justify-between items-start mb-4">
                    <div class="flex items-center gap-3">
                        <div
                            class="size-10 bg-zinc-100 rounded-full flex items-center justify-center font-bold text-blue-600 border">
                            {{ substr($request->student->name, 0, 1) }}
                        </div>
                        <div>
                            <p class="font-bold text-zinc-800">{{ $request->student->name }}</p>
                            <p class="text-xs text-zinc-500">
                                {{ $request->type == 'class' ? 'Kelas: ' . ($request->class->name ?? '-') : '🏢 Ruang: ' . ($request->room->name ?? '-') }}
                                • Diajukan: {{ \Carbon\Carbon::parse($request->request_date)->translatedFormat('d M Y') }}
                            </p>
                        </div>
                    </div>

                    <!-- BADGE STATUS DINAMIS -->
                    @php
                        $badgeColor = match ($request->status) {
                            'pending' => 'yellow',
                            'approved' => 'green',
                            'rejected' => 'red',
                            default => 'zinc'
                        };
                    @endphp
                    <div class="flex flex-col items-end gap-1">
                        <flux:badge :color="$badgeColor" size="sm" inset="top bottom">
                            {{ ucfirst($request->status) }}
                        </flux:badge>
                        @if($request->status === 'pending')
                            @php $umurHari = (int) \Carbon\Carbon::parse($request->request_date)->startOfDay()->diffInDays(now()->startOfDay()); @endphp
                            <span class="rounded px-1.5 py-0.5 text-xs font-semibold
                                {{ $umurHari >= 7 ? 'bg-red-100 text-red-700' : ($umurHari >= 3 ? 'bg-orange-100 text-orange-700' : 'bg-yellow-100 text-yellow-800') }}">
                                {{ $umurHari === 0 ? 'Menunggu sejak hari ini' : 'Menunggu ' . $umurHari . ' hari' }}
                            </span>
                        @endif
                    </div>
                </div>

                @if($request->notes)
                    <div class="mb-4 p-2 bg-zinc-50 rounded border-l-4 border-zinc-300 text-sm text-zinc-600">
                        "{{ $request->notes }}"
                    </div>
                @endif

                <div class="bg-zinc-50 rounded-lg p-3 mb-4">
                    <table class="w-full text-sm">
                        <thead class="text-zinc-500 border-b">
                            <tr>
                                <th class="text-left pb-2">Nama Barang</th>
                                <th class="text-center pb-2">Diminta</th>
                                <th class="text-right pb-2">{{ $request->status == 'pending' ? 'Aksi Stok' : 'Disetujui' }}
                                </th>
                            </tr>
                        </thead>
                        <tbody class="divide-y">
                            @foreach($request->details as $detail)
                                <tr>
                                    <td class="py-2">{{ $detail->item->name }}</td>
                                    <td class="py-2 text-center font-medium">{{ $detail->quantity_requested }}
                                        {{ $detail->item->unit }}</td>
                                    <td class="py-2 text-right">
                                        @if($request->status == 'pending')
                                            @if($editingId == $request->id)
                                                <input type="number" wire:model="editQuantities.{{ $detail->id }}"
                                                    class="w-16 text-right border rounded px-1 text-sm text-blue-600 focus:ring-1 focus:ring-blue-500">
                                            @else
                                                <span class="text-zinc-400 italic">Sesuai permintaan</span>
                                            @endif
                                        @else
                                            <!-- Tampilkan hasil kuantitas yang disetujui untuk riwayat -->
                                            <span
                                                class="font-bold text-zinc-700">{{ $detail->quantity_approved ?? $detail->quantity_requested }}
                                                {{ $detail->item->unit }}</span>
                                        @endif
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>

                <!-- BAGIAN Kaki Kartu / Tombol Aksi -->
                <div
                    class="flex flex-col md:flex-row justify-between items-start md:items-center text-xs text-zinc-500 pt-3 border-t gap-2">
                    <div>
                        @if($request->status != 'pending' && $request->approved_at)
                            <span class="font-medium text-zinc-700">
                                {{ $request->status == 'approved' ? 'Disetujui' : 'Ditolak' }} oleh
                                <span class="text-blue-600">{{ $request->approver->name ?? 'Admin' }}</span>
                                pada {{ \Carbon\Carbon::parse($request->approved_at)->translatedFormat('d M Y H:i') }}
                            </span>
                        @else
                            <span class="italic text-zinc-400">Status menunggu tindakan</span>
                        @endif
                    </div>

                    <div class="flex gap-2 self-end md:self-auto">
                        @if($request->status == 'pending')
                            @if($editingId == $request->id)
                                <flux:button size="sm" variant="ghost" wire:click="$set('editingId', null)">Batal Edit</flux:button>
                                <flux:button size="sm" color="blue" icon="check" wire:click="approve({{ $request->id }})">Setujui
                                    Hasil Edit</flux:button>
                            @else
                                <flux:button size="sm" variant="danger" color="red" wire:click="reject({{ $request->id }})"
                                    wire:confirm="Tolak permintaan ini?">Tolak</flux:button>
                                <flux:button size="sm" variant="primary" color="yellow" icon="pencil-square"
                                    wire:click="startEdit({{ $request->id }})">Edit Qty</flux:button>
                                <flux:button size="sm" variant="primary" color="green" icon="hand-thumb-up"
                                    wire:click="approve({{ $request->id }})">Setujui Langsung</flux:button>
                            @endif
                        @else
                            <span class="italic text-zinc-400 font-medium">Selesai diproses</span>
                        @endif
                    </div>
                </div>
            </div>
        @empty
            <div class="text-center py-12 bg-zinc-50 rounded-xl border-2 border-dashed">
                <flux:icon name="inbox" class="mx-auto size-12 text-zinc-300" />
                <p class="mt-2 text-zinc-500">Tidak ada data permintaan ditemukan.</p>
            </div>
        @endforelse
    </div>

    <div class="mt-4">
        {{ $requests->links() }}
    </div>
   {{-- MODAL TAMBAH PERMINTAAN MANUAL (ADMIN & PETUGAS) --}}
   @if(in_array(auth()->user()->role, ['admin', 'petugas']))
        <flux:modal wire:model="isCreateModalOpen" class="md:w-[620px]">
            <form wire:submit="storeManualRequest" class="space-y-5">
                <div>
                    <flux:heading size="lg">Tambah Permintaan Barang Manual</flux:heading>
                    <flux:subheading>Permintaan akan langsung berstatus <strong>Disetujui (Approved)</strong> dan stok otomatis berkurang.</flux:subheading>
                </div>

                {{-- PENCARIAN NAMA PEMINTA --}}
                <div class="space-y-2">
                    @if($selectedManualUser)
                        <div class="p-3 rounded-xl bg-zinc-50 border border-zinc-200 flex items-center justify-between gap-3">
                            <div>
                                <p class="text-[11px] font-semibold uppercase tracking-wider text-zinc-500">Peminta Terpilih</p>
                                <p class="font-bold text-sm text-zinc-900">
                                    {{ $selectedManualUser->name }}
                                    <span class="text-xs font-normal text-zinc-500">
                                        ({{ strtoupper($selectedManualUser->role) }}{{ $selectedManualUser->class ? ' • ' . $selectedManualUser->class->name : '' }})
                                    </span>
                                </p>
                            </div>
                            <flux:button type="button" size="xs" variant="ghost" wire:click="clearManualUser">
                                Ganti
                            </flux:button>
                        </div>
                    @else
                        <div class="relative">
                            <flux:input wire:model.live.debounce.300ms="manual_search_user" icon="magnifying-glass"
                                label="Cari Nama Peminta (Siswa / Guru / Staff)"
                                placeholder="Ketik minimal 2 huruf nama, kelas, atau role..." />

                            @if(count($manualUserResults) > 0)
                                <div class="absolute z-50 w-full bg-white border border-zinc-200 rounded-xl shadow-lg mt-1 max-h-60 overflow-y-auto">
                                    @foreach($manualUserResults as $u)
                                        <button type="button" wire:click="selectManualUser({{ $u->id }})"
                                            class="w-full text-left px-4 py-2.5 hover:bg-zinc-50 flex items-center justify-between border-b last:border-0 text-sm">
                                            <div>
                                                <p class="font-semibold text-zinc-900">{{ $u->name }}</p>
                                                <p class="text-xs text-zinc-500">
                                                    {{ strtoupper($u->role) }}
                                                    @if($u->class)
                                                        • Kelas {{ $u->class->name }}
                                                    @endif
                                                </p>
                                            </div>
                                            <span class="text-xs font-bold text-blue-600">Pilih</span>
                                        </button>
                                    @endforeach
                                </div>
                            @elseif(mb_strlen(trim($manual_search_user)) >= 2)
                                <div class="mt-1 p-2.5 rounded-lg bg-zinc-50 border border-zinc-200 text-xs text-zinc-500">
                                    Tidak ditemukan pengguna aktif dengan kata kunci "{{ $manual_search_user }}".
                                </div>
                            @endif
                        </div>
                    @endif

                    @error('manual_user_id') <p class="text-xs text-red-600">{{ $message }}</p> @enderror
                </div>

                {{-- TUJUAN KELAS (OTOMATIS UNTUK SISWA) ATAU RUANGAN (UNTUK GURU/STAFF) --}}
                @if($selectedManualUser)
                    @if($selectedManualUser->role === 'siswa')
                        <div class="p-3 rounded-lg bg-blue-50 border border-blue-200 text-xs text-blue-900">
                            Peminta adalah <strong>Siswa</strong> — otomatis dialokasikan ke kelas:
                            <strong>{{ $selectedManualUser->class->name ?? 'Kelas belum diatur' }}</strong>.
                        </div>
                    @else
                        <flux:select wire:model="manual_room_id" label="Ruangan Tujuan (Untuk Guru / Staff)" required>
                            <option value="">-- Pilih Ruangan --</option>
                            @foreach($rooms as $r)
                                <option value="{{ $r->id }}">{{ $r->name }}</option>
                            @endforeach
                        </flux:select>
                    @endif
                @endif

                {{-- PENCARIAN & TAMBAH MULTIPLE JENIS BARANG --}}
                <div class="relative">
                    <flux:input wire:model.live.debounce.300ms="manual_search_item" icon="magnifying-glass"
                        label="Cari & Tambah Barang BHP (Bisa Lebih dari 1 Jenis)"
                        placeholder="Ketik minimal 2 huruf nama barang..." />

                    @if(count($manualAvailableItems) > 0)
                        <div class="absolute z-50 w-full bg-white border border-zinc-200 rounded-xl shadow-lg mt-1 max-h-60 overflow-y-auto">
                            @foreach($manualAvailableItems as $item)
                                @php $alreadyAdded = collect($manualItems)->contains('id', $item->id); @endphp
                                <button type="button" wire:click="addManualItem({{ $item->id }})"
                                    class="w-full text-left px-4 py-2.5 hover:bg-zinc-50 flex items-center justify-between border-b last:border-0 text-sm">
                                    <div>
                                        <p class="font-semibold text-zinc-900">{{ $item->name }}</p>
                                        <p class="text-xs text-zinc-500">Stok tersedia: {{ $item->stock }} {{ $item->unit }}</p>
                                    </div>
                                    <span class="text-xs font-bold {{ $alreadyAdded ? 'text-emerald-600' : 'text-blue-600' }}">
                                        {{ $alreadyAdded ? '+ Tambah Qty' : '+ Pilih' }}
                                    </span>
                                </button>
                            @endforeach
                        </div>
                    @endif
                </div>

                @error('manualItems') <p class="text-xs text-red-600">{{ $message }}</p> @enderror

                {{-- DAFTAR BARANG TERPILIH --}}
                <div class="space-y-2">
                    <div class="flex items-center justify-between text-xs text-zinc-500">
                        <span class="font-semibold">Daftar Barang Diminta ({{ count($manualItems) }} jenis)</span>
                        @if(count($manualItems) > 0)
                            <span>Atur jumlah per barang</span>
                        @endif
                    </div>

                    <div class="space-y-2 max-h-56 overflow-y-auto">
                        @forelse($manualItems as $index => $item)
                            <div class="p-3 bg-zinc-50 rounded-lg border flex items-center justify-between gap-3">
                                <div class="flex-1 min-w-0">
                                    <p class="font-semibold text-sm text-zinc-900 truncate">{{ $item['name'] }}</p>
                                    <p class="text-xs text-zinc-500">Stok tersedia: {{ $item['stock'] }} {{ $item['unit'] }}</p>
                                </div>
                                <div class="flex items-center gap-1.5">
                                    <flux:input type="number" min="1" max="{{ $item['stock'] }}"
                                        wire:model.live="manualItems.{{ $index }}.qty" size="sm" class="w-24" />
                                    <span class="text-xs text-zinc-500">{{ $item['unit'] }}</span>
                                </div>
                                <button type="button" wire:click="removeManualItem({{ $index }})"
                                    class="text-red-600 hover:bg-red-50 p-1.5 rounded-lg" title="Hapus barang">
                                    <flux:icon name="trash" size="sm" />
                                </button>
                            </div>
                        @empty
                            <div class="p-4 text-center border border-dashed rounded-lg text-xs text-zinc-400 italic">
                                Belum ada barang dipilih. Cari barang di atas untuk menambahkan satu atau lebih jenis barang.
                            </div>
                        @endforelse
                    </div>
                </div>

                <flux:textarea wire:model="manual_notes" label="Catatan (Opsional)" rows="2"
                    placeholder="Contoh: Keperluan Rapat Guru / Praktik..." />

                <div class="flex justify-end gap-2 pt-2">
                    <flux:button type="button" variant="ghost" wire:click="$set('isCreateModalOpen', false)">Batal</flux:button>
                    <flux:button type="submit" variant="primary" wire:loading.attr="disabled">
                        Simpan & Setujui
                    </flux:button>
                </div>
            </form>
        </flux:modal>
    @endif
</div>