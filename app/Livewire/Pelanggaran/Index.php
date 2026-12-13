<?php

namespace App\Livewire\Pelanggaran;

use App\Exports\ViolationRecapExport;
use App\Models\ClassModel;
use App\Models\User;
use App\Models\ViolationThreshold;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Livewire\Component;
use Livewire\WithPagination;
use Maatwebsite\Excel\Facades\Excel;

class Index extends Component
{
    use WithPagination;

    public string $search = '';
    public ?int $filterClassId = null;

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
    protected function resolveEffectiveClassId(): ?int
    {
        $user = Auth::user();

        return $user?->isWalikelas() && $user->class_id
            ? (int) $user->class_id
            : $this->filterClassId;
    }
    protected function filteredBaseQuery()
    {
        $effectiveClassId = $this->resolveEffectiveClassId();

        return User::query()
            ->where('role', 'siswa')
            ->where('is_active', true)
            ->when($effectiveClassId, function ($q) use ($effectiveClassId) {
                $q->where('class_id', $effectiveClassId);
            })
            ->when($this->search !== '', function ($q) {
                $term = '%' . $this->search . '%';
                $q->where(function ($sub) use ($term) {
                    $sub->where('name', 'like', $term)
                        ->orWhere('nis', 'like', $term);
                });
            });
    }

    protected function attachThresholdLabels(Collection $items, Collection $thresholds): Collection
    {
        return $items->transform(function ($student) use ($thresholds) {
            $pts = (int) ($student->total_points ?? 0);
            $matched = $thresholds->first(function ($t) use ($pts) {
                $minOk = $pts >= $t->min_points;
                $maxOk = $t->max_points === null || $pts <= $t->max_points;
                return $minOk && $maxOk;
            });

            $student->computed_points = $pts;
            $student->threshold_label = $matched?->level_label ?? ($pts > 0 ? 'Melewati Batas' : 'Aman');

            return $student;
        });
    }

    public function exportExcel()
    {
        $effectiveClassId = $this->resolveEffectiveClassId();
        $dateSuffix = now()->format('Y-m-d');

        return Excel::download(
            new ViolationRecapExport($effectiveClassId, $this->search),
            "rekap-poin-pelanggaran-{$dateSuffix}.xlsx"
        );
    }

    public function exportPdf()
    {
        $thresholds = ViolationThreshold::active()->orderBy('min_points')->get();
        $effectiveClassId = $this->resolveEffectiveClassId();

        $students = $this->filteredBaseQuery()
            ->with(['class'])
            ->withSum(['verifiedViolations as total_points'], 'points_awarded')
            ->withCount('verifiedViolations')
            ->orderByDesc('total_points')
            ->orderBy('name')
            ->get();

        $students = $this->attachThresholdLabels($students, $thresholds);

        $classLabel = $effectiveClassId
            ? (ClassModel::find($effectiveClassId)?->name ?? 'Kelas Terpilih')
            : 'Semua Kelas';

        $pdf = Pdf::loadView('pdf.rekap-poin-pelanggaran-pdf', [
            'students' => $students,
            'classLabel' => $classLabel,
            'search' => $this->search,
            'printedAt' => now('Asia/Jakarta')->format('d/m/Y H:i') . ' WIB',
        ]);

        $dateSuffix = now()->format('Y-m-d');

        return response()->streamDownload(
            fn () => print($pdf->output()),
            "rekap-poin-pelanggaran-{$dateSuffix}.pdf"
        );
    }

    public function render()
    {
        $user = Auth::user();
        $thresholds = ViolationThreshold::active()->orderBy('min_points')->get();

        $effectiveClassId = $user->isWalikelas() && $user->class_id
            ? (int) $user->class_id
            : $this->filterClassId;

        $filteredBaseQuery = User::query()
            ->where('role', 'siswa')
            ->where('is_active', true)
            ->when($effectiveClassId, function ($q) use ($effectiveClassId) {
                $q->where('class_id', $effectiveClassId);
            })
            ->when($this->search !== '', function ($q) {
                $term = '%' . $this->search . '%';
                $q->where(function ($sub) use ($term) {
                    $sub->where('name', 'like', $term)
                        ->orWhere('nis', 'like', $term);
                });
            });

        // Hitung ringkasan seluruh siswa yang sesuai filter (bukan hanya 1 halaman paginasi)
        $allPoints = (clone $filteredBaseQuery)
            ->withSum(['verifiedViolations as total_points'], 'points_awarded')
            ->pluck('total_points')
            ->map(fn ($pts) => (int) ($pts ?? 0));

        $minThresholdPoints = $thresholds->min('min_points');

        $summary = [
            'total_students' => $allPoints->count(),
            'with_points' => $allPoints->filter(fn ($pts) => $pts > 0)->count(),
            'threshold_reached' => $allPoints->filter(function ($pts) use ($minThresholdPoints) {
                if ($minThresholdPoints !== null) {
                    return $pts >= (int) $minThresholdPoints;
                }

                return $pts > 0;
            })->count(),
        ];

        $students = (clone $filteredBaseQuery)
            ->with(['class'])
            ->withSum(['verifiedViolations as total_points'], 'points_awarded')
            ->withCount('verifiedViolations')
            ->orderByDesc('total_points')
            ->orderBy('name')
            ->paginate(15);

        $students->getCollection()->transform(function ($student) use ($thresholds) {
            $pts = (int) ($student->total_points ?? 0);
            $matched = $thresholds->first(function ($t) use ($pts) {
                $minOk = $pts >= $t->min_points;
                $maxOk = $t->max_points === null || $pts <= $t->max_points;
                return $minOk && $maxOk;
            });

            $student->threshold_label = $matched?->level_label ?? ($pts > 0 ? 'Melewati Batas' : 'Aman');
            return $student;
        });

        return view('livewire.pelanggaran.index', [
            'students' => $students,
            'classes' => ClassModel::orderBy('name')->get(),
            'summary' => $summary,
            'isWalikelasLocked' => $user->isWalikelas() && (bool) $user->class_id,
        ]);
    }
}