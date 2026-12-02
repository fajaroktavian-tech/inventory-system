<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AssetMaintenance extends Model
{
    protected $guarded = ['id'];
    protected $casts = [
        'photos' => 'array',
        'admin_photos' => 'array',
        'completion_date' => 'datetime',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function asset(): BelongsTo
    {
        return $this->belongsTo(Asset::class);
    }

    public function room(): BelongsTo
    {
        return $this->belongsTo(Room::class);
    }

    public function getFirstPhotoUrlAttribute()
    {
        if ($this->photos && !empty($this->photos[0])) {
            return \Illuminate\Support\Facades\Storage::url($this->photos[0]);
        }
        return null;
    }
}