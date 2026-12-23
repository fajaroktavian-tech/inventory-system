<?php

namespace App\Support;

/** Label status berbahasa Indonesia untuk tampilan (nilai database tidak berubah). */
class StatusLabel
{
    private const MAP = [
        'pending' => 'Menunggu',
        'approved' => 'Disetujui',
        'approved_partially' => 'Disetujui Sebagian',
        'rejected' => 'Ditolak',
        'completed' => 'Selesai',
        'cancelled' => 'Dibatalkan',
        'verified' => 'Terverifikasi',
        'active' => 'Dipinjam',
        'returned' => 'Dikembalikan',
        'late' => 'Terlambat',
        'hadir' => 'Hadir',
        'terlambat' => 'Terlambat',
        'izin' => 'Izin',
        'sakit' => 'Sakit',
        'alpa' => 'Alpa',
        'alpha' => 'Alpa',
        'dispen' => 'Dispensasi',
        'pkl' => 'PKL',
        'tersedia' => 'Tersedia',
        'dipinjam' => 'Dipinjam',
        'diserahkan' => 'Diserahkan',
        'hilang' => 'Hilang',
        'rusak' => 'Rusak',
        'baik' => 'Baik',
    ];

    public static function label(?string $status): string
    {
        if (! $status) {
            return '-';
        }

        return self::MAP[strtolower(trim($status))] ?? ucwords(str_replace('_', ' ', $status));
    }
}
