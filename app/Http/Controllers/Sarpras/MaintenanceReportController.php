<?php

namespace App\Http\Controllers\Sarpras;

use App\Http\Controllers\Controller;
use App\Models\AssetMaintenance;
use App\Exports\MaintenancesExport;
use Maatwebsite\Excel\Facades\Excel;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

class MaintenanceReportController extends Controller
{
    public function generate($id)
    {
        $maintenance = AssetMaintenance::with(['user', 'room'])
            ->findOrFail($id);

        Carbon::setLocale('id');

        // Data yang akan dikirim ke view blade PDF
        $data = [
            'maintenance' => $maintenance,
            'title' => 'Laporan Perbaikan #' . strtoupper(substr($maintenance->id, -6)),
            // Informasi sekolah (placeholder, silakan ganti dengan data sesungguhnya/setting)
            'schoolName' => 'SMKN 7 Baleendah',
            'schoolAddress' => 'Jl. Siliwangi No.Km.15, Manggahang, Kec. Baleendah, Kabupaten Bandung, Jawa Barat 40375',
            'generatedAt' => Carbon::now()->translatedFormat('d F Y H:i'),
        ];

        $pdf = Pdf::loadView('pdf.maintenance-report', $data)
            ->setPaper('a4', 'portrait')
            ->setOption('defaultFont', 'DejaVu Sans');

        // Download file dengan nama yang spesifik
        return $pdf->download('Laporan_Maintenance_' . strtoupper(substr($maintenance->id, -6)) . '.pdf');
    }
    public function exportExcel(Request $request)
    {
        // Ambil parameter filter dari request URL (dikirim dari Livewire)
        $dateStart = $request->query('dateStart');
        $dateEnd = $request->query('dateEnd');
        $statusFilter = $request->query('statusFilter');

        // Buat query dasar
        $query = AssetMaintenance::query()
            ->with(['user', 'room'])
            ->latest();

        // Terapkan filter tanggal (berdasarkan created_at)
        if ($dateStart) {
            $query->whereDate('created_at', '>=', Carbon::parse($dateStart));
        }
        if ($dateEnd) {
            $query->whereDate('created_at', '<=', Carbon::parse($dateEnd));
        }

        // Terapkan filter status
        if ($statusFilter) {
            $query->where('status', $statusFilter);
        }

        $filename = 'Rekap_Laporan_Sarpras_' . Carbon::now()->format('Ymd') . '.xlsx';

        return Excel::download(new MaintenancesExport($query), $filename);
    }
    public function exportPdfRekap(Request $request)
    {
        Carbon::setLocale('id');
        $dateStart = $request->query('dateStart');
        $dateEnd = $request->query('dateEnd');
        $statusFilter = $request->query('statusFilter');

        // Query data (tanpa pagination, ambil semua)
        $query = AssetMaintenance::query()
            ->with(['user', 'room'])
            ->latest();

        if ($dateStart) {
            $query->whereDate('created_at', '>=', Carbon::parse($dateStart));
        }
        if ($dateEnd) {
            $query->whereDate('created_at', '<=', Carbon::parse($dateEnd));
        }
        if ($statusFilter) {
            $query->where('status', $statusFilter);
        }

        $maintenances = $query->get();

        $data = [
            'maintenances' => $maintenances,
            'title' => 'Laporan Rekapitulasi Kerusakan Aset',
            'schoolName' => 'SMKN 7 Baleendah', 
            'schoolAddress' => 'l. Siliwangi No.Km.15, Manggahang, Kec. Baleendah, Kabupaten Bandung, Jawa Barat 40375', 
            'generatedAt' => Carbon::now()->translatedFormat('d F Y'),
            'filterText' => $this->getFilterDescription($dateStart, $dateEnd, $statusFilter),
        ];

        $pdf = Pdf::loadView('pdf.maintenance-rekap', $data)
            ->setPaper('a4', 'landscape')
            ->setOption('defaultFont', 'DejaVu Sans');

        return $pdf->download('Rekap_Laporan_Sarpras_' . Carbon::now()->format('Ymd') . '.pdf');
    }

    protected function getFilterDescription($start, $end, $status)
    {
        $desc = [];
        if ($start && $end) {
            $desc[] = 'Periode: ' . Carbon::parse($start)->format('d/m/Y') . ' s/d ' . Carbon::parse($end)->format('d/m/Y');
        } elseif ($start) {
            $desc[] = 'Mulai dari: ' . Carbon::parse($start)->format('d/m/Y');
        } elseif ($end) {
            $desc[] = 'Sampai dengan: ' . Carbon::parse($end)->format('d/m/Y');
        }

        if ($status) {
            $desc[] = 'Status: ' . ucfirst($status);
        }

        return empty($desc) ? 'Semua Data' : implode(' | ', $desc);
    }
}