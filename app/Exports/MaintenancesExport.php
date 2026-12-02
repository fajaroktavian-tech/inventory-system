<?php

namespace App\Exports;

use App\Models\AssetMaintenance;
use Maatwebsite\Excel\Concerns\FromQuery;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;
use Maatwebsite\Excel\Concerns\WithStyles;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;
use PhpOffice\PhpSpreadsheet\Style\NumberFormat;
use Maatwebsite\Excel\Concerns\WithColumnFormatting;

class MaintenancesExport implements FromQuery, WithHeadings, WithMapping, WithStyles, WithColumnFormatting
{
    protected $query;

    // Terima query yang sudah difilter dari Controller
    public function __construct($query)
    {
        $this->query = $query;
    }

    // Ambil datanya
    public function query()
    {
        return $this->query;
    }

    // Header Kolom Excel
    public function headings(): array
    {
        return [
            'ID Tiket',
            'Tanggal Lapor',
            'Pelapor (Nama)',
            'Pelapor (Email)',
            'Fasilitas/Area',
            'Ruangan',
            'Deskripsi Kerusakan',
            'Status Saat Ini',
            'Tanggal Selesai',
            'Catatan Perbaikan',
        ];
    }

    // Mapping data ke baris Excel
    public function map($row): array
    {
        return [
            '#' . strtoupper(substr($row->id, -6)),
            $row->created_at->format('Y-m-d H:i'),
            $row->user->name ?? 'User Dihapus',
            $row->user->email ?? '-',
            $row->facility_name,
            $row->room->name ?? '-',
            $row->damage_description,
            $this->getStatusLabel($row->status),
            $row->completion_date ? $row->completion_date->format('Y-m-d') : '-',
            $row->repair_note ?? '-',
        ];
    }

    // Styling Header
    public function styles(Worksheet $sheet)
    {
        return [
            1 => ['font' => ['bold' => true, 'size' => 12]],
        ];
    }

    // Format Kolom Tanggal agar dikenali Excel
    public function columnFormats(): array
    {
        return [
            'B' => NumberFormat::FORMAT_DATE_YYYYMMDD2, // Tanggal Lapor
            'I' => NumberFormat::FORMAT_DATE_YYYYMMDD2, // Tanggal Selesai
        ];
    }

    // Helper label status (sama seperti di Livewire)
    protected function getStatusLabel($status)
    {
        return match($status) {
            'pending' => 'Menunggu Verifikasi',
            'process' => 'Sedang Dikerjakan',
            'done'    => 'Selesai',
            'rejected'=> 'Ditolak',
            default   => ucfirst($status),
        };
    }
}