<?php

namespace App\Http\Controllers\Sarpras;

use App\Http\Controllers\Controller;
use App\Models\AssetMaintenance;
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

        $activeMaintenancesCount = AssetMaintenance::where('room_id', $room->id)
            ->whereIn('status', ['pending', 'process'])
            ->count();

        $latestAssetUpdate = $room->assets->max('updated_at');
        $lastUpdated = $latestAssetUpdate
            ? $latestAssetUpdate->translatedFormat('d M Y, H:i')
            : now()->translatedFormat('d M Y, H:i');

        return view('sarpras.room-public', [
            'room' => $room,
            'groupedAssets' => $groupedAssets,
            'activeMaintenancesCount' => $activeMaintenancesCount,
            'lastUpdated' => $lastUpdated,
        ]);
    }
}