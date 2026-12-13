<?php

namespace App\Livewire\Pelanggaran;

use App\Models\StudentViolation;
use App\Models\User;
use App\Models\ViolationType;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithFileUploads;

class Catat extends Component
{
    use WithFileUploads;

    #[Url]
    public ?int $student_id = null;

    public string $studentQuery = '';
    public ?int $violation_type_id = null;
    public int $points_awarded = 0;
    public string $occurred_at = '';
    public ?string $notes = null;
    public $evidence_photo = null;

    public function mount(): void
    {
        $user = Auth::user();
        if (! $user || ! in_array($user->role, ['admin', 'kesiswaan', 'bk', 'walikelas'], true)) {
            abort(403, 'Anda tidak memiliki akses ke modul pelanggaran.');
        }

        $this->occurred_at = now()->format('Y-m-d\TH:i');

        if ($this->student_id) {
            $student = User::with('class')->where('role', 'siswa')->find($this->student_id);
            if (! $student || ($user->isWalikelas() && $user->class_id && (int) $student->class_id !== (int) $user->class_id)) {
                $this->student_id = null;
            } else {
                $this->studentQuery = $student->name;
            }
        }
    }

    public function updatedStudentQuery(string $value): void
    {
        $trimmed = trim($value);
        $user = Auth::user();

        if ($trimmed === '') {
            $this->student_id = null;
            return;
        }

        $exactRfid = User::query()
            ->where('role', 'siswa')
            ->when($user->isWalikelas() && $user->class_id, fn ($q) => $q->where('class_id', (int) $user->class_id))
            ->whereNotNull('rfid_uid')
            ->where('rfid_uid', $trimmed)
            ->first();

        if ($exactRfid) {
            $this->student_id = $exactRfid->id;
            $this->resetValidation('student_id');
            return;
        }

        if ($this->student_id) {
            $current = User::find($this->student_id);
            if (! $current || mb_strtolower($current->name) !== mb_strtolower($trimmed)) {
                $this->student_id = null;
            }
        }
    }

    public function pickStudent(int $studentId): void
    {
        $user = Auth::user();
        $student = User::query()
            ->where('role', 'siswa')
            ->when($user->isWalikelas() && $user->class_id, fn ($q) => $q->where('class_id', (int) $user->class_id))
            ->find($studentId);

        if (! $student) {
            return;
        }

        $this->student_id = $student->id;
        $this->studentQuery = $student->name;
        $this->resetValidation('student_id');
    }

    public function clearStudent(): void
    {
        $this->student_id = null;
        $this->studentQuery = '';
        $this->resetValidation('student_id');
    }

    public function updatedViolationTypeId($value): void
    {
        if (! $value) {
            $this->points_awarded = 0;
            return;
        }

        $type = ViolationType::find((int) $value);
        if ($type) {
            $this->points_awarded = (int) $type->default_points;
        }
    }

    public function clearPhoto(): void
    {
        $this->evidence_photo = null;
        $this->resetValidation('evidence_photo');
    }

    public function resetForm(): void
    {
        $this->student_id = null;
        $this->studentQuery = '';
        $this->violation_type_id = null;
        $this->points_awarded = 0;
        $this->occurred_at = now()->format('Y-m-d\TH:i');
        $this->notes = null;
        $this->evidence_photo = null;
        $this->resetValidation();
    }

    protected function storeCompressedEvidencePhoto(): ?string
    {
        if (! $this->evidence_photo) {
            return null;
        }

        $tempPath = $this->evidence_photo->getRealPath();
        $folder = 'violation-evidences';
        $filename = now()->format('Ymd_His') . '_' . Str::random(8) . '.jpg';
        $relativePath = $folder . '/' . $filename;

        if ($tempPath && is_file($tempPath) && function_exists('imagecreatefromstring') && function_exists('imagecreatetruecolor')) {
            $raw = @file_get_contents($tempPath);
            $src = $raw ? @imagecreatefromstring($raw) : false;

            if ($src) {
                $srcW = imagesx($src);
                $srcH = imagesy($src);
                $maxWidth = 1280;

                if ($srcW > $maxWidth) {
                    $dstW = $maxWidth;
                    $dstH = (int) max(1, round(($srcH * $maxWidth) / $srcW));
                } else {
                    $dstW = $srcW;
                    $dstH = $srcH;
                }

                $dst = imagecreatetruecolor($dstW, $dstH);
                $white = imagecolorallocate($dst, 255, 255, 255);
                imagefill($dst, 0, 0, $white);

                imagecopyresampled($dst, $src, 0, 0, 0, 0, $dstW, $dstH, $srcW, $srcH);

                ob_start();
                imagejpeg($dst, null, 75);
                $jpegBinary = ob_get_clean();

                imagedestroy($src);
                imagedestroy($dst);

                if ($jpegBinary !== false) {
                    Storage::disk('public')->put($relativePath, $jpegBinary);
                    return $relativePath;
                }
            }
        }

        // Fallback bila GD tidak tersedia
        return $this->evidence_photo->store($folder, 'public');
    }

