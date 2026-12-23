<?php

use App\Livewire\Absensi\ClassAttendance;
use App\Http\Controllers\Sarpras\MaintenanceReportController;
use App\Livewire\Sarpras\AssetTimelineIndex;
use App\Livewire\Sarpras\AssetTimelineShow;
use App\Livewire\Sarpras\AssetReportIndex;
use Illuminate\Support\Facades\Route;
use App\Livewire\Sarpras\Dashboard;
use App\Livewire\Sarpras\RfidRequest;
use App\Livewire\Sarpras\UserRequest;
use App\Livewire\UserManagement;
use App\Livewire\Sarpras\ItemManagement;
use App\Livewire\Sarpras\CategoryManagement;
use App\Livewire\ClassManagement;
use App\Livewire\RoomManagement;
use App\Livewire\Sarpras\ItemIncomingManagement;
use App\Livewire\StudentManagement;
use App\Livewire\Sarpras\RequestApproval;
use App\Livewire\Sarpras\InventoryReport;
use App\Livewire\Sarpras\RequestHistory;
use App\Livewire\Sarpras\ActivityMonitor;
use App\Livewire\StaffManagement;
use App\Livewire\Sarpras\AssetItemManagement;
use App\Livewire\Sarpras\AssetRegistration;
use App\Livewire\Sarpras\AssetLoanManagement;
use App\Livewire\Absensi\DashboardAbsen;
use App\Livewire\ScheduleManager;
use App\Livewire\Sarpras\KiosGateway;
use App\Livewire\Sarpras\AssetRfidLoan;
use App\Livewire\Sarpras\AssetReport;
use App\Livewire\Sarpras\DashboardAsset;
use App\Livewire\Absensi\AttendanceGateway;
use App\Livewire\Absensi\AttendanceMonitor;
use App\Livewire\Absensi\AttendanceReport;
use App\Livewire\ClassAttendanceRecap;
use App\Livewire\Absensi\PiketEntry;
use App\Livewire\Absensi\PklManagement;
use App\Livewire\Sarpras\AssetRequestIndex;
use App\Models\Item;
use App\Models\Room;
use App\Models\Category;
use App\Models\RequestModel;
use App\Models\AssetLoan;
use App\Livewire\ProdiManagement;
use App\Http\Controllers\Sarpras\LandingController;
use App\Http\Controllers\PrintController;
use App\Livewire\HolidayManager;
use App\Livewire\Sarpras\AssetIndex;
use App\Livewire\AttendanceRecapByClass;
use App\Livewire\Perpustakaan\BukuTamuScanner;
use App\Livewire\Perpustakaan\LibraryReportIndex;
use App\Livewire\Perpustakaan\LibraryDashboardIndex;
use App\Livewire\Absensi\AttendanceDetailByClass;
use App\Livewire\Sarpras\Maintenance\Portal;
use App\Livewire\Sarpras\Maintenance\History;
use App\Livewire\Sarpras\Maintenance\Index;
use App\Http\Controllers\Sarpras\PublicRoomController;
use App\Livewire\Sarpras\RoomDetail;
use App\Livewire\Sarpras\PublicAssetDetail;
use App\Livewire\Pelanggaran\Master as PelanggaranMaster;
use App\Livewire\Pelanggaran\Catat as PelanggaranCatat;
use App\Livewire\Pelanggaran\Index as PelanggaranIndex;
use App\Livewire\Pelanggaran\Log as PelanggaranLog;
use App\Livewire\Pelanggaran\Riwayat as PelanggaranRiwayat;
use App\Livewire\DeviceStatus;
use App\Http\Controllers\Api\DeviceHeartbeatController;


// Heartbeat komputer operasional (dilindungi token, tanpa login)
Route::post('/device-heartbeat', [DeviceHeartbeatController::class, 'store'])->name('device.heartbeat');

Route::get('/ruangan/{room}', [PublicRoomController::class, 'show'])->name('rooms.public');
Route::get('/aset/qr/{token}', PublicAssetDetail::class)->name('assets.public');

Route::get('/', function () {
    return view('welcome');
})->name('home');

