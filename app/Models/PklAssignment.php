<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Schema;

class PklAssignment extends Model
{
    protected $fillable = ['user_id', 'start_date', 'end_date', 'place', 'created_by'];

    protected $casts = [
        'start_date' => 'date',
        'end_date' => 'date',
    ];

    public function student()
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function scopeActiveOn(Builder $query, string $date): Builder
    {
        return $query->whereDate('start_date', '<=', $date)
            ->whereDate('end_date', '>=', $date);
    }

    /**
     * ID siswa yang sedang PKL pada tanggal tertentu.
     * Aman dipanggil sebelum migrasi dijalankan (mengembalikan koleksi kosong).
     */
    public static function studentIdsOn(string $date): Collection
    {
        if (! Schema::hasTable('pkl_assignments')) {
            return collect();
        }

        return static::query()->activeOn($date)->pluck('user_id')->unique()->values();
    }
}
