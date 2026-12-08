<?php

namespace App\Livewire\Sarpras;

use App\Models\Asset;
use Livewire\Component;

class PublicAssetDetail extends Component
{
    public string $token;
    public ?Asset $asset = null;

    public function mount(string $token)
    {
        $this->token = $token;

        $this->asset = Asset::with([
            'itemInfo.category',
            'room',
            'pic',
            'histories' => fn ($q) => $q->latest()->limit(10),
        ])
            ->where('barcode_token', $token)
            ->orWhere('serial_number', $token)
            ->first();
    }

    public function render()
    {
        return view('livewire.sarpras.public-asset-detail')
            ->layout('layouts.guest');
    }
}