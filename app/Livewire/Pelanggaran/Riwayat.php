<?php

namespace App\Livewire\Pelanggaran;

use App\Models\StudentViolation;
use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Livewire\Component;

class Riwayat extends Component
{
    public ?int $studentId = null;
    public string $studentSearch = '';

    public function mount(?int $studentId = null): void
    {
        $user = Auth::user();
        if (! $user || ! in_array($user->role, ['admin', 'kesiswaan', 'bk', 'walikelas'], true)) {
            abort(403, 'Anda tidak memiliki akses ke modul pelanggaran.');
        }

        if ($studentId) {
            $student = User::query()
                ->where('role', 'siswa')
                ->when($user->isWalikelas() && $user->class_id, fn ($q) => $q->where('class_id', (int) $user->class_id))
                ->find($studentId);

            if ($student) {
                $this->studentId = $student->id;
                $this->studentSearch = $student->name;
            }
        }
    }

    public function updatedStudentSearch(string $value): void
    {
        $trimmed = trim($value);
        $user = Auth::user();

        if ($trimmed === '') {
            $this->studentId = null;
            return;
        }

        // Jika RFID UID cocok persis, langsung buka riwayat siswa tersebut
        $exactRfid = User::query()
            ->where('role', 'siswa')
            ->when($user->isWalikelas() && $user->class_id, fn ($q) => $q->where('class_id', (int) $user->class_id))
            ->whereNotNull('rfid_uid')
            ->where('rfid_uid', $trimmed)
            ->first();

        if ($exactRfid) {
            $this->studentId = $exactRfid->id;
            return;
        }

        // Jika teks yang diketik berbeda dari nama siswa yang sedang tampil, lepas pilihan lama sampai kandidat dipilih
        if ($this->studentId) {
            $current = User::find($this->studentId);
            if (! $current || mb_strtolower($current->name) !== mb_strtolower($trimmed)) {
                $this->studentId = null;
            }
        }
    }

    public function pickStudent(int $id): void
    {
        $user = Auth::user();
        $student = User::query()
            ->where('role', 'siswa')
            ->when($user->isWalikelas() && $user->class_id, fn ($q) => $q->where('class_id', (int) $user->class_id))
            ->find($id);

        if (! $student) {
            return;
        }

        $this->studentId = $student->id;
        $this->studentSearch = $student->name;
    }

    public function clearSearch(): void
    {
        $this->studentId = null;
        $this->studentSearch = '';
    }

    public function cancelViolation(int $violationId): void
    {
        $user = Auth::user();
        if (! $user || ! in_array($user->role, ['admin', 'kesiswaan', 'bk'], true)) {
            abort(403, 'Hanya Admin, Kesiswaan, atau Guru BK yang dapat membatalkan catatan pelanggaran.');
        }

        $violation = StudentViolation::findOrFail($violationId);
        $violation->update([
            'status' => StudentViolation::STATUS_CANCELLED,
            'verified_by' => $user->id,
        ]);

        session()->flash('message', 'Catatan pelanggaran dibatalkan; poin akumulatif siswa telah diperbarui.');
    }

    public function render()
    {
        $user = Auth::user();
        $term = trim($this->studentSearch);

        $student = null;
        $violations = collect();
        $totalPoints = 0;
        $threshold = null;

        if ($this->studentId) {
            $student = User::with('class')
                ->where('role', 'siswa')
                ->find($this->studentId);

            if ($student) {
                if ($user->isWalikelas() && $user->class_id && (int) $student->class_id !== (int) $user->class_id) {
                    abort(403, 'Wali kelas hanya dapat melihat riwayat siswa di kelas binaannya.');
                }

                $violations = StudentViolation::with(['violationType.category', 'recorder'])
                    ->where('student_id', $student->id)
                    ->latest('occurred_at')
                    ->get();

                $totalPoints = $student->totalViolationPoints();
                $threshold = $student->violationThreshold();
            }
        }

        $candidates = collect();
        if (! $student && $term !== '') {
            $like = '%' . $term . '%';
            $candidates = User::query()
                ->where('role', 'siswa')
                ->with('class')
                ->when($user->isWalikelas() && $user->class_id, fn ($q) => $q->where('class_id', (int) $user->class_id))
                ->where(function ($q) use ($like, $term) {
                    $q->where('name', 'like', $like)
                        ->orWhere('nis', 'like', $like)
                        ->orWhere('rfid_uid', 'like', $like)
                        ->orWhere('rfid_uid', $term);
                })
                ->orderBy('name')
                ->limit(10)
                ->get();
        }

        return view('livewire.pelanggaran.riwayat', [
            'student' => $student,
            'candidates' => $candidates,
            'violations' => $violations,
            'totalPoints' => $totalPoints,
            'threshold' => $threshold,
            'canCancel' => in_array($user->role, ['admin', 'kesiswaan', 'bk'], true),
        ]);
    }
}