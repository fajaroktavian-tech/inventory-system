<?php

namespace App\Livewire\Pelanggaran;

use App\Models\ClassModel;
use App\Models\StudentViolation;
use Illuminate\Support\Facades\Auth;
use Livewire\Component;
use Livewire\WithPagination;

class Log extends Component
{
    use WithPagination;

    public string $search = '';
    public ?int $filterClassId = null;
    public string $filterStatus = '';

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

    public function render()
    {
        $user = Auth::user();

        $effectiveClassId = $user->isWalikelas() && $user->class_id
            ? (int) $user->class_id
            : $this->filterClassId;

        $logs = StudentViolation::with(['student.class', 'violationType', 'recorder'])
            ->when($effectiveClassId, function ($q) use ($effectiveClassId) {
                $q->whereHas('student', fn ($s) => $s->where('class_id', $effectiveClassId));
            })
            ->when($this->filterStatus !== '', function ($q) {
                $q->where('status', $this->filterStatus);
            })
            ->when($this->search !== '', function ($q) {
                $term = '%' . $this->search . '%';
                $q->where(function ($sub) use ($term) {
                    $sub->whereHas('student', function ($s) use ($term) {
                        $s->where('name', 'like', $term)
                            ->orWhere('nis', 'like', $term);
                    })->orWhereHas('violationType', function ($vt) use ($term) {
                        $vt->where('name', 'like', $term);
                    });
                });
            })
            ->latest('occurred_at')
            ->paginate(15);

        return view('livewire.pelanggaran.log', [
            'logs' => $logs,
            'classes' => ClassModel::orderBy('name')->get(),
            'canCancel' => in_array($user->role, ['admin', 'kesiswaan', 'bk'], true),
            'isWalikelasLocked' => $user->isWalikelas() && (bool) $user->class_id,
        ]);
    }
}