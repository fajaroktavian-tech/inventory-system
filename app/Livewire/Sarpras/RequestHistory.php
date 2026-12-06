<?php

namespace App\Livewire\Sarpras;

use App\Exports\MyRequestExport;
use App\Models\RequestModel;
use Livewire\Component;
use Livewire\WithPagination;
use Maatwebsite\Excel\Facades\Excel;

class RequestHistory extends Component
{
    use WithPagination;

    public $searchItem = '';
    public $filterStatus = '';
    public $filterDate = '';

    public function updatingSearchItem()
    {
        $this->resetPage();
    }

    public function updatedFilterStatus()
    {
        $this->resetPage();
    }

    public function updatedFilterDate()
    {
        $this->resetPage();
    }

    public function resetFilters()
    {
        $this->reset(['searchItem', 'filterStatus', 'filterDate']);
        $this->resetPage();
    }

    public function render()
    {
        $query = RequestModel::with(['details.item', 'room', 'class'])
            ->where('user_id', auth()->id());
        if (filled(trim($this->searchItem))) {
            $keyword = '%' . trim($this->searchItem) . '%';
            $query->whereHas('details.item', function ($sub) use ($keyword) {
                $sub->where('name', 'like', $keyword);
            });
        }

        // Filter Status
        if ($this->filterStatus) {
            $query->where('status', $this->filterStatus);
        }

        // Filter Tanggal
        if ($this->filterDate) {
            $query->whereDate('request_date', $this->filterDate);
        }

        return view('livewire.request-history', [
            'requests' => $query->latest()->paginate(10),
        ]);
    }

    public function exportExcel()
    {
        $filename = 'Riwayat_Permintaan_' . auth()->user()->name . '_' . now()->format('Ymd') . '.xlsx';

        return Excel::download(
            new MyRequestExport($this->filterStatus, $this->filterDate),
            $filename
        );
    }
}