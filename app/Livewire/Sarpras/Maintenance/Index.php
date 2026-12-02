<?php

namespace App\Livewire\Sarpras\Maintenance;

use Livewire\Component;
use Livewire\WithPagination;
use App\Models\AssetMaintenance;
use Flux;
use Illuminate\Support\Carbon;
use Livewire\WithFileUploads;

class Index extends Component
{
    use WithPagination, WithFileUploads;

    public $search = '';
    public $dateStart = '';
    public $dateEnd = '';
    public $statusFilter = '';
    public ?AssetMaintenance $selectedTicket = null;
    public $modalDetails = false;
    public $modalPhotoPreview = false;
    public $currentPhotoUrl = '';
    protected $listeners = ['refreshIndex' => '$refresh'];
    public $repairNote = '';
    public $adminPhotos = [];
    public function viewDetails($ticketId)
    {
        $this->selectedTicket = AssetMaintenance::with(['user', 'room'])->findOrFail($ticketId);
        $this->repairNote = $this->selectedTicket->repair_note ?? '';
        $this->adminPhotos = [];
        $this->modalDetails = true;
    }

    public function saveCompletion()
    {
        if (!$this->selectedTicket) {
            return;
        }

        $this->validate([
            'repairNote' => 'nullable|string|max:2000',
            'adminPhotos.*' => 'nullable|image|max:4096',
        ]);

        $savedPhotos = $this->selectedTicket->admin_photos ?? [];

        if (!empty($this->adminPhotos)) {
            foreach ($this->adminPhotos as $photo) {
                $savedPhotos[] = $photo->store('maintenance/admin-proofs', 'public');
            }
        }

        $this->selectedTicket->update([
            'status' => 'done',
            'completion_date' => $this->selectedTicket->completion_date ?? now(),
            'repair_note' => $this->repairNote,
            'admin_photos' => $savedPhotos,
        ]);

        $this->selectedTicket->refresh();
        $this->adminPhotos = [];

        Flux::toast('Catatan perbaikan dan bukti foto berhasil disimpan.', variant: 'success');
        $this->dispatch('refreshIndex');
    }
    public function updatedSearch()
    {
        $this->resetPage();
    }
    public function updatedStatusFilter()
    {
        $this->resetPage();
    }
    public function updatedDateStart()
    {
        $this->resetPage();
    }
    public function updatedDateEnd()
    {
        $this->resetPage();
    }

    public function closeModalDetails()
    {
        $this->modalDetails = false;
        $this->skipRender();
    }
    public function openPhotoPreview($url)
    {
        $this->currentPhotoUrl = asset('storage/' . $url);
        $this->modalPhotoPreview = true;
    }
    public function render()
    {

        $query = AssetMaintenance::query()
            ->with(['user', 'room'])
            ->latest();

        if (!empty($this->search)) {
            $query->where(function ($q) {
                $q->where('facility_name', 'like', '%' . $this->search . '%')
                    ->orWhereHas('user', function ($userQuery) {
                        $userQuery->where('name', 'like', '%' . $this->search . '%');
                    });
            });
        }

        if (!empty($this->dateStart)) {
            $query->whereDate('created_at', '>=', Carbon::parse($this->dateStart));
        }
        if (!empty($this->dateEnd)) {
            $query->whereDate('created_at', '<=', Carbon::parse($this->dateEnd));
        }
        if (!empty($this->statusFilter)) {
            $query->where('status', $this->statusFilter);
        }

        $maintenances = $query->paginate(10);

        return view('livewire.sarpras.maintenance.index', [
            'maintenances' => $maintenances,
        ])->layout('layouts.app');
    }
    public function updateStatus($id, $newStatus)
    {
        $maintenance = AssetMaintenance::findOrFail($id);

        $validStatuses = ['pending', 'process', 'done', 'rejected', 'cancelled'];
        if (!in_array($newStatus, $validStatuses)) {
            Flux::toast('Status tidak valid.', variant: 'danger');
            return;
        }

        $data = ['status' => $newStatus];

        if ($newStatus === 'done') {
            $data['completion_date'] = $maintenance->completion_date ?? now();
        } else {
            $data['completion_date'] = null;
        }

        $maintenance->update($data);

        Flux::toast('Status tiket berhasil diupdate.', variant: 'success');
        $this->dispatch('refreshIndex');
    }

    public function getStatusColor($status)
    {
        return match ($status) {
            'pending' => 'amber',
            'process' => 'sky',
            'done' => 'emerald',
            'rejected' => 'red',
            'cancelled' => 'zinc',
            default => 'zinc',
        };
    }
    public function getStatusLabel($status)
    {
        return match ($status) {
            'pending' => 'Menunggu Verifikasi',
            'process' => 'Sedang Dikerjakan',
            'done' => 'Selesai',
            'rejected' => 'Ditolak',
            'cancelled' => 'Dibatalkan',
            default => ucfirst($status),
        };
    }
}