Route::get('/sarpras', function () {
    // Ambil data yang diperlukan
    $totalItems = \App\Models\Item::sum('stock');
    $todayRequests = \App\Models\RequestModel::whereDate('created_at', today())->count();
    $totalRooms = \App\Models\Room::count();
    $totalCategories = \App\Models\Category::count();
    $lastActivity = \App\Models\RequestModel::latest()->first();
    $lastUpdate = $lastActivity ? $lastActivity->created_at->diffForHumans() : 'Tidak ada aktivitas';

    return view('sarpras.landing', compact(
        'totalItems',
        'todayRequests',
        'totalRooms',
        'totalCategories',
        'lastUpdate'
    ));
})->name('sarpras.landing');

Route::get('/kios-permintaan', RfidRequest::class)->name('rfid.request');

Route::get('/kios-aset', AssetRfidLoan::class)->name('kios-aset');

Route::get('/kios', KiosGateway::class)->name('kios.gateway');

Route::get('/attendance-gateway', AttendanceGateway::class)->name('attendance.gateway');

Route::get('/perpustakaan/buku-tamu', BukuTamuScanner::class)->name('perpustakaan.buku-tamu');


// --- AKSES TERPROTEKSI (HARUS LOGIN) ---
Route::middleware(['auth', 'verified'])->group(function () {

    // Monitoring (wajib login: menampilkan data per siswa & nama pemohon)
    Route::get('/absensi/monitoring', AttendanceMonitor::class)->name('monitor');
    Route::get('/monitor-aktivitas', ActivityMonitor::class)->name('monitor.aktivitas');

    // Dashboard Utama
    Route::get('dashboard', Dashboard::class)->name('dashboard');
    Route::get('/dashboard-asset', DashboardAsset::class)->name('dashboard-asset');
    Route::get('/dashboard-absen', DashboardAbsen::class)->name('dashboard.absen');
    Route::get('/sarpras/requests', AssetRequestIndex::class)->name('sarpras.requests')->middleware('role:admin,petugas,owner,koordinator_guru,petugas_perpus,hubin,kaprog,bk,kesiswaan,kurikulum');
    Route::get('/absensi/export-alpa', function () {
        $today = Carbon\Carbon::today();
        $attendedIds = \App\Models\Attendance::where('date', $today)->pluck('user_id');

        $pklIds = \App\Models\PklAssignment::studentIdsOn($today->toDateString());

        $absentStudents = \App\Models\User::where('role', 'siswa')
            ->where('is_active', true)
            ->whereNotIn('id', $attendedIds)
            ->whereNotIn('id', $pklIds)
            ->with('class')
            ->get();

        return view('pdf.absent-students', compact('absentStudents', 'today'));
    })->name('attendance.export-alpa')->middleware('auth');

    Route::get('/riwayat-permintaan', RequestHistory::class)->name('request.history');


    Route::middleware(['role:admin,petugas,owner'])->group(function () {
        Route::get('/sarpras/reports', AssetReportIndex::class)->name('sarpras.reports');
    });
    Route::prefix('sarpras')->name('maintenance.')->group(function () {
        Route::middleware(['auth'])->group(function () {
            Route::get('/lapor-kerusakan', Portal::class)->name('create');
            Route::get('/riwayat-laporan', History::class)->name('history');
        });

        Route::middleware(['role:admin,petugas_sarpras'])->group(function () {
            Route::get('/tiket-perbaikan', Index::class)->name('index');
        });
    });

    Route::get('/sarpras/tiket-perbaikan/{id}/cetak-pdf', [MaintenanceReportController::class, 'generate'])
        ->name('maintenance.print-pdf')
        ->middleware('role:admin,petugas_sarpras');

    Route::get('/sarpras/maintenance/export/excel', [MaintenanceReportController::class, 'exportExcel'])
        ->name('maintenance.export-excel');

    Route::get('/sarpras/maintenance/export/pdf-rekap', [MaintenanceReportController::class, 'exportPdfRekap'])
        ->name('maintenance.export-pdf-rekap');

    //Admin dan Kesiswaan
    Route::middleware(['auth', 'role:admin,kesiswaan,guru'])->name('attendance.')->group(function () {
        Route::get('/absensi/rekap', AttendanceReport::class)->name('report');
        Route::get('/attendance/recap-class', AttendanceRecapByClass::class)->name('recapby.class');
        Route::get('/absensi/rekap/kelas/{classId}/tanggal/{date}', AttendanceDetailByClass::class)
            ->name('attendance.detail.class');
    });

    // 2. Akses Wali Kelas (Hanya untuk kelasnya sendiri)
    Route::middleware(['auth', 'role:walikelas,admin'])->name('attendance.')->group(function () {
        Route::get('/absensi/kelas', ClassAttendance::class)->name('class');
        Route::get('/absensi/rekap-kelas', ClassAttendanceRecap::class)->name('recap.class');
    });

    // 3. Akses Guru Piket (Input Manual & Dispensasi)
    Route::middleware(['auth', 'role:piket,admin'])->name('attendance.')->group(function () {
        Route::get('/absensi/piket', PiketEntry::class)->name('piket');
    });

    // 4. Status PKL (periode per program keahlian/kelas, tanpa konfirmasi piket)
    Route::middleware(['auth', 'role:admin,kesiswaan'])->name('attendance.')->group(function () {
        Route::get('/absensi/pkl', PklManagement::class)->name('pkl');
    });

    // --- MODUL PELANGGARAN SISWA ---
    Route::middleware(['role:admin,kesiswaan,bk,walikelas'])->prefix('pelanggaran')->name('pelanggaran.')->group(function () {
        Route::get('/', PelanggaranIndex::class)->name('index');
        Route::get('/catat', PelanggaranCatat::class)->name('catat');
        Route::get('/riwayat/{studentId?}', PelanggaranRiwayat::class)->name('riwayat');
        Route::get('/log', PelanggaranLog::class)->name('log');
        Route::get('/master', PelanggaranMaster::class)->name('master');
    });

    Route::get('/perpustakaan/laporan', LibraryReportIndex::class)->name('library.report.index');
    Route::get('/perpustakaan/dashboard', LibraryDashboardIndex::class)->name('library.dashboard');
    // --- GRUP KHUSUS ADMIN & PETUGAS ---
    Route::middleware(['can:manage-inventory'])->group(function () {
        Route::get('/items', ItemManagement::class)->name('items.index');
        Route::get('/categories', CategoryManagement::class)->name('categories.index');
        Route::get('/items-in', ItemIncomingManagement::class)->name('items-in.index');
        Route::get('/admin/approval', RequestApproval::class)->name('request.approval');
        Route::get('/admin/laporan', InventoryReport::class)->name('report');
        Route::get('/asset-master', AssetItemManagement::class)->name('asset-master.index');
        Route::get('/asset-registration', AssetRegistration::class)->name('asset-registration.index');
        Route::get('/asset-loans', AssetLoanManagement::class)->name('asset-loans.index');
        Route::get('/status-perangkat', DeviceStatus::class)->name('device.status');
        Route::get('/asset-report', AssetReport::class)->name('asset-report');
        Route::get('/pdf/room-dir/{room}', [PrintController::class, 'printRoomDir'])->name('print.room.dir');
        Route::get('/admin/assets', AssetIndex::class)->name('admin.assets');
        Route::get('/sarpras/asset-timeline', AssetTimelineIndex::class)->name('assets.timeline.index');
        Route::get('/sarpras/asset-timeline/{asset}', AssetTimelineShow::class)->name('assets.timeline.show');
        Route::get('/rooms', RoomManagement::class)->name('rooms.index');
        Route::get('/rooms/{room}', RoomDetail::class)->name('rooms.show');

        Route::get('/admin/asset-loans/export-pdf', function () {
            $loans = AssetLoan::with(['asset.itemInfo', 'user'])->latest()->get();
            return view('pdf.asset-loans-pdf', compact('loans'));
        })->name('asset-loans.export.pdf');

        // Grup Manajemen Data Master (Admin Saja)
        Route::prefix('admin')->group(function () {
            Route::get('/users', UserManagement::class)->name('users.index');
            Route::get('/classes', ClassManagement::class)->name('classes.index');
            Route::get('/students', StudentManagement::class)->name('students.index');
            Route::get('/prodis', ProdiManagement::class)->name('prodis.index');
            Route::get('/staff', StaffManagement::class)->name('staff.index');
            Route::get('/schedules', ScheduleManager::class)->name('schedules.index');
            Route::get('/holiday', HolidayManager::class)->name('holiday.index');
        });
    });
});

require __DIR__ . '/settings.php';