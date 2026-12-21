<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class DeviceHeartbeat extends Model
{
    protected $fillable = ['code', 'name', 'role', 'last_seen_at', 'last_ip', 'hostname', 'meta'];

    protected $casts = [
        'last_seen_at' => 'datetime',
        'meta' => 'array',
    ];

    /** hijau: sinyal < 3 menit, kuning: < 10 menit, merah: lebih lama / belum pernah. */
    public function status(): string
    {
        if (! $this->last_seen_at) {
            return 'merah';
        }

        $minutes = $this->last_seen_at->diffInMinutes(now());

        return match (true) {
            $minutes < 3 => 'hijau',
            $minutes < 10 => 'kuning',
            default => 'merah',
        };
    }
}
