<?php

namespace App\Livewire\Sarpras;

use App\Models\RequestModel;
use App\Models\Item;
use App\Models\RequestDetail;
use Livewire\Component;
use Livewire\WithPagination;
use Illuminate\Support\Facades\DB;
use App\Models\Room;
use App\Models\User;

class RequestApproval extends Component
{
    use WithPagination;
    public $search = '';
    public $filterStatus = 'pending';
    public $editingId = null;
    public $editQuantities = [];
    public $isCreateModalOpen = false;
    public $manual_search_user = '';
    public $manual_user_id = '';
    public $manual_room_id = '';
    public $manual_notes = '';
    public $manual_search_item = '';
    public $manualItems = [];
    public function updatedSearch()
    {
        $this->resetPage();
    }
    public function updatedFilterStatus()
    {
        $this->resetPage();
    }
    public function openCreateModal()
    {
        if (!in_array(auth()->user()->role, ['admin', 'petugas'])) {
            session()->flash('error', 'Hanya Admin atau Petugas yang dapat menambahkan permintaan manual.');
            return;
        }

        $this->reset([
            'manual_user_id',
            'manual_room_id',
            'manual_notes',
            'manual_search_item',
            'manualItems',
        ]);
        $this->isCreateModalOpen = true;
    }
    public function clearManualUser()
    {
        $this->manual_user_id = '';
        $this->manual_room_id = '';
        $this->manual_search_user = '';
    }
    public function selectManualUser(int $userId)
    {
        $user = User::where('is_active', true)->find($userId);
        if (!$user) {
            return;
        }

        $this->manual_user_id = $user->id;
        $this->manual_search_user = '';
        $this->manual_room_id = $user->role === 'siswa' ? null : '';
        $this->resetErrorBag(['manual_user_id', 'manual_room_id']);
    }
    public function updatedManualUserId($value)
    {
        $this->manual_room_id = '';

        if (!$value) {
            return;
        }

        $selectedUser = User::find($value);
        if ($selectedUser && $selectedUser->role === 'siswa') {
            $this->manual_room_id = null;
        }
    }

    public function addManualItem(int $itemId)
    {
        $item = Item::find($itemId);
        if (!$item || $item->stock <= 0) {
            return;
        }

        foreach ($this->manualItems as $index => $selected) {
            if ($selected['id'] == $itemId) {
                if ($this->manualItems[$index]['qty'] < $item->stock) {
                    $this->manualItems[$index]['qty']++;
                }
                $this->manual_search_item = '';
                return;
            }
        }

        $this->manualItems[] = [
            'id' => $item->id,
            'name' => $item->name,
            'unit' => $item->unit,
            'stock' => $item->stock,
            'qty' => 1,
        ];

        $this->manual_search_item = '';
        $this->resetErrorBag('manualItems');
    }

    public function removeManualItem(int $index)
    {
        unset($this->manualItems[$index]);
        $this->manualItems = array_values($this->manualItems);
    }

