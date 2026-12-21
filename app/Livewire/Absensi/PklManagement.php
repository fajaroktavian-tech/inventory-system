<?php

namespace App\Livewire\Absensi;

use App\Models\ClassModel;
use App\Models\PklAssignment;
use App\Models\Prodi;
use App\Models\User;
use Carbon\Carbon;
use Livewire\Component;
use Livewire\WithPagination;

class PklManagement extends Component
{
    use WithPagination;

    public $startDate;
    public $endDate;
    public $place = '';
    public $filterProdi = '';
    public array $selectedClasses = [];
    public $search = '';

    public function mount()
    {
        $this->startDate = Carbon::today()->toDateString();
        $this->endDate = Carbon::today()->addMonths(3)->toDateString();
    }

    public function updatedFilterProdi()
    {
        $this->selectedClasses = [];
    }

    public function updatedSearch()
    {
        $this->resetPage();
    }

    /**
     * Tugaskan PKL massal ke semua siswa aktif di kelas terpilih.
     * Siswa yang periodenya tumpang tindih dengan penugasan lama dilewati.
     */
    public function assign()
    {
        $this->validate([
            'startDate' => 'required|date',
            'endDate' => 'required|date|after_or_equal:startDate',
            'place' => 'nullable|string|max:255',
            'selectedClasses' => 'required|array|min:1',
            'selectedClasses.*' => 'exists:class_models,id',
        ], [], [
            'startDate' => 'tanggal mulai',
            'endDate' => 'tanggal selesai',
            'selectedClasses' => 'kelas',
        ]);

        $students = User::where('role', 'siswa')
            ->where('is_active', true)
            ->whereIn('class_id', $this->selectedClasses)
            ->pluck('id');

        $overlapping = PklAssignment::whereIn('user_id', $students)
            ->whereDate('start_date', '<=', $this->endDate)
            ->whereDate('end_date', '>=', $this->startDate)
            ->pluck('user_id')
            ->unique();

        $now = now();
        $rows = $students->diff($overlapping)->map(fn ($id) => [
            'user_id' => $id,
            'start_date' => $this->startDate,
            'end_date' => $this->endDate,
            'place' => $this->place ?: null,
            'created_by' => auth()->id(),
            'created_at' => $now,
            'updated_at' => $now,
        ])->values()->all();

        if ($rows) {
            PklAssignment::insert($rows);
        }

        $skipped = $overlapping->count();
        session()->flash('message', count($rows).' siswa ditugaskan PKL.'
            .($skipped ? " {$skipped} siswa dilewati karena periodenya tumpang tindih." : ''));

        $this->reset(['selectedClasses', 'place']);
        $this->resetPage();
    }

    public function delete($id)
    {
        PklAssignment::findOrFail($id)->delete();
        session()->flash('message', 'Penugasan PKL dihapus. Siswa kembali ke absensi sekolah biasa.');
    }

    public function render()
    {
        $today = Carbon::today()->toDateString();

        $classes = ClassModel::with('prodi')
            ->withCount(['students as active_students_count' => fn ($q) => $q->where('is_active', true)])
            ->when($this->filterProdi, fn ($q) => $q->where('prodi_id', $this->filterProdi))
            ->orderBy('name')
            ->get();

        $assignments = PklAssignment::with(['student.class.prodi'])
            ->when($this->search, fn ($q) => $q->whereHas('student', fn ($s) => $s->where('name', 'like', '%'.$this->search.'%')))
            ->orderByDesc('start_date')
            ->paginate(15);

        return view('livewire.absensi.pkl-management', [
            'prodis' => Prodi::orderBy('name')->get(),
            'classes' => $classes,
            'assignments' => $assignments,
            'activeToday' => PklAssignment::activeOn($today)->count(),
            'today' => $today,
        ]);
    }
}
