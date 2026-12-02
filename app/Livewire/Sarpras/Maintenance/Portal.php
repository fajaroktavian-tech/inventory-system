<?php

namespace App\Livewire\Sarpras\Maintenance;

use Livewire\Component;
use Livewire\WithFileUploads;
use App\Models\AssetMaintenance;
use App\Models\Room;
use Illuminate\Support\Facades\Auth;

class Portal extends Component
{
    use WithFileUploads;

    public $facility_name;
    public $room_id;
    public $damage_description;
    public $photos = [];// Array untuk menampung temporary upload files

    // Validasi Rules
    protected $rules = [
        'facility_name' => 'required|string|max:255',
        'room_id' => 'required|exists:rooms,id', 
        'damage_description' => 'required|string|min:10', 
        'photos' => 'required|array|min:1', 
        'photos.*' => 'image|max:10240', 
    ];

    protected $messages = [
        'facility_name.required' => 'Nama ruangan atau fasilitas harus diisi.',
        'room_id.required' => 'Lokasi/Ruangan harus dipilih.',
        'photos.required' => 'Harap lampirkan setidaknya satu foto bukti kerusakan.',
        'photos.min' => 'Harap lampirkan setidaknya satu foto bukti kerusakan.',
        'damage_description.required' => 'Deskripsi kerusakan tidak boleh kosong.',
        'damage_description.min' => 'Deskripsi kerusakan terlalu singkat, minimal 10 karakter.',
    ];

    public function render()
    {
        return view('livewire.sarpras.maintenance.portal', [
            'rooms' => Room::orderBy('name')->get(), 
        ])->layout('layouts.app'); 
    }

    public function submitReport()
    {
      
        $this->validate();

        $photoPaths = [];

        if ($this->photos) {
            foreach ($this->photos as $photo) {
                // Simpan ke disk 'public', folder 'maintenances'
                $path = $photo->store('maintenances', 'public');
                $photoPaths[] = $path;
            }
        }

        AssetMaintenance::create([
            'user_id' => Auth::id(), 
            'facility_name' => $this->facility_name,
            'room_id' => $this->room_id,
            'damage_description' => $this->damage_description,
            'photos' => $photoPaths, 
            'status' => 'pending', 
        ]);

        $this->reset(['facility_name', 'room_id', 'damage_description', 'photos']);

        \Flux::toast('Laporan kerusakan berhasil dikirim. Tim Sarpras akan segera memverifikasi.', variant: 'success');
        
    }
    public function removePhoto($index)
    {
        // Hapus file dari array temporary berdasarkan index
        if (isset($this->photos[$index])) {
            // Livewire secara otomatis akan membersihkan file temp di storage
            unset($this->photos[$index]);
            // Reindex array agar tidak ada 'bolong' key
            $this->photos = array_values($this->photos);
        }
    }
}