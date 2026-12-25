<?php

namespace App\Livewire\Pelanggaran;

use App\Models\StudentViolation;
use App\Models\User;
use App\Models\ViolationType;
use Illuminate\Support\Facades\Auth;
use Livewire\Component;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Support\Str;

class Riwayat extends Component
{
    public ?int $studentId = null;
    public string $studentSearch = '';
    public string $statusFilter = '';
    public string $violationTypeFilter = '';
    public string $dateFrom = '';
    public string $dateTo = '';
    public ?string $previewPhotoUrl = null;
    public string $previewPhotoTitle = '';

    public function openEvidenceModal(string $photoPath, string $title = 'Foto Bukti Pelanggaran'): void
    {
        $cleanPath = ltrim($photoPath, '/');
        if (str_starts_with($cleanPath, 'public/')) {
            $cleanPath = substr($cleanPath, 7);
        } elseif (str_starts_with($cleanPath, 'storage/')) {
            $cleanPath = substr($cleanPath, 8);
        }

        $this->previewPhotoUrl = asset('storage/' . $cleanPath);
        $this->previewPhotoTitle = $title;
    }

    public function closeEvidenceModal(): void
    {
        $this->previewPhotoUrl = null;
        $this->previewPhotoTitle = '';
    }
    public function mount(?int $studentId = null): void
    {
        $user = Auth::user();
        if (!$user || !in_array($user->role, ['admin', 'kesiswaan', 'bk', 'walikelas'], true)) {
            abort(403, 'Anda tidak memiliki akses ke modul pelanggaran.');
        }

        if ($studentId) {
            $student = User::query()
                ->where('role', 'siswa')
                ->when($user->isWalikelas() && $user->class_id, fn($q) => $q->where('class_id', (int) $user->class_id))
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
            ->when($user->isWalikelas() && $user->class_id, fn($q) => $q->where('class_id', (int) $user->class_id))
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
            if (!$current || mb_strtolower($current->name) !== mb_strtolower($trimmed)) {
                $this->studentId = null;
            }
        }
    }

    public function pickStudent(int $id): void
    {
        $user = Auth::user();
        $student = User::query()
            ->where('role', 'siswa')
            ->when($user->isWalikelas() && $user->class_id, fn($q) => $q->where('class_id', (int) $user->class_id))
            ->find($id);

        if (!$student) {
            return;
        }

        $this->studentId = $student->id;
        $this->studentSearch = $student->name;
        $this->resetHistoryFilters();
    }

    public function clearSearch(): void
    {
        $this->studentId = null;
        $this->studentSearch = '';
        $this->resetHistoryFilters();
    }

    public function resetHistoryFilters(): void
    {
        $this->statusFilter = '';
        $this->violationTypeFilter = '';
        $this->dateFrom = '';
        $this->dateTo = '';
    }