    public function save(): void
    {
        $user = Auth::user();

        if (! $this->student_id && trim($this->studentQuery) !== '') {
            $term = trim($this->studentQuery);
            $matched = User::query()
                ->where('role', 'siswa')
                ->when($user->isWalikelas() && $user->class_id, fn ($q) => $q->where('class_id', (int) $user->class_id))
                ->where(function ($q) use ($term) {
                    $q->where('rfid_uid', $term)
                        ->orWhere('nis', $term)
                        ->orWhere('name', $term);
                })
                ->first();

            if ($matched) {
                $this->student_id = $matched->id;
            }
        }

        $this->validate([
            'student_id' => ['required', 'exists:users,id'],
            'violation_type_id' => ['required', 'exists:violation_types,id'],
            'points_awarded' => ['required', 'integer', 'min:1', 'max:1000'],
            'occurred_at' => ['required', 'date'],
            'notes' => ['nullable', 'string', 'max:1000'],
            'evidence_photo' => ['nullable', 'image', 'max:10240'],
        ], [
            'student_id.required' => 'Silakan ketik nama/RFID lalu pilih siswa dari daftar atau pastikan RFID UID valid.',
            'violation_type_id.required' => 'Jenis pelanggaran wajib dipilih.',
            'points_awarded.required' => 'Poin kejadian wajib diisi.',
            'points_awarded.min' => 'Poin minimal 1.',
            'occurred_at.required' => 'Tanggal dan waktu kejadian wajib diisi.',
            'evidence_photo.image' => 'File bukti harus berupa gambar (JPG, PNG, WEBP, dll.).',
            'evidence_photo.max' => 'Ukuran foto maksimal 10 MB sebelum dikompresi.',
        ]);

        $student = User::where('id', $this->student_id)
            ->where('role', 'siswa')
            ->firstOrFail();

        if ($user->isWalikelas() && $user->class_id && (int) $student->class_id !== (int) $user->class_id) {
            abort(403, 'Wali kelas hanya dapat mencatat pelanggaran untuk siswa di kelas binaannya.');
        }

        $violationType = ViolationType::findOrFail($this->violation_type_id);
        $points = $this->points_awarded > 0 ? $this->points_awarded : (int) $violationType->default_points;
        $photoPath = $this->storeCompressedEvidencePhoto();

        DB::transaction(function () use ($student, $violationType, $points, $user, $photoPath) {
            StudentViolation::create([
                'student_id' => $student->id,
                'violation_type_id' => $violationType->id,
                'recorded_by' => $user->id,
                'verified_by' => $user->id,
                'status' => StudentViolation::STATUS_VERIFIED,
                'points_awarded' => $points,
                'notes' => $this->notes ? trim($this->notes) : null,
                'evidence_photo' => $photoPath,
                'occurred_at' => $this->occurred_at,
            ]);
        });

        session()->flash('message', "Pelanggaran untuk {$student->name} (+{$points} poin) berhasil dicatat dan diverifikasi.");
        $this->redirectRoute('pelanggaran.riwayat', ['studentId' => $student->id], navigate: true);
    }

    public function render()
    {
        $user = Auth::user();
        $term = trim($this->studentQuery);

        $selectedStudent = $this->student_id
            ? User::with('class')->where('role', 'siswa')->find($this->student_id)
            : null;

        $candidateStudents = collect();
        if (! $selectedStudent && $term !== '') {
            $like = '%' . $term . '%';
            $candidateStudents = User::query()
                ->where('role', 'siswa')
                ->with('class')
                ->when($user->isWalikelas() && $user->class_id, function ($q) use ($user) {
                    $q->where('class_id', (int) $user->class_id);
                })
                ->where(function ($q) use ($like, $term) {
                    $q->where('name', 'like', $like)
                        ->orWhere('nis', 'like', $like)
                        ->orWhere('rfid_uid', 'like', $like)
                        ->orWhere('rfid_uid', $term);
                })
                ->orderBy('name')
                ->limit(8)
                ->get();
        }

        $violationTypes = ViolationType::active()
            ->with('category')
            ->orderBy('code')
            ->orderBy('name')
            ->get();

        return view('livewire.pelanggaran.catat', [
            'selectedStudent' => $selectedStudent,
            'candidateStudents' => $candidateStudents,
            'violationTypes' => $violationTypes,
        ]);
    }
}