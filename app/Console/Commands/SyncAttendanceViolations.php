<?php

namespace App\Console\Commands;

use App\Services\AttendanceViolationSyncService;
use Illuminate\Console\Command;

class SyncAttendanceViolations extends Command
{
    protected $signature = 'violations:sync-attendance {date?} {--force-holiday}';

    protected $description = 'Sinkronkan status terlambat dan alpa dari absensi ke catatan pelanggaran siswa';

    public function handle(AttendanceViolationSyncService $syncService): int
    {
        $date = $this->argument('date') ?: now()->toDateString();

        // Cek tabel school_calendars bila ada hari libur pada tanggal tersebut
        if (! $this->option('force-holiday') && \Illuminate\Support\Facades\Schema::hasTable('school_calendars')) {
            $isHoliday = \Illuminate\Support\Facades\DB::table('school_calendars')
                ->whereDate('date', $date)
                ->where('is_holiday', true)
                ->exists();
        
            if ($isHoliday) {
                $this->warn("Tanggal {$date} tercatat sebagai hari libur di kalender sekolah. Gunakan --force-holiday jika tetap ingin memproses.");
                return self::SUCCESS;
            }
        }

        $result = $syncService->syncByDate($date);
        $this->info("Selesai sinkronisasi tanggal {$date}: {$result['created']} pelanggaran dibuat, {$result['skipped']} dilewati.");

        return self::SUCCESS;
    }
}