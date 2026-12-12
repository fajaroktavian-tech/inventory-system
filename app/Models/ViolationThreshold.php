<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ViolationThreshold extends Model
{
    protected $fillable = [
        'min_points',
        'max_points',
        'level_label',
        'recommended_action',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'min_points' => 'integer',
            'max_points' => 'integer',
            'is_active' => 'boolean',
        ];
    }

    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }

    public static function resolveForPoints(int $totalPoints): ?self
    {
        return static::query()
            ->active()
            ->where('min_points', '<=', $totalPoints)
            ->where(function ($query) use ($totalPoints) {
                $query->whereNull('max_points')
                    ->orWhere('max_points', '>=', $totalPoints);
            })
            ->orderByDesc('min_points')
            ->first();
    }
}