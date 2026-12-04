<?php

namespace App\Http\Controllers\Sarpras;

use App\Http\Controllers\Controller;
use App\Models\Room;

class PublicRoomController extends Controller
{
    public function show(Room $room)
    {
        $room->load(['assets.itemInfo', 'assets.pic']);

        $groupedAssets = $room->assets
            ->groupBy('asset_item_id')
            ->map(function ($units) {
                $first = $units->first();

                return [
                    'name' => $first->itemInfo->name ?? '-',
                    'brand' => $first->itemInfo->brand ?? null,
                    'total' => $units->count(),
                    'good' => $units->where('condition', 'baik')->count(),
                    'damaged' => $units->where('condition', '!=', 'baik')->count(),
                ];
            })
            ->sortBy('name')
            ->values();

        return view('sarpras.room-public', [
            'room' => $room,
            'groupedAssets' => $groupedAssets,
        ]);
    }
}