<?php

namespace App\Exports;

use App\Models\User;
use App\Models\ViolationThreshold;
use Illuminate\Support\Collection;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;

class ViolationRecapExport implements FromCollection, WithHeadings, WithMapping
{
    public function __construct(
        protected ?int $classId = null,
        protected string $search = ''
    ) {}

    public function collection(): Collection
    {
        $thresholds = ViolationThreshold::active()->orderBy('min_points')->get();

        $students = User::query()
            ->where('role', 'siswa')
            ->where('is_active', true)
            ->with(['class'])
            ->withSum(['verifiedViolations as total_points'], 'points_awarded')
            ->withCount('verifiedViolations')
            ->when($this->classId, function ($q) {
                $q->where('class_id', $this->classId);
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
            ->get();

        return $students->map(function ($student) use ($thresholds) {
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

    public function headings(): array
    {
        return [
            'NIS',
            'Nama Siswa',
            'Kelas',
            'Jumlah Kejadian',
            'Total Poin',
            'Status Ambang Batas',
        ];
    }

    /**
     * @param  User  $row
     */
    public function map($row): array
    {
        return [
            $row->nis ?? '-',
            $row->name,
            $row->class?->name ?? '-',
            (int) ($row->verified_violations_count ?? 0),
            (int) ($row->computed_points ?? 0),
            $row->threshold_label ?? 'Aman',
        ];
    }
}