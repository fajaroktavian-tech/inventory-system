<?php

namespace App\Livewire\Sarpras\Maintenance;

use App\Models\AssetMaintenance;
use Flux;
use Illuminate\Support\Facades\Auth;
use Livewire\Component;
use Livewire\WithPagination;

class History extends Component
{
    use WithPagination;

    public $search = '';
    public $statusFilter = '';

    public ?AssetMaintenance $selectedTicket = null;
    public $modalDetails = false;
    public $modalPhotoPreview = false;
    public $currentPhotoUrl = '';

    public function updatedSearch()
    {
        $this->resetPage();
    }

    public function updatedStatusFilter()
    {
        $this->resetPage();
    }

    public function viewDetails($ticketId)
    {
        $this->selectedTicket = AssetMaintenance::with(['room', 'asset'])
            ->where('user_id', Auth::id())
            ->findOrFail($ticketId);

        $this->modalDetails = true;
    }

    public function openPhotoPreview($path)
    {
        $this->currentPhotoUrl = asset('storage/' . $path);
        $this->modalPhotoPreview = true;
    }
    public function cancelTicket($ticketId)
    {
        $ticket = AssetMaintenance::where('user_id', Auth::id())->findOrFail($ticketId);

        if ($ticket->status !== 'pending') {
            Flux::toast('Laporan yang sudah diproses tidak dapat dibatalkan.', variant: 'danger');
            return;
        }

        $ticket->update(['status' => 'cancelled']);

        if ($this->selectedTicket && $this->selectedTicket->id === $ticket->id) {
            $this->selectedTicket->refresh();
        }

        Flux::toast('Laporan berhasil dibatalkan.', variant: 'success');
    }

    public function getStatusColor($status)
    {
        return match ($status) {
            'pending'   => 'amber',
            'process'   => 'sky',
            'done'      => 'emerald',
            'rejected'  => 'red',
            'cancelled' => 'zinc',
            default     => 'zinc',
        };
    }

    public function getStatusLabel($status)
    {
        return match ($status) {
            'pending'   => 'Menunggu Verifikasi',
            'process'   => 'Sedang Dikerjakan',
            'done'      => 'Selesai',
            'rejected'  => 'Ditolak',
            'cancelled' => 'Dibatalkan',
            default     => ucfirst($status),
        };
    }

    public function render()
    {
        $baseQuery = AssetMaintenance::where('user_id', Auth::id());

        $stats = [
            'total'   => (clone $baseQuery)->count(),
            'pending' => (clone $baseQuery)->where('status', 'pending')->count(),
            'process' => (clone $baseQuery)->where('status', 'process')->count(),
            'done'    => (clone $baseQuery)->where('status', 'done')->count(),
        ];

        $query = (clone $baseQuery)
            ->with(['room', 'asset'])
            ->latest();

        if (!empty($this->search)) {
            $query->where(function ($q) {
                $q->where('facility_name', 'like', '%' . $this->search . '%')
                  ->orWhere('damage_description', 'like', '%' . $this->search . '%');
            });
        }

        if (!empty($this->statusFilter)) {
            $query->where('status', $this->statusFilter);
        }

        return view('livewire.sarpras.maintenance.history', [
            'maintenances' => $query->paginate(10),
            'stats' => $stats,
        ])->layout('layouts.app');
    }
}