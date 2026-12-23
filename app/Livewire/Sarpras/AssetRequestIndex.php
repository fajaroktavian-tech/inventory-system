<?php

namespace App\Livewire\Sarpras;

use App\Models\Asset;
use App\Models\AssetProcurement;
use App\Models\AssetMaintenance;
use Livewire\Component;
use Livewire\WithPagination;
use Illuminate\Support\Facades\Auth;
use App\Models\Room;
use Livewire\WithFileUploads;
use Illuminate\Support\Facades\Storage;
use Spatie\Image\Image; 
use Spatie\Image\Enums\Fit;
use Maatwebsite\Excel\Facades\Excel;
use App\Exports\ProcurementsExport;
use Illuminate\Database\Eloquent\Builder;

class AssetRequestIndex extends Component
{
    use WithPagination, WithFileUploads;
    public $activeTab = 'procurement';
    public $search = '';
    public $filterStatus = '';
    public $procurementId, $type = 'aset', $item_name, $qty = 1, $estimated_price, $reason, $status;
    public $photoProcurement;
    public $isModalOpen = false;
    public $isGuideOpen = false;
    public $approved_price;
    public $budget_source;
    public $admin_note;
    public $approved_qty;
    public $isAdmin;

    public function boot()
    {
        $user = Auth::user();
        if ($user) {
            $this->isAdmin = $user->isAdmin() || $user->isPetugas();
        } else {
            $this->isAdmin = false;
        }
    }

    protected $rules = [];
    public function rules()
    {
        $user = Auth::user();
        $isAdmin = $user->isAdmin() || $user->isPetugas();

        $baseRules = [
            'type' => 'required|in:aset,bhp',
            'item_name' => 'required|string|max:255',
            'qty' => 'required|integer|min:1',
            'estimated_price' => 'nullable|numeric|min:0',
            'reason' => 'required|string',
            'photoProcurement' => 'nullable|image|max:2048',
        ];

        if ($isAdmin) {
            $adminRules = [
                'status' => 'required|in:pending,approved,approved_partially,rejected,completed,cancelled',
                'approved_price' => 'nullable|numeric|min:0',
                'approved_qty' => 'nullable|integer|min:0',
                'budget_source' => 'nullable|string|max:255',
                'admin_note' => 'nullable|string',
            ];
            return array_merge($baseRules, $adminRules);
        }

        return $baseRules;
    }
    public function updatedSearch()
    {
        $this->resetPage();
    }
    public function updatedFilterStatus()
    {
        $this->resetPage();
    }
    public function render()
    {
        $user = Auth::user();

        $procurements = AssetProcurement::with('user')
            ->when(!$user->isAdmin() && !$user->isPetugas(), function ($q) use ($user) {
                $q->where('user_id', $user->id);
            })
            ->where(function ($q) {
                $q->where('item_name', 'like', '%' . $this->search . '%')
                    ->orWhere('reason', 'like', '%' . $this->search . '%')
                    ->orWhereHas('user', function (Builder $query) {
                        $query->where('name', 'like', '%' . $this->search . '%');
                    });
            })
            ->when($this->filterStatus, function ($q) {
                $q->where('status', $this->filterStatus);
            })
            ->latest()
            ->paginate(10);

        return view('livewire.sarpras.asset-request-index', [
            'procurements' => $procurements,
        ])->layout('layouts.app');
    }
    public function openModal($id = null)
    {
        $this->resetErrorBag();

        if ($id) {
            $procurement = AssetProcurement::findOrFail($id);
            if ($procurement->user_id !== Auth::id() && !Auth::user()->isAdmin() && !Auth::user()->isPetugas()) {
                session()->flash('message', 'Akses ditolak.');
                return;
            }

            $this->procurementId = $procurement->id;
            $this->type = $procurement->type;
            $this->item_name = $procurement->item_name;
            $this->qty = $procurement->qty;
            $this->estimated_price = $procurement->estimated_price;
            $this->approved_price = $procurement->approved_price; 
            $this->budget_source = $procurement->budget_source;   
            $this->approved_qty = $procurement->approved_qty;
            $this->reason = $procurement->reason;
            $this->admin_note = $procurement->admin_note;
            $this->status = $procurement->status;
        } else {
            $this->resetForm();
        }

        $this->activeTab = 'procurement';
        $this->isModalOpen = true;
    }

