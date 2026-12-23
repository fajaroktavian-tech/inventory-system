<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class AssetLoan extends Model
{
    use HasFactory;

    protected $fillable = [
        'asset_id', 
        'user_id', 
        'loan_date', 
        'due_date', 
        'return_date', 
        'status',
        'notes',
        'loaned_at',
        'returned_at',
        'created_by',
        'returned_by',
        'origin_device',
        'origin_ip',
        'return_device',
        'return_ip',
    ];

    protected $casts = [
        'loaned_at' => 'datetime',
        'returned_at' => 'datetime',
    ];

    // Relasi ke Unit Aset
    public function asset()
    {
        return $this->belongsTo(Asset::class);
    }

    // Relasi ke Peminjam (User)
    public function user()
    {
        return $this->belongsTo(User::class);
    }

    // Operator yang mencatat peminjaman (null = kios RFID mandiri/data lama)
    public function creator()
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    // Operator yang mencatat pengembalian
    public function returner()
    {
        return $this->belongsTo(User::class, 'returned_by');
    }
}