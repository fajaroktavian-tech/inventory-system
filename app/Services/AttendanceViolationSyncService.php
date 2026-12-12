<?php

namespace App\Services;

use App\Models\Attendance;
use App\Models\StudentViolation;
use App\Models\ViolationType;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

class AttendanceViolationSyncService
{
    /**
     * Sinkronkan pelanggaran (terlambat & alpa) per kejadian untuk tanggal tertentu.
     *
     * @return array{created: int, skipped: int}
     */
    public function syncByDate(string $date, ?int $actorId = null, string $lateCode = 'PLG-01', string $alphaCode = 'PLG-03'): array
    {
        $targetDate = Carbon::parse($date)->toDateString();

        $lateType = ViolationType::where('code', $lateCode)->where('is_active', true)->first();
        $alphaType = ViolationType::where('code', $alphaCode)->where('is_active', true)->first();

        $attendances = Attendance::query()
            ->with('student')
            ->whereDate('date', $targetDate)
            ->whereHas('student', fn ($q) => $q->where('role', 'siswa'))
            ->get();

        $created = 0;
        $skipped = 0;

        DB::transaction(function () use ($attendances, $lateType, $alphaType, $actorId, &$created, &$skipped) {
            foreach ($attendances as $att) {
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
                    : Carbon::parse($att->date)->setTime(15, 0);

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
        });

        return compact('created', 'skipped');
    }
}