    public function storeManualRequest()
    {
        if (!in_array(auth()->user()->role, ['admin', 'petugas'])) {
            session()->flash('error', 'Akses ditolak.');
            return;
        }

        $requester = User::find($this->manual_user_id);
        if (!$requester) {
            $this->addError('manual_user_id', 'Cari dan pilih nama peminta terlebih dahulu.');
            return;
        }

        $isSiswa = $requester->role === 'siswa';

        $this->validate([
            'manual_user_id' => 'required|exists:users,id',
            'manual_room_id' => $isSiswa ? 'nullable' : 'required|exists:rooms,id',
            'manual_notes' => 'nullable|string|max:500',
            'manualItems' => 'required|array|min:1',
            'manualItems.*.qty' => 'required|integer|min:1',
        ], [
            'manual_user_id.required' => 'Silakan pilih nama peminta.',
            'manual_room_id.required' => 'Silakan pilih ruangan tujuan untuk peminta non-siswa.',
            'manualItems.required' => 'Tambahkan minimal satu jenis barang.',
            'manualItems.*.qty.min' => 'Jumlah barang minimal 1.',
        ]);

        foreach ($this->manualItems as $itemData) {
            $dbItem = Item::find($itemData['id']);
            if (!$dbItem || $itemData['qty'] > $dbItem->stock) {
                session()->flash('error', "Stok '{$itemData['name']}' tidak mencukupi (tersedia: " . ($dbItem->stock ?? 0) . ").");
                return;
            }
        }

        try {
            DB::transaction(function () use ($requester, $isSiswa) {
                $requestModel = RequestModel::create([
                    'user_id' => $requester->id,
                    'type' => $isSiswa ? 'class' : 'room',
                    'class_id' => $isSiswa ? $requester->class_id : null,
                    'room_id' => $isSiswa ? null : $this->manual_room_id,
                    'status' => 'approved',
                    'request_date' => now()->format('Y-m-d'),
                    'notes' => $this->manual_notes,
                    'approved_by' => auth()->id(),
                    'approved_at' => now(),
                ]);

                foreach ($this->manualItems as $itemData) {
                    $item = Item::lockForUpdate()->findOrFail($itemData['id']);

                    if ($itemData['qty'] > $item->stock) {
                        throw new \Exception("Stok {$item->name} tidak mencukupi.");
                    }

                    $item->decrement('stock', $itemData['qty']);

                    RequestDetail::create([
                        'request_id' => $requestModel->id,
                        'item_id' => $item->id,
                        'quantity_requested' => $itemData['qty'],
                        'quantity_approved' => $itemData['qty'],
                    ]);
                }
            });

            $this->isCreateModalOpen = false;
            $this->reset([
                'manual_search_user',
                'manual_user_id',
                'manual_room_id',
                'manual_notes',
                'manual_search_item',
                'manualItems',
            ]);

            session()->flash('message', 'Permintaan manual berhasil dicatat, langsung disetujui, dan stok telah diperbarui.');
        } catch (\Exception $e) {
            session()->flash('error', 'Gagal menyimpan permintaan: ' . $e->getMessage());
        }
    }
    public function render()
    {
        $query = RequestModel::with(['student', 'class', 'room', 'details.item', 'approver'])
            ->when($this->search, function ($q) {
                $q->whereHas('student', function ($sub) {
                    $sub->where('name', 'like', '%' . $this->search . '%');
                });
            });

        if (!empty($this->filterStatus)) {
            $query->where('status', $this->filterStatus);
        }

        $manualUserResults = collect();
        if ($this->isCreateModalOpen && !$this->manual_user_id && mb_strlen(trim($this->manual_search_user)) >= 2) {
            $keyword = '%' . trim($this->manual_search_user) . '%';
            $manualUserResults = User::where('is_active', true)
                ->with('class')
                ->where(function ($q) use ($keyword) {
                    $q->where('name', 'like', $keyword)
                        ->orWhere('email', 'like', $keyword)
                        ->orWhere('role', 'like', $keyword)
                        ->orWhereHas('class', fn ($sub) => $sub->where('name', 'like', $keyword));
                })
                ->orderBy('name')
                ->limit(8)
                ->get();
        }

        $manualAvailableItems = [];
        if ($this->isCreateModalOpen && mb_strlen(trim($this->manual_search_item)) >= 2) {
            $manualAvailableItems = Item::where('stock', '>', 0)
                ->where('name', 'like', '%' . trim($this->manual_search_item) . '%')
                ->orderBy('name')
                ->limit(8)
                ->get();
        }

        $selectedManualUser = $this->manual_user_id ? User::with('class')->find($this->manual_user_id) : null;

        return view('livewire.request-approval', [
            'requests' => $query->latest()->paginate(10),
            'rooms' => Room::orderBy('name')->get(),
            'manualUserResults' => $manualUserResults,
            'manualAvailableItems' => $manualAvailableItems,
            'selectedManualUser' => $selectedManualUser,
        ])->layout('layouts.app');
    }

    public function startEdit($requestId)
    {
        $this->editingId = $requestId;
        $request = RequestModel::with('details')->find($requestId);
        foreach ($request->details as $detail) {
            $this->editQuantities[$detail->id] = $detail->quantity_requested;
        }
    }

    public function approve($requestId)
    {
        try {
            DB::transaction(function () use ($requestId) {
                $request = RequestModel::findOrFail($requestId);

                foreach ($request->details as $detail) {
                    $item = Item::lockForUpdate()->find($detail->item_id);

                    $qtyToApprove = $this->editQuantities[$detail->id] ?? $detail->quantity_requested;

                    if ($item->stock < $qtyToApprove) {
                        throw new \Exception("Stok {$item->name} tidak cukup untuk menyetujui permintaan ini.");
                    }

                    $item->decrement('stock', $qtyToApprove);

                    $detail->update([
                        'quantity_approved' => $qtyToApprove,
                    ]);
                }

                $request->update([
                    'status' => 'approved',
                    'approved_by' => auth()->id(),
                    'approved_at' => now(),
                ]);
            });

            session()->flash('message', 'Permintaan berhasil disetujui dan stok telah diperbarui.');
            $this->editingId = null;
        } catch (\Exception $e) {
            session()->flash('error', $e->getMessage());
        }
    }

    public function reject($requestId)
    {
        RequestModel::findOrFail($requestId)->update([
            'status' => 'rejected',
            'approved_by' => auth()->id(),
            'approved_at' => now(),
        ]);
        session()->flash('message', 'Permintaan telah ditolak.');
    }
}