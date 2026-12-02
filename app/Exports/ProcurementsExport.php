<?php

namespace App\Exports;

use App\Models\AssetProcurement;
use Maatwebsite\Excel\Concerns\FromQuery;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;
use Illuminate\Support\Facades\Auth;

class ProcurementsExport implements FromQuery, WithHeadings, WithMapping
{
    protected $filterStatus;

    // Menerima parameter filter dari Livewire jika ada
    public function __construct($filterStatus = null)
    {
        $this->filterStatus = $filterStatus;
    }

    public function query()
    {
        $user = Auth::user();

        // Pastikan yang export hanya Admin/Petugas (meski di view sudah dihide)
        if (!$user->isAdmin() && !$user->isPetugas()) {
            return AssetProcurement::where('id', 0); // Return kosong jika bukan admin
        }

        $query = AssetProcurement::query()->with(['user']);

        // Terapkan filter status jika sedang aktif di tabel
        if ($this->filterStatus) {
            $query->where('status', $this->filterStatus);
        }

        // Urutkan dari yang terbaru
        return $query->latest();
    }

    // Menentukan judul kolom di Excel
    public function headings(): array
    {
        return [
            'ID',
            'Tanggal Pengajuan',
            'Pemohon',
            'Jenis',
            'Nama Barang',
            'Qty Ajuan',
            'Qty Disetujui',
            'Estimasi Harga Satuan',
            'Nominal Disetujui',
            'Total Estimasi',
            'Sumber Anggaran',
            'Alasan',
            'Status Laporan',
            'Catatan Admin',
            'Terakhir Diperbarui'
        ];
    }

    // Memetakan data dari model ke baris Excel
    public function map($row): array
    {
        // Teks Status Laporan (Translate dari database)
        $statusMap = [
            'pending' => 'Pending',
            'approved' => 'Disetujui',
            'approved_partially' => 'Disetujui Sebagian',
            'rejected' => 'Ditolak',
            'completed' => 'Selesai',
            'cancelled' => 'Dibatalkan',
        ];

        return [
            $row->id,
            $row->created_at->format('Y-m-d H:i:s'),
            $row->user->name ?? '-',
            strtoupper($row->type),
            $row->item_name,
            $row->qty,
            $row->approved_qty ?? 0,
            $row->estimated_price,
            $row->approved_price ?? 0,
            $row->approved_qty * $row->approved_price ?? 0,
            $row->budget_source ?? '-',
            $row->reason,
            $statusMap[$row->status] ?? ucfirst($row->status),
            $row->admin_note ?? '-',
            $row->updated_at->format('Y-m-d H:i:s'),
        ];
    }
}