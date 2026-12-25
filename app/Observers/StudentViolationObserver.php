<?php

namespace App\Observers;

use App\Mail\ViolationThresholdReached;
use App\Models\StudentViolation;
use App\Models\User;
use App\Models\ViolationThreshold;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;

class StudentViolationObserver
{
    /**
     * Kirim email ke wali kelas dan BK/kesiswaan hanya saat total poin
     * terverifikasi siswa naik melewati ambang level berikutnya.
     * Pelanggaran biasa di dalam level yang sama tidak mengirim email,
     * supaya kotak masuk tidak dibanjiri notifikasi alpa otomatis.
     */
    public function created(StudentViolation $violation): void
    {
        if ($violation->status !== StudentViolation::STATUS_VERIFIED) {
            return;
        }

        if (! config('mail.violation_notifications', true)) {
            return;
        }

        try {
            $student = User::with('class.waliKelas')->find($violation->student_id);
            if (! $student) {
                return;
            }

            $totalAfter = (int) StudentViolation::verified()
                ->where('student_id', $student->id)
                ->sum('points_awarded');
            $totalBefore = $totalAfter - (int) $violation->points_awarded;

            $levelAfter = ViolationThreshold::resolveForPoints($totalAfter);
            if (! $levelAfter) {
                // Debug saja: normal untuk poin di bawah ambang pertama,
                // tapi membantu memastikan ambang aktif saat pengujian.
                Log::debug('Notifikasi email pelanggaran dilewati: belum mencapai ambang aktif', [
                    'student_id' => $student->id,
                    'total_points' => $totalAfter,
                ]);

                return;
            }

            $levelBefore = ViolationThreshold::resolveForPoints(max($totalBefore, 0));
            if ($levelBefore && $levelBefore->id === $levelAfter->id) {
                Log::debug('Notifikasi email pelanggaran dilewati: level tidak naik', [
                    'student_id' => $student->id,
                    'total_before' => $totalBefore,
                    'total_after' => $totalAfter,
                    'level' => $levelAfter->level_label,
                ]);

                return;
            }

            $recipients = collect();

            $waliKelas = $student->class?->waliKelas;
            if ($waliKelas?->email) {
                $recipients->push($waliKelas->email);
            }

            User::query()
                ->whereIn('role', ['bk', 'kesiswaan'])
                ->where('is_active', true)
                ->whereNotNull('email')
                ->pluck('email')
                ->each(fn ($email) => $recipients->push($email));

            $recipients = $recipients->filter()->unique()->values();
            if ($recipients->isEmpty()) {
                // Level sudah naik tapi tidak ada tujuan: ini perlu terlihat,
                // biasanya karena wali kelas dan BK/kesiswaan belum beremail.
                Log::warning('Notifikasi email pelanggaran tidak terkirim: tidak ada penerima beremail', [
                    'student_id' => $student->id,
                    'total_points' => $totalAfter,
                    'level' => $levelAfter->level_label,
                ]);

                return;
            }

            $violation->loadMissing('violationType');

            foreach ($recipients as $email) {
                Mail::to($email)->send(new ViolationThresholdReached(
                    $student,
                    $violation,
                    $totalAfter,
                    $levelAfter,
                ));
            }

            Log::info('Notifikasi email pelanggaran terkirim', [
                'student_id' => $student->id,
                'total_points' => $totalAfter,
                'level' => $levelAfter->level_label,
                'recipients' => $recipients->count(),
            ]);
        } catch (\Throwable $e) {
            // Notifikasi gagal tidak boleh menggagalkan pencatatan pelanggaran.
            Log::warning('Notifikasi email pelanggaran gagal dikirim', [
                'violation_id' => $violation->id,
                'error' => $e->getMessage(),
            ]);
        }
    }
}
