<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AssetProcurement extends Model
{
    protected $guarded = ['id'];
    
    protected $casts = [
        'estimated_price' => 'decimal:2',
        'approved_price' => 'decimal:2',
    ];
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