    public function cancelViolation(int $violationId): void
    {
        $user = Auth::user();
        if (!$user || !in_array($user->role, ['admin', 'kesiswaan', 'bk'], true)) {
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
        $breakdown = [
            'late' => ['count' => 0, 'points' => 0],
            'alpha' => ['count' => 0, 'points' => 0],
            'other' => ['count' => 0, 'points' => 0],
        ];

        if ($this->studentId) {
            $student = User::with('class')
                ->where('role', 'siswa')
                ->find($this->studentId);

            if ($student) {
                if ($user->isWalikelas() && $user->class_id && (int) $student->class_id !== (int) $user->class_id) {
                    abort(403, 'Wali kelas hanya dapat melihat riwayat siswa di kelas binaannya.');
                }

                // Ambil semua kejadian terverifikasi untuk breakdown poin per jenis/kategori
                $verifiedAll = StudentViolation::with('violationType')
                    ->where('student_id', $student->id)
                    ->where('status', StudentViolation::STATUS_VERIFIED)
                    ->get();

                foreach ($verifiedAll as $item) {
                    $code = strtoupper((string) ($item->violationType?->code ?? ''));
                    $name = mb_strtolower((string) ($item->violationType?->name ?? ''));
                    $pts = (int) ($item->points_awarded ?? 0);

                    if ($code === 'PLG-01' || str_contains($name, 'terlambat')) {
                        $breakdown['late']['count']++;
                        $breakdown['late']['points'] += $pts;
                    } elseif ($code === 'PLG-03' || str_contains($name, 'alpa') || str_contains($name, 'alpha')) {
                        $breakdown['alpha']['count']++;
                        $breakdown['alpha']['points'] += $pts;
                    } else {
                        $breakdown['other']['count']++;
                        $breakdown['other']['points'] += $pts;
                    }
                }

                // Query daftar riwayat dengan filter aktif
                $violations = StudentViolation::with(['violationType.category', 'recorder'])
                    ->where('student_id', $student->id)
                    ->when($this->statusFilter !== '', fn($q) => $q->where('status', $this->statusFilter))
                    ->when($this->violationTypeFilter !== '', fn($q) => $q->where('violation_type_id', (int) $this->violationTypeFilter))
                    ->when($this->dateFrom !== '', fn($q) => $q->whereDate('occurred_at', '>=', $this->dateFrom))
                    ->when($this->dateTo !== '', fn($q) => $q->whereDate('occurred_at', '<=', $this->dateTo))
                    ->latest('occurred_at')
                    ->get();

                $totalPoints = $student->totalViolationPoints();
                $threshold = $student->violationThreshold();
            }
        }

        $candidates = collect();
        if (!$student && $term !== '') {
            $like = '%' . $term . '%';
            $candidates = User::query()
                ->where('role', 'siswa')
                ->with('class')
                ->when($user->isWalikelas() && $user->class_id, fn($q) => $q->where('class_id', (int) $user->class_id))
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

        $violationTypes = ViolationType::query()
            ->orderBy('code')
            ->orderBy('name')
            ->get();

        return view('livewire.pelanggaran.riwayat', [
            'student' => $student,
            'candidates' => $candidates,
            'violations' => $violations,
            'totalPoints' => $totalPoints,
            'threshold' => $threshold,
            'breakdown' => $breakdown,
            'violationTypes' => $violationTypes,
            'canCancel' => in_array($user->role, ['admin', 'kesiswaan', 'bk'], true),
        ]);
    }
    public function exportPdf()
    {
        $user = Auth::user();
        if (!$this->studentId) {
            return null;
        }

        $student = User::with('class')
            ->where('role', 'siswa')
            ->findOrFail($this->studentId);

        if ($user->isWalikelas() && $user->class_id && (int) $student->class_id !== (int) $user->class_id) {
            abort(403, 'Wali kelas hanya dapat melihat riwayat siswa di kelas binaannya.');
        }

        $violations = StudentViolation::with(['violationType.category', 'recorder'])
            ->where('student_id', $student->id)
            ->when($this->statusFilter !== '', fn($q) => $q->where('status', $this->statusFilter))
            ->when($this->violationTypeFilter !== '', fn($q) => $q->where('violation_type_id', (int) $this->violationTypeFilter))
            ->when($this->dateFrom !== '', fn($q) => $q->whereDate('occurred_at', '>=', $this->dateFrom))
            ->when($this->dateTo !== '', fn($q) => $q->whereDate('occurred_at', '<=', $this->dateTo))
            ->latest('occurred_at')
            ->get();

            $violations->transform(function ($v) {
                $v->evidence_photo_base64 = null;
    
                if (! empty($v->evidence_photo)) {
                    $relativePhoto = ltrim((string) $v->evidence_photo, '/');
                    if (str_starts_with($relativePhoto, 'public/')) {
                        $relativePhoto = substr($relativePhoto, 7);
                    } elseif (str_starts_with($relativePhoto, 'storage/')) {
                        $relativePhoto = substr($relativePhoto, 8);
                    }
    
                    $photoFullPath = storage_path('app/public/' . $relativePhoto);
                    if (is_file($photoFullPath)) {
                        $v->evidence_photo_base64 = $this->buildCroppedPhotoBase64($photoFullPath, 240, 180);
                    }
                }
    
                return $v;
            });

        $breakdown = [
            'late' => ['count' => 0, 'points' => 0],
            'alpha' => ['count' => 0, 'points' => 0],
            'other' => ['count' => 0, 'points' => 0],
        ];

        $verifiedAll = StudentViolation::with('violationType')
            ->where('student_id', $student->id)
            ->where('status', StudentViolation::STATUS_VERIFIED)
            ->get();

        foreach ($verifiedAll as $item) {
            $code = strtoupper((string) ($item->violationType?->code ?? ''));
            $name = mb_strtolower((string) ($item->violationType?->name ?? ''));
            $pts = (int) ($item->points_awarded ?? 0);

            if ($code === 'PLG-01' || str_contains($name, 'terlambat')) {
                $breakdown['late']['count']++;
                $breakdown['late']['points'] += $pts;
            } elseif ($code === 'PLG-03' || str_contains($name, 'alpa') || str_contains($name, 'alpha')) {
                $breakdown['alpha']['count']++;
                $breakdown['alpha']['points'] += $pts;
            } else {
                $breakdown['other']['count']++;
                $breakdown['other']['points'] += $pts;
            }
        }

        $totalPoints = $student->totalViolationPoints();
        $threshold = $student->violationThreshold();
        $hasActiveFilters = $this->statusFilter !== ''
            || $this->violationTypeFilter !== ''
            || $this->dateFrom !== ''
            || $this->dateTo !== '';

        $logoPath = public_path('images/LogoSMKN7BE.png');
        $logoBase64 = null;
        if (is_file($logoPath)) {
            $mimeType = mime_content_type($logoPath) ?: 'image/png';
            $logoBase64 = 'data:' . $mimeType . ';base64,' . base64_encode((string) file_get_contents($logoPath));
        }

        $studentPhotoBase64 = null;
        if (! empty($student->avatar)) {
            $relativeAvatar = ltrim((string) $student->avatar, '/');
            if (str_starts_with($relativeAvatar, 'public/')) {
                $relativeAvatar = substr($relativeAvatar, 7);
            } elseif (str_starts_with($relativeAvatar, 'storage/')) {
                $relativeAvatar = substr($relativeAvatar, 8);
            }

            $avatarFullPath = storage_path('app/public/' . $relativeAvatar);
            if (is_file($avatarFullPath)) {
                $studentPhotoBase64 = $this->buildCroppedPhotoBase64($avatarFullPath, 160, 200);
            }
        }

        $pdf = Pdf::loadView('pdf.riwayat-pelanggaran-siswa-pdf', [
            'student' => $student,
            'violations' => $violations,
            'totalPoints' => $totalPoints,
            'threshold' => $threshold,
            'breakdown' => $breakdown,
            'hasActiveFilters' => $hasActiveFilters,
            'printedAt' => now('Asia/Jakarta')->format('d/m/Y H:i') . ' WIB',
            'logoBase64' => $logoBase64,
            'studentPhotoBase64' => $studentPhotoBase64,
        ]);
        $slugName = Str::slug($student->name ?: 'siswa');
        $dateSuffix = now('Asia/Jakarta')->format('Y-m-d');

        return response()->streamDownload(
            fn() => print ($pdf->output()),
            "riwayat-pelanggaran-{$slugName}-{$dateSuffix}.pdf"
        );
    }

    public function exportSuratPanggilan()
    {
        $user = Auth::user();
        if (!$this->studentId) {
            return null;
        }

        $student = User::with('class')
            ->where('role', 'siswa')
            ->findOrFail($this->studentId);

        if ($user->isWalikelas() && $user->class_id && (int) $student->class_id !== (int) $user->class_id) {
            abort(403, 'Wali kelas hanya dapat melihat riwayat siswa di kelas binaannya.');
        }

        $violations = StudentViolation::with('violationType')
            ->where('student_id', $student->id)
            ->where('status', StudentViolation::STATUS_VERIFIED)
            ->oldest('occurred_at')
            ->get();

        $logoPath = public_path('images/LogoSMKN7BE.png');
        $logoBase64 = null;
        if (is_file($logoPath)) {
            $mimeType = mime_content_type($logoPath) ?: 'image/png';
            $logoBase64 = 'data:' . $mimeType . ';base64,' . base64_encode((string) file_get_contents($logoPath));
        }

        $pdf = Pdf::loadView('pdf.surat-panggilan-orang-tua-pdf', [
            'student' => $student,
            'violations' => $violations,
            'totalPoints' => $student->totalViolationPoints(),
            'threshold' => $student->violationThreshold(),
            'signerName' => $user->name,
            'printedAt' => now('Asia/Jakarta')->format('d/m/Y H:i') . ' WIB',
            'logoBase64' => $logoBase64,
        ]);
        $slugName = Str::slug($student->name ?: 'siswa');
        $dateSuffix = now('Asia/Jakarta')->format('Y-m-d');

        return response()->streamDownload(
            fn() => print ($pdf->output()),
            "surat-panggilan-{$slugName}-{$dateSuffix}.pdf"
        );
    }

    private function buildCroppedPhotoBase64(string $filePath, int $targetW, int $targetH): ?string
    {
        $mimeType = mime_content_type($filePath) ?: 'image/jpeg';

        if (! function_exists('imagecreatefromstring') || ! function_exists('imagecreatetruecolor')) {
            return 'data:' . $mimeType . ';base64,' . base64_encode((string) file_get_contents($filePath));
        }

        $raw = @file_get_contents($filePath);
        $src = $raw ? @imagecreatefromstring($raw) : false;

        if (! $src) {
            return 'data:' . $mimeType . ';base64,' . base64_encode((string) file_get_contents($filePath));
        }

        $srcW = imagesx($src);
        $srcH = imagesy($src);

        if ($srcW <= 0 || $srcH <= 0) {
            imagedestroy($src);
            return null;
        }

        $targetRatio = $targetW / $targetH;
        $srcRatio = $srcW / $srcH;

        if ($srcRatio > $targetRatio) {
            // Gambar lebih lebar -> pangkas sisi kiri & kanan
            $cropH = $srcH;
            $cropW = (int) round($srcH * $targetRatio);
            $cropX = (int) round(($srcW - $cropW) / 2);
            $cropY = 0;
        } else {
            // Gambar lebih tinggi -> pangkas atas & bawah (sedikit lebih tinggi ke atas agar kepala tidak terpotong)
            $cropW = $srcW;
            $cropH = (int) round($srcW / $targetRatio);
            $cropX = 0;
            $cropY = (int) max(0, round(($srcH - $cropH) * 0.25));
        }

        $dst = imagecreatetruecolor($targetW, $targetH);
        imagealphablending($dst, false);
        imagesavealpha($dst, true);
        $transparent = imagecolorallocatealpha($dst, 255, 255, 255, 127);
        imagefilledrectangle($dst, 0, 0, $targetW, $targetH, $transparent);

        imagecopyresampled($dst, $src, 0, 0, $cropX, $cropY, $targetW, $targetH, $cropW, $cropH);

        ob_start();
        imagepng($dst, null, 6);
        $pngData = ob_get_clean();

        imagedestroy($src);
        imagedestroy($dst);

        if (! $pngData) {
            return null;
        }

        return 'data:image/png;base64,' . base64_encode($pngData);
    }
}