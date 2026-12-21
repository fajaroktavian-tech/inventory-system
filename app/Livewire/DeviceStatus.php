<?php

namespace App\Livewire;

use App\Models\DeviceHeartbeat;
use Livewire\Component;

class DeviceStatus extends Component
{
    public function render()
    {
        return view('livewire.device-status', [
            'devices' => DeviceHeartbeat::orderBy('code')->get(),
        ])->layout('layouts.app');
    }
}
