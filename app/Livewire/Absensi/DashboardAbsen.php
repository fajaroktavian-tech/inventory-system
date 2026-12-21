<?php

namespace App\Livewire\Absensi;

use Livewire\Component;
use App\Models\Attendance;
use App\Models\User;
use Carbon\Carbon;
use App\Models\ClassModel;
use App\Models\SchoolCalendar;
use App\Models\Schedule;
use App\Models\PklAssignment;

class DashboardAbsen extends Component
{
    public function render()
    {
        $today = Carbon::today();
        $dayName = $today->translatedFormat('l'); // Senin, Selasa, dst.
        $dayNumber = $today->dayOfWeekIso; // 1 = Senin, ... 7 = Minggu

        $calendarEvent = SchoolCalendar::where('date', $today->format('Y-m-d'))->first();
        $isHoliday = $calendarEvent ? $calendarEvent->is_holiday : false;

        $totalSiswa = User::where('role', 'siswa')->where('is_active', true)->count();
        $totalHadir = Attendance::where('date', $today)->whereIn('status', ['hadir', 'terlambat'])->count();
        $holidayName = $calendarEvent ? $calendarEvent->description : 'Libur';

        $attendancesToday = Attendance::with(['student.class'])
            ->where('date', $today)
            ->get();
        // 1. Ambil ID siswa yang sudah absen hari ini
        $attendedIds = $attendancesToday->pluck('user_id');

        // Siswa PKL hari ini tidak dihitung belum absen/alpa.
        $pklIds = PklAssignment::studentIdsOn($today->toDateString());

        // 2. Ambil semua siswa yang belum absen (di luar siswa PKL)
        $absentStudents = User::where('role', 'siswa')
            ->where('is_active', true)
            ->whereNotIn('id', $attendedIds)
            ->whereNotIn('id', $pklIds)
            ->with(['class'])
            ->orderBy('class_id')
            ->get();

        $schedule = Schedule::where('is_active', true)
            ->whereJsonContains('days', (string) $dayNumber)
            ->first();

            $totalHadir = $attendancesToday->whereIn('status', ['hadir', 'terlambat'])->count();

        $startTime = $schedule ? $schedule->start_time : '07:00:00';

        $wajibHadir = max(0, $totalSiswa - $pklIds->count());

        $stats = [
            'total_hadir' => $totalHadir,
            'persentase' => $wajibHadir > 0 ? number_format(($totalHadir / $wajibHadir) * 100, 1) : 0,
            'terlambat' => $attendancesToday->where('status', 'terlambat')->count(),
            'sakit_izin' => $attendancesToday->whereIn('status', ['sakit', 'izin', 'dispen'])->count(),
            'pkl' => $pklIds->count(),
            'alpa' => $absentStudents->count(),
        ];

        // 2. Logic Tren Kehadiran (7 Hari Terakhir)
        $dates = collect(range(6, 0))->map(fn($i) => Carbon::today()->subDays($i)->format('Y-m-d'));

        $trendData = Attendance::whereIn('date', $dates)
            ->whereIn('status', ['hadir', 'terlambat'])
            ->selectRaw('date, count(*) as total')
            ->groupBy('date')
            ->pluck('total', 'date');

            if ($isHoliday) {
                return view('livewire.dashboard-absen', [
                    'isHoliday' => true,
                    'holidayName' => $calendarEvent->description ?? 'Libur',
                    'stats' => ['total_hadir' => 0, 'persentase' => 0, 'terlambat' => 0, 'sakit_izin' => 0, 'pkl' => 0, 'alpa' => 0],
                    'totalSiswa' => $totalSiswa,
                    'lineChartData' => '[]', 'lineCategories' => '[]', 'classNames' => '[]', 'classCounts' => '[]',
                    'absentStudents' => collect(), 'recentTaps' => collect(), 'lateStudents' => collect(),
                ]);
            }

        $lineChartData = $dates->map(fn($date) => $trendData->get($date, 0));
        $lineCategories = $dates->map(fn($date) => Carbon::parse($date)->translatedFormat('D, d M'));

        // 3. Logic Bar Chart (Per Kelas - Hari Ini)
        $classData = ClassModel::withCount([
            'users as students_count' => function ($query) use ($today) {
                // Pastikan kita memfilter user yang role-nya adalah 'siswa'
                $query->where('role', 'siswa')
                    ->whereHas('attendances', fn($q) => $q->where('date', $today)->whereIn('status', ['hadir', 'terlambat']));
            }
        ])->get();

        $terlambatCount = Attendance::where('date', $today)
            ->where('status', 'terlambat')
            // Jika status terlambat belum otomatis, gunakan: 
            // ->where('time_in', '>', $startTime) 
            ->count();

            return view('livewire.dashboard-absen', [
                'isHoliday' => $isHoliday, // Tambahkan variabel ini di sini!
                'holidayName' => $holidayName, // Tambahkan ini agar tidak error di baris 5 view
                'stats' => $stats,
                'lineChartData' => $lineChartData->toJson(),
                'lineCategories' => $lineCategories->toJson(),
                'classNames' => $classData->pluck('name')->toJson(),
                'classCounts' => $classData->pluck('students_count')->toJson(),
                'absentStudents' => $absentStudents,
                'totalSiswa' => $totalSiswa,
                'recentTaps' => Attendance::with(['student.class'])
                    ->where('date', $today)
                    ->latest('updated_at')
                    ->take(5)
                    ->get(),
                'lateStudents' => Attendance::with(['student.class'])
                    ->where('date', $today)
                    ->where('status', 'terlambat')
                    ->latest('time_in')
                    ->get(),
            ]);
    }
}