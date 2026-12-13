<?php

namespace App\Livewire\Pelanggaran;

use App\Models\ClassModel;
use App\Models\StudentViolation;
use Illuminate\Support\Facades\Auth;
use Livewire\Component;
use Livewire\WithPagination;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use App\Services\AttendanceViolationSyncService;

class Log extends Component
{
    use WithPagination;

    public string $syncDate = '';
    public bool $forceHoliday = false;
    public bool $allowEmptyDay = false;

    // Filter log kejadian
    public string $search = '';
    public ?int $filterClassId = null;
    public string $filterStatus = '';
    public string $filterSource = '';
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
    public function mount(): void
    {
        $user = Auth::user();
        if (! $user || ! in_array($user->role, ['admin', 'kesiswaan', 'bk', 'walikelas'], true)) {
            abort(403, 'Anda tidak memiliki akses ke modul pelanggaran.');
        }

        if ($user->isWalikelas() && $user->class_id) {
            $this->filterClassId = (int) $user->class_id;
        }
    }

    public function updatingSearch(): void
    {
        $this->resetPage();
    }

    public function updatingFilterClassId(): void
    {
        $this->resetPage();
    }

    public function updatingFilterStatus(): void
    {
        $this->resetPage();
    }

    public function updatingFilterSource(): void
    {
        $this->resetPage();
    }

    public function updatingDateFrom(): void
    {
        $this->resetPage();
    }

    public function updatingDateTo(): void
    {
        $this->resetPage();
    }

    public function resetFilters(): void
    {
        $user = Auth::user();
        if (! ($user?->isWalikelas() && $user->class_id)) {
            $this->filterClassId = null;
        }

        $this->filterStatus = '';
        $this->filterSource = '';
        $this->dateFrom = '';
        $this->dateTo = '';
        $this->search = '';
        $this->resetPage();
    }

    public function syncAttendance(AttendanceViolationSyncService $syncService): void
    {
        $user = Auth::user();
        if (! $user || ! in_array($user->role, ['admin', 'kesiswaan'], true)) {
            abort(403, 'Hanya Admin atau Kesiswaan yang dapat menjalankan sinkronisasi absensi.');
        }

        $this->validate([
            'syncDate' => ['required', 'date'],
        ], [
            'syncDate.required' => 'Tanggal sinkronisasi wajib dipilih.',
            'syncDate.date' => 'Format tanggal tidak valid.',
        ]);

        $targetDate = Carbon::parse($this->syncDate)->toDateString();

        if (! $this->forceHoliday && Schema::hasTable('school_calendars')) {
            $isHoliday = DB::table('school_calendars')
                ->whereDate('date', $targetDate)
                ->where('is_holiday', true)
                ->exists();

            if ($isHoliday) {
                session()->flash(
                    'sync_warning',
                    "Tanggal {$targetDate} tercatat sebagai hari libur di kalender sekolah. Centang 'Proses walau hari libur' jika memang ada jadwal dadakan."
                );
                return;
            }
        }

        $result = $syncService->syncByDate(
            $targetDate,
            $user->id,
            forceHoliday: $this->forceHoliday,
            allowEmptyDay: $this->allowEmptyDay
        );

        if (! empty($result['message'])) {
            session()->flash('sync_warning', $result['message']);
            return;
        }

        $this->resetPage();

        session()->flash(
            'message',
            "Sinkronisasi absensi tanggal {$targetDate} selesai: {$result['created']} pelanggaran baru ditambahkan, {$result['skipped']} dilewati."
        );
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

        session()->flash('message', 'Catatan pelanggaran dibatalkan; total poin akumulatif siswa telah diperbarui.');
    }

    protected function applySourceFilter($query)
    {
        if ($this->filterSource === 'auto_sync') {
            return $query->where(function ($q) {
                if (Schema::hasColumn('student_violations', 'attendance_id')) {
                    $q->whereNotNull('attendance_id')
                        ->orWhereHas('violationType', fn ($vt) => $vt->whereIn('code', ['PLG-01', 'PLG-03']));
                } else {
                    $q->whereHas('violationType', fn ($vt) => $vt->whereIn('code', ['PLG-01', 'PLG-03']));
                }
            });
        }

        if ($this->filterSource === 'manual') {
            return $query->where(function ($q) {
                if (Schema::hasColumn('student_violations', 'attendance_id')) {
                    $q->whereNull('attendance_id')
                        ->whereHas('violationType', fn ($vt) => $vt->whereNotIn('code', ['PLG-01', 'PLG-03']));
                } else {
                    $q->whereHas('violationType', fn ($vt) => $vt->whereNotIn('code', ['PLG-01', 'PLG-03']));
                }
            });
        }

        return $query;
    }

    protected function buildFilteredQuery()
    {
        $user = Auth::user();

        $effectiveClassId = $user->isWalikelas() && $user->class_id
            ? (int) $user->class_id
            : $this->filterClassId;

        $query = StudentViolation::with(['student.class', 'violationType', 'recorder'])
            ->when($effectiveClassId, function ($q) use ($effectiveClassId) {
                $q->whereHas('student', fn ($s) => $s->where('class_id', $effectiveClassId));
            })
            ->when($this->filterStatus !== '', function ($q) {
                $q->where('status', $this->filterStatus);
            })
            ->when($this->dateFrom !== '', function ($q) {
                $q->whereDate('occurred_at', '>=', $this->dateFrom);
            })
            ->when($this->dateTo !== '', function ($q) {
                $q->whereDate('occurred_at', '<=', $this->dateTo);
            })
            ->when($this->search !== '', function ($q) {
                $term = '%' . $this->search . '%';
                $q->where(function ($sub) use ($term) {
                    $sub->whereHas('student', function ($s) use ($term) {
                        $s->where('name', 'like', $term)
                            ->orWhere('nis', 'like', $term);
                    })->orWhereHas('violationType', function ($vt) use ($term) {
                        $vt->where('name', 'like', $term)
                            ->orWhere('code', 'like', $term);
                    });
                });
            });

        return $this->applySourceFilter($query);
    }

    public function render()
    {
        $user = Auth::user();
        $baseQuery = $this->buildFilteredQuery();

        // Ringkasan sesuai filter aktif
        $summaryRows = (clone $baseQuery)
            ->select(['id', 'status', 'points_awarded'])
            ->get();

        $summary = [
            'total_logs' => $summaryRows->count(),
            'verified_count' => $summaryRows->where('status', StudentViolation::STATUS_VERIFIED)->count(),
            'cancelled_count' => $summaryRows->where('status', StudentViolation::STATUS_CANCELLED)->count(),
            'active_points' => (int) $summaryRows
                ->where('status', StudentViolation::STATUS_VERIFIED)
                ->sum('points_awarded'),
        ];

        $logs = (clone $baseQuery)
            ->latest('occurred_at')
            ->paginate(15);

        $logs->getCollection()->transform(function ($log) {
            $code = strtoupper((string) ($log->violationType?->code ?? ''));
            $hasAttendanceId = isset($log->attendance_id) && ! empty($log->attendance_id);
            $log->is_auto_sync = $hasAttendanceId || in_array($code, ['PLG-01', 'PLG-03'], true);
            return $log;
        });

        return view('livewire.pelanggaran.log', [
            'logs' => $logs,
            'summary' => $summary,
            'classes' => ClassModel::orderBy('name')->get(),
            'canSync' => in_array($user->role, ['admin', 'kesiswaan'], true),
            'canCancel' => in_array($user->role, ['admin', 'kesiswaan', 'bk'], true),
            'isWalikelasLocked' => $user->isWalikelas() && (bool) $user->class_id,
        ]);
    }
}