<?php

namespace App\Livewire;

use App\Models\Room;
use Livewire\Component;
use Livewire\WithPagination;

class RoomManagement extends Component
{
    use WithPagination;

    public $search = '';
    public $roomId, $name;
    public $selectedRoom;
    public $totalValue = 0;
    public $isModalOpen = false;
    public $assetsData = [];
    public $isRoomGuideOpen = false;

    public function updatingSearch()
    {
        $this->resetPage();
    }

    public function render()
    {
        $rooms = Room::withCount([
                'assets',
                'assets as good_assets_count' => fn ($query) => $query->where('condition', 'baik'),
                'assets as issue_assets_count' => fn ($query) => $query->where('condition', '!=', 'baik'),
            ])
            ->where('name', 'like', '%' . $this->search . '%')
            ->latest()
            ->paginate(10);

        return view('livewire.room-management', [
            'rooms' => $rooms,
        ])->layout('layouts.app');
    }

    public function create()
    {
        $this->reset(['name', 'roomId']);
        $this->isModalOpen = true;
    }

    public function edit($id)
    {
        $room = Room::findOrFail($id);
        $this->roomId = $id;
        $this->name = $room->name;
        $this->isModalOpen = true;
    }

    public function store()
    {
        $this->validate([
            'name' => 'required|unique:rooms,name,' . $this->roomId,
        ]);

        Room::updateOrCreate(['id' => $this->roomId], ['name' => $this->name]);

        $this->isModalOpen = false;
        session()->flash('message', 'Data Ruangan berhasil disimpan.');
    }

    public function delete($id)
    {
        $room = Room::withCount('assets')->findOrFail($id);

        if ($room->assets_count > 0) {
            session()->flash(
                'error',
                "Ruangan \"{$room->name}\" tidak dapat dihapus karena masih memiliki {$room->assets_count} unit aset. Silakan pindahkan/mutasi aset terlebih dahulu."
            );
            return;
        }

        $room->delete();
        session()->flash('message', 'Data Ruangan berhasil dihapus.');
    }

    public function showAssets($roomId)
    {
        $this->selectedRoom = Room::with(['assets.itemInfo', 'assets.pic'])->find($roomId);

        if ($this->selectedRoom) {
            $this->totalValue = $this->selectedRoom->assets->sum('price');

            $this->assetsData = $this->selectedRoom->assets->map(fn ($asset) => [
                'name' => $asset->itemInfo->name,
                'sn' => $asset->serial_number ?? '-',
                'condition' => $asset->condition,
                'source' => $asset->source_fund,
            ])->toArray();
        }

        $this->js("\$flux.modal('room-assets-modal').show()");
    }

    public function printDir()
    {
        if (!$this->selectedRoom) {
            return;
        }

        $this->dispatch('trigger-print-dir', [
            'roomName' => $this->selectedRoom->name,
            'picName' => $this->selectedRoom->assets->first()->pic->name ?? '-',
            'totalValue' => 'Rp ' . number_format($this->totalValue, 0, ',', '.'),
            'assets' => $this->assetsData,
        ]);
    }

    public function showQr($roomId)
    {
        $this->selectedRoom = Room::withCount('assets')->findOrFail($roomId);
        $this->js("\$flux.modal('room-qr-modal').show()");
    }
}