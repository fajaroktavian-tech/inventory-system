<?php

namespace App\Livewire\Sarpras;

use App\Models\Room;
use App\Models\User;
use Illuminate\Support\Facades\Storage;
use Livewire\Component;
use Livewire\WithFileUploads;
use Spatie\Image\Enums\Fit;
use Spatie\Image\Image;

class RoomDetail extends Component
{
    use WithFileUploads;

    public Room $room;
    public $pic_id;
    public $newPhotos = [];
    public $searchAsset = '';
    public $filterCondition = '';
    public $previewPhoto = null;

    public function mount(Room $room)
    {
        $this->room = $room;
        $this->pic_id = $room->pic_id;
    }

    public function updatePic()
    {
        $this->validate([
            'pic_id' => 'nullable|exists:users,id',
        ]);

        $this->room->update([
            'pic_id' => $this->pic_id ?: null,
        ]);

        $this->room->refresh();
        session()->flash('message', 'Penanggung jawab ruangan berhasil diperbarui.');
    }

    public function uploadPhotos()
    {
        $this->validate([
            'newPhotos' => 'required|array|min:1',
            'newPhotos.*' => 'image|max:10240',
        ]);

        $existingPhotos = $this->room->photos ?? [];
        $folder = 'room-photos';
        $targetDir = storage_path('app/public/' . $folder);

        if (!file_exists($targetDir)) {
            mkdir($targetDir, 0777, true);
        }

        foreach ($this->newPhotos as $photo) {
            $safeName = preg_replace('/[^A-Za-z0-9._-]/', '_', $photo->getClientOriginalName());
            $filename = time() . '_' . uniqid() . '_' . $safeName;
            $targetPath = $targetDir . '/' . $filename;

            Image::load($photo->getRealPath())
                ->fit(Fit::Max, 1920, 1080)
                ->quality(75)
                ->save($targetPath);

            $existingPhotos[] = $folder . '/' . $filename;
        }

        $this->room->update([
            'photos' => array_values($existingPhotos),
        ]);

        $this->reset('newPhotos');
        $this->room->refresh();
        session()->flash('message', 'Foto ruangan berhasil diunggah.');
    }

    public function deletePhoto(int $index)
    {
        $photos = $this->room->photos ?? [];

        if (!isset($photos[$index])) {
            return;
        }

        $path = $photos[$index];
        if (Storage::disk('public')->exists($path)) {
            Storage::disk('public')->delete($path);
        }

        unset($photos[$index]);

        $this->room->update([
            'photos' => array_values($photos),
        ]);

        $this->room->refresh();
        session()->flash('message', 'Foto ruangan berhasil dihapus.');
    }

    public function openLightbox(string $url)
    {
        $this->previewPhoto = $url;
        $this->js("\$flux.modal('photo-lightbox-modal').show()");
    }

    public function render()
    {
        $this->room->load(['pic', 'assets.itemInfo', 'assets.pic']);

        $allAssets = $this->room->assets;
        $totalValue = $allAssets->sum('price');

        $filteredAssets = $allAssets
            ->when($this->searchAsset, function ($collection) {
                $keyword = mb_strtolower($this->searchAsset);
                return $collection->filter(function ($asset) use ($keyword) {
                    $name = mb_strtolower($asset->itemInfo->name ?? '');
                    $sn = mb_strtolower($asset->serial_number ?? '');
                    return str_contains($name, $keyword) || str_contains($sn, $keyword);
                });
            })
            ->when($this->filterCondition, fn ($collection) => $collection->where('condition', $this->filterCondition))
            ->values();

        $picCandidates = User::whereIn('role', [
                'guru',
                'staff',
                'admin',
                'kesiswaan',
                'kaprog',
                'koordinator_guru',
                'petugas_perpus',
                'hubin',
            ])
            ->orderBy('name')
            ->get(['id', 'name', 'role']);

        return view('livewire.sarpras.room-detail', [
            'allAssets' => $allAssets,
            'filteredAssets' => $filteredAssets,
            'totalValue' => $totalValue,
            'picCandidates' => $picCandidates,
        ])->layout('layouts.app');
    }
}