    public function saveProcurement()
    {
        $this->validate();

        $data = [
            'type' => $this->type,
            'item_name' => $this->item_name,
            'qty' => $this->qty,
            'estimated_price' => $this->estimated_price,
            'reason' => $this->reason,
            'admin_note' => $this->admin_note,
            'status' => $this->status,
        ];

        if (Auth::user()->isAdmin() || Auth::user()->isPetugas()) {
            $data['approved_price'] = $this->approved_price;
            $data['approved_qty'] = $this->approved_qty;
            $data['budget_source'] = $this->budget_source;
        }

        if ($this->photoProcurement) {
            if ($this->procurementId) {
                $old = AssetProcurement::find($this->procurementId);
                if ($old && $old->photo) Storage::disk('public')->delete($old->photo);
            }
            $data['photo'] = $this->photoProcurement->store('procurements', 'public');
        }

        if ($this->procurementId) {
            $proc = AssetProcurement::findOrFail($this->procurementId);
            $proc->update($data);
            session()->flash('message', 'Pengajuan berhasil diperbarui.');
        } else {
            $data['user_id'] = Auth::id();
            $data['status'] = 'pending';
            AssetProcurement::create($data);
            session()->flash('message', 'Pengajuan berhasil dibuat.');
        }

        $this->isModalOpen = false;
        $this->resetForm();
    }
    public function updateStatus($id, $status)
    {
        if (!Auth::user()->isAdmin() && !Auth::user()->isPetugas()) {
            return;
        }

        $item = AssetProcurement::findOrFail($id);
        $dataToUpdate = ['status' => $status];

        if ($status === 'approved') {
            if (empty($item->estimated_price) || $item->estimated_price == 0) {
                session()->flash('message', 'Harga Estimasi kosong. Harap klik tombol "Edit" untuk mengisi Nominal Disetujui secara manual.');
                return;
           }
           $dataToUpdate['approved_price'] = $item->estimated_price;
             if (empty($item->approved_qty)) {
                $dataToUpdate['approved_qty'] = $item->qty;
             }
        } 
        elseif ($status === 'approved_partially') {
            if (empty($item->approved_price)) {
                 $dataToUpdate['approved_price'] = $item->estimated_price ?? 0;
            }
            if (empty($item->approved_qty)) {
                $dataToUpdate['approved_qty'] = $item->qty;
            }  
            if (empty($item->admin_note)) {
                session()->flash('message', 'Status diubah ke Parsial. Harap edit untuk menyesuaikan Qty Disetujui dan menambahkan catatan.');
            }
        }

        $item->update($dataToUpdate);

        session()->flash('message', 'Status berhasil diperbarui.');
    }

    public function deleteRequest($id)
    {
        if (!Auth::user()->isAdmin() && !Auth::user()->isPetugas()) {
            session()->flash('message', 'Akses ditolak.');
            return;
        }

        $item = AssetProcurement::findOrFail($id);

        if ($item->status !== 'pending') {
            session()->flash('message', 'Hanya data berstatus Pending yang dapat dihapus permanen.');
            return;
        }

        if ($item->photo) {
            Storage::disk('public')->delete($item->photo);
        }

        $item->delete();

        session()->flash('message', 'Pengajuan berhasil dihapus permanen.');
    }

    public function cancelRequest($id)
    {
        $item = AssetProcurement::findOrFail($id);

        if ($item->user_id !== Auth::id()) {
            session()->flash('message', 'Akses ditolak.');
            return;
        }

        if ($item->status !== 'pending') {
            session()->flash('message', 'Pengajuan sudah diproses, tidak dapat dibatalkan.');
            return;
        }

        $item->update(['status' => 'cancelled']);

        session()->flash('message', 'Pengajuan berhasil dibatalkan.');
    }
    public function mount()
    {
        $user = Auth::user();
        $allowedProcurementRoles = ['admin', 'petugas', 'owner', 'koordinator_guru', 'petugas_perpus', 'hubin', 'kaprog', 'bk', 'kesiswaan', 'kurikulum'];
        
        if (!in_array($user->role, $allowedProcurementRoles)) {
            $this->activeTab = 'maintenance';
        }
    }
    private function resetForm()
    {
        $this->reset([
            'procurementId',
            'type',
            'item_name',
            'qty',
            'estimated_price',
            'reason',
            'photoProcurement'
        ]);
        $this->qty = 1;
        $this->type = 'aset';
    }
    public function exportExcel()
    {
        $user = Auth::user();

        // Proteksi keamanan tambahan, hanya boleh diakses admin/petugas
        if (!$user->isAdmin() && !$user->isPetugas()) {
            session()->flash('message', 'Akses ditolak.');
            return;
        }

        $tanggal = now()->format('Y-m-d_His');
        $namaFile = "Laporan_Pengadaan_{$tanggal}.xlsx";

        // Panggil class Export dan download file nya
        return Excel::download(new ProcurementsExport($this->filterStatus), $namaFile);
    }
}