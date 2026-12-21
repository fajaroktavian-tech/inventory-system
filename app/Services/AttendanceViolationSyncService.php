<?php

namespace App\Services;

use App\Models\Attendance;
use App\Models\PklAssignment;
use App\Models\StudentViolation;
use App\Models\User;
use App\Models\ViolationType;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class AttendanceViolationSyncService
{
    /**
     * Sinkronkan pelanggaran (terlambat & alpa) per kejadian untuk tanggal tertentu.
     *
     * @return array{created: int, skipped: int, message?: string}
     */
    public function syncByDate(
        string $date,
        ?int $actorId = null,
        string $lateCode = 'PLG-01',
        string $alphaCode = 'PLG-03',
        bool $forceHoliday = false,
        bool $allowEmptyDay = false
    ): array {
        $targetDate = Carbon::parse($date)->toDateString();
        $now = now('Asia/Jakarta');

        // 1. Jika tanggal adalah hari ini, pastikan sudah melewati jam 16:00
        if ($targetDate === $now->toDateString() && $now->lt(Carbon::parse($targetDate . ' 16:00:00', 'Asia/Jakarta'))) {
            return [
                'created' => 0,
                'skipped' => 0,
                'message' => 'Sinkronisasi alpa untuk hari ini baru dapat dijalankan setelah pukul 16:00.',
            ];
        }

        // 2. Cek hari libur di kalender sekolah
        $isHoliday = false;
        if (Schema::hasTable('school_calendars')) {
            $isHoliday = DB::table('school_calendars')
                ->whereDate('date', $targetDate)
                ->where('is_holiday', true)
                ->exists();
        }

        if ($isHoliday && ! $forceHoliday) {
            return [
                'created' => 0,
                'skipped' => 0,
                'message' => "Tanggal {$targetDate} tercatat sebagai hari libur.",
            ];
        }

        $lateType = ViolationType::where('code', $lateCode)->where('is_active', true)->first();
        $alphaType = ViolationType::where('code', $alphaCode)->where('is_active', true)->first();

        $attendances = Attendance::query()
            ->with('student')
            ->whereDate('date', $targetDate)
            ->whereHas('student', fn ($q) => $q->where('role', 'siswa')->where('is_active', true))
            ->get();

        // 3. Guardrail: jika 0 siswa yang absen di tanggal tersebut, cegah alpa massal kecuali diizinkan eksplisit
        if ($attendances->isEmpty() && ! $allowEmptyDay) {
            return [
                'created' => 0,
                'skipped' => 0,
                'message' => "Tidak ditemukan satu pun data absensi pada {$targetDate} (kemungkinan libur dadakan atau mesin absen nonaktif). Aktifkan opsi 'Tetap proses walau absensi kosong' jika memang ingin menandai seluruh siswa alpa.",
            ];
        }

        // Siswa yang sedang PKL pada tanggal ini tidak boleh kena alpa/pelanggaran.
        $pklStudentIds = PklAssignment::studentIdsOn($targetDate);

        $created = 0;
        $skipped = 0;

        DB::transaction(function () use (
            $attendances,
            $pklStudentIds,
            $lateType,
            $alphaType,
            $actorId,
            $targetDate,
            &$created,
            &$skipped
        ) {
            // A. Proses record absensi yang sudah ada di tabel attendances (terlambat / alpa)
            foreach ($attendances as $att) {
                // Catatan alpa lama milik siswa PKL dikoreksi menjadi PKL, tanpa pelanggaran.
                if ($pklStudentIds->contains($att->user_id)
                    && in_array(strtolower(trim((string) $att->status)), ['alpa', 'alpha'], true)) {
                    $att->update(['status' => 'pkl', 'note' => 'PKL (dikoreksi otomatis dari alpa)']);
                    // Batalkan poin alpa yang mungkin sudah terlanjur tercatat untuk hari itu.
                    StudentViolation::where('attendance_id', $att->id)
                        ->where('status', '!=', StudentViolation::STATUS_CANCELLED)
                        ->update(['status' => StudentViolation::STATUS_CANCELLED]);
                    $skipped++;
                    continue;
                }

                $status = strtolower(trim((string) $att->status));

                $violationType = match (true) {
                    in_array($status, ['terlambat', 'late', 'telat'], true) => $lateType,
                    in_array($status, ['alpa', 'alpha', 'tanpa_keterangan', 'bolos'], true) => $alphaType,
                    default => null,
                };

                if (! $violationType) {
                    $skipped++;
                    continue;
                }

                $alreadyExists = StudentViolation::withTrashed()
                    ->where('attendance_id', $att->id)
                    ->exists();

                if ($alreadyExists) {
                    $skipped++;
                    continue;
                }

                $occurredAt = $att->time_in
                    ? Carbon::parse($att->date . ' ' . $att->time_in)
                    : Carbon::parse($att->date)->setTime(16, 0);

                StudentViolation::create([
                    'student_id' => $att->user_id,
                    'violation_type_id' => $violationType->id,
                    'attendance_id' => $att->id,
                    'recorded_by' => $actorId ?? $att->verified_by,
                    'verified_by' => $actorId ?? $att->verified_by,
                    'status' => StudentViolation::STATUS_VERIFIED,
                    'points_awarded' => (int) $violationType->default_points,
                    'notes' => $att->note ?: "Otomatis dari rekap absensi ({$att->status}) tanggal {$att->date}.",
                    'occurred_at' => $occurredAt,
                ]);

                $created++;
            }

            // B. Siswa yang belum punya catatan absensi sama sekali hingga lewat jam 16:00 -> catat alpa & pelanggaran PLG-03
            //    (siswa PKL dicatat berstatus pkl tanpa pelanggaran)
            if ($alphaType || $pklStudentIds->isNotEmpty()) {
                $attendedUserIds = $attendances->pluck('user_id')->filter()->unique()->values();

                $missingStudents = User::query()
                    ->where('role', 'siswa')
                    ->where('is_active', true)
                    ->whereNotNull('class_id')
                    ->when($attendedUserIds->isNotEmpty(), fn ($q) => $q->whereNotIn('id', $attendedUserIds))
                    ->get();

                $occurredAt = Carbon::parse($targetDate)->setTime(16, 0);

                foreach ($missingStudents as $student) {
                    $isPkl = $pklStudentIds->contains($student->id);

                    // Siswa PKL dicatat berstatus 'pkl', bukan alpa, dan tanpa pelanggaran.
                    $attendanceRecord = Attendance::firstOrCreate(
                        [
                            'user_id' => $student->id,
                            'date' => $targetDate,
                        ],
                        [
                            'status' => $isPkl ? 'pkl' : 'alpa',
                            'note' => $isPkl
                                ? 'PKL (otomatis sesuai periode penugasan)'
                                : 'Otomatis alpa (tidak ada absensi hingga pukul 16:00)',
                            'verified_by' => $actorId,
                            'verified_at' => now(),
                        ]
                    );

                    if ($isPkl) {
                        $skipped++;
                        continue;
                    }

                    // Hanya proses jika status akhir record absensi tersebut memang alpa
                    if (! in_array(strtolower((string) $attendanceRecord->status), ['alpa', 'alpha'], true)) {
                        $skipped++;
                        continue;
                    }

                    $alreadyExists = StudentViolation::withTrashed()
                        ->where('attendance_id', $attendanceRecord->id)
                        ->exists();

                    if ($alreadyExists) {
                        $skipped++;
                        continue;
                    }

                    StudentViolation::create([
                        'student_id' => $student->id,
                        'violation_type_id' => $alphaType->id,
                        'attendance_id' => $attendanceRecord->id,
                        'recorded_by' => $actorId,
                        'verified_by' => $actorId,
                        'status' => StudentViolation::STATUS_VERIFIED,
                        'points_awarded' => (int) $alphaType->default_points,
                        'notes' => "Otomatis alpa (tidak absen hingga pukul 16:00) tanggal {$targetDate}.",
                        'occurred_at' => $occurredAt,
                    ]);

                    $created++;
                }
            }
        });

        return compact('created', 'skipped');
    }
}