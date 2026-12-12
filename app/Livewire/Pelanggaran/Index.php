<?php

namespace App\Livewire\Pelanggaran;

use App\Models\ClassModel;
use App\Models\User;
use App\Models\ViolationThreshold;
use Illuminate\Support\Facades\Auth;
use Livewire\Component;
use Livewire\WithPagination;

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

    public function render()
    {
        $user = Auth::user();
        $thresholds = ViolationThreshold::active()->orderBy('min_points')->get();

        $effectiveClassId = $user->isWalikelas() && $user->class_id
            ? (int) $user->class_id
            : $this->filterClassId;

        $students = User::query()
            ->where('role', 'siswa')
            ->with(['class'])
            ->withSum(['verifiedViolations as total_points'], 'points_awarded')
            ->withCount('verifiedViolations')
            ->when($effectiveClassId, function ($q) use ($effectiveClassId) {
                $q->where('class_id', $effectiveClassId);
            })
            ->when($this->search !== '', function ($q) {
                $term = '%' . $this->search . '%';
                $q->where(function ($sub) use ($term) {
                    $sub->where('name', 'like', $term)
                        ->orWhere('nis', 'like', $term);
                });
            })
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
            'isWalikelasLocked' => $user->isWalikelas() && (bool) $user->class_id,
        ]);
    }
}