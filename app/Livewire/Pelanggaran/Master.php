<?php

namespace App\Livewire\Pelanggaran;

use App\Models\ViolationCategory;
use App\Models\ViolationThreshold;
use App\Models\ViolationType;
use Illuminate\Support\Facades\Auth;
use Livewire\Component;
use Livewire\WithPagination;

class Master extends Component
{
    use WithPagination;

    public string $activeTab = 'types';
    public string $search = '';
    public ?int $editingTypeId = null;
    public ?int $violation_category_id = null;
    public string $type_code = '';
    public string $type_name = '';
    public int $default_points = 5;
    public ?string $type_description = null;
    public bool $type_is_active = true;
    public ?int $editingThresholdId = null;
    public int $min_points = 1;
    public ?int $max_points = null;
    public string $level_label = '';
    public ?string $recommended_action = null;
    public bool $threshold_is_active = true;
    public ?int $editingCategoryId = null;
    public string $category_code = '';
    public string $category_name = '';
    public ?string $category_description = null;
    public int $sort_order = 1;

    public function mount(): void
    {
        $user = Auth::user();
        if (! $user || (! $user->isAdmin() && ! $user->isKesiswaan())) {
            abort(403, 'Akses khusus Admin dan Kesiswaan.');
        }
    }

    public function updatingSearch(): void
    {
        $this->resetPage();
    }

    public function setTab(string $tab): void
    {
        $this->activeTab = $tab;
        $this->resetPage();
    }

    // --- JENIS PELANGGARAN ---

    public function editType(int $id): void
    {
        $type = ViolationType::findOrFail($id);

        $this->editingTypeId = $type->id;
        $this->violation_category_id = $type->violation_category_id;
        $this->type_code = (string) $type->code;
        $this->type_name = $type->name;
        $this->default_points = $type->default_points;
        $this->type_description = $type->description;
        $this->type_is_active = $type->is_active;
    }

    public function resetTypeForm(): void
    {
        $this->editingTypeId = null;
        $this->violation_category_id = null;
        $this->type_code = '';
        $this->type_name = '';
        $this->default_points = 5;
        $this->type_description = null;
        $this->type_is_active = true;
        $this->resetValidation();
    }

    public function saveType(): void
    {
        $validated = $this->validate([
            'violation_category_id' => ['nullable', 'exists:violation_categories,id'],
            'type_code' => ['nullable', 'string', 'max:30', 'unique:violation_types,code,' . $this->editingTypeId],
            'type_name' => ['required', 'string', 'max:150'],
            'default_points' => ['required', 'integer', 'min:1', 'max:1000'],
            'type_description' => ['nullable', 'string', 'max:500'],
            'type_is_active' => ['boolean'],
        ], [
            'type_name.required' => 'Nama pelanggaran wajib diisi.',
            'default_points.required' => 'Bobot poin default wajib diisi.',
            'default_points.min' => 'Bobot poin minimal 1.',
        ]);

        ViolationType::updateOrCreate(
            ['id' => $this->editingTypeId],
            [
                'violation_category_id' => $validated['violation_category_id'] ?: null,
                'code' => $validated['type_code'] !== '' ? strtoupper(trim($validated['type_code'])) : null,
                'name' => trim($validated['type_name']),
                'default_points' => $validated['default_points'],
                'description' => $validated['type_description'],
                'is_active' => $validated['type_is_active'],
            ]
        );

        session()->flash('message', $this->editingTypeId
            ? 'Jenis pelanggaran berhasil diperbarui.'
            : 'Jenis pelanggaran baru berhasil ditambahkan.');

        $this->resetTypeForm();
    }

    public function toggleTypeActive(int $id): void
    {
        $type = ViolationType::findOrFail($id);
        $type->update(['is_active' => ! $type->is_active]);
    }

    // --- AMBANG BATAS (THRESHOLD) ---

    public function editThreshold(int $id): void
    {
        $threshold = ViolationThreshold::findOrFail($id);

        $this->editingThresholdId = $threshold->id;
        $this->min_points = $threshold->min_points;
        $this->max_points = $threshold->max_points;
        $this->level_label = $threshold->level_label;
        $this->recommended_action = $threshold->recommended_action;
        $this->threshold_is_active = $threshold->is_active;
    }

    public function resetThresholdForm(): void
    {
        $this->editingThresholdId = null;
        $this->min_points = 1;
        $this->max_points = null;
        $this->level_label = '';
        $this->recommended_action = null;
        $this->threshold_is_active = true;
        $this->resetValidation();
    }

    public function saveThreshold(): void
    {
        $validated = $this->validate([
            'min_points' => ['required', 'integer', 'min:0', 'max:10000'],
            'max_points' => ['nullable', 'integer', 'min:0', 'max:10000', 'gte:min_points'],
            'level_label' => ['required', 'string', 'max:120'],
            'recommended_action' => ['nullable', 'string', 'max:500'],
            'threshold_is_active' => ['boolean'],
        ], [
            'min_points.required' => 'Batas poin minimal wajib diisi.',
            'max_points.gte' => 'Batas poin maksimal tidak boleh lebih kecil dari batas minimal.',
            'level_label.required' => 'Label status/tindak lanjut wajib diisi.',
        ]);

        ViolationThreshold::updateOrCreate(
            ['id' => $this->editingThresholdId],
            [
                'min_points' => $validated['min_points'],
                'max_points' => $validated['max_points'] !== null && $validated['max_points'] !== '' ? $validated['max_points'] : null,
                'level_label' => trim($validated['level_label']),
                'recommended_action' => $validated['recommended_action'],
                'is_active' => $validated['threshold_is_active'],
            ]
        );

        session()->flash('message', $this->editingThresholdId
            ? 'Ambang batas poin berhasil diperbarui.'
            : 'Ambang batas poin baru berhasil ditambahkan.');

        $this->resetThresholdForm();
    }

    // --- KATEGORI ---

    public function editCategory(int $id): void
    {
        $category = ViolationCategory::findOrFail($id);

        $this->editingCategoryId = $category->id;
        $this->category_code = (string) $category->code;
        $this->category_name = $category->name;
        $this->category_description = $category->description;
        $this->sort_order = $category->sort_order;
    }

    public function resetCategoryForm(): void
    {
        $this->editingCategoryId = null;
        $this->category_code = '';
        $this->category_name = '';
        $this->category_description = null;
        $this->sort_order = 1;
        $this->resetValidation();
    }

    public function saveCategory(): void
    {
        $validated = $this->validate([
            'category_code' => ['nullable', 'string', 'max:30', 'unique:violation_categories,code,' . $this->editingCategoryId],
            'category_name' => ['required', 'string', 'max:100'],
            'category_description' => ['nullable', 'string', 'max:300'],
            'sort_order' => ['required', 'integer', 'min:0', 'max:999'],
        ], [
            'category_name.required' => 'Nama kategori wajib diisi.',
        ]);

        ViolationCategory::updateOrCreate(
            ['id' => $this->editingCategoryId],
            [
                'code' => $validated['category_code'] !== '' ? strtoupper(trim($validated['category_code'])) : null,
                'name' => trim($validated['category_name']),
                'description' => $validated['category_description'],
                'sort_order' => $validated['sort_order'],
            ]
        );

        session()->flash('message', $this->editingCategoryId
            ? 'Kategori pelanggaran berhasil diperbarui.'
            : 'Kategori pelanggaran baru berhasil ditambahkan.');

        $this->resetCategoryForm();
    }

    public function render()
    {
        $categories = ViolationCategory::ordered()->get();

        $typesQuery = ViolationType::with('category')
            ->when($this->search !== '', function ($q) {
                $term = '%' . $this->search . '%';
                $q->where(function ($sub) use ($term) {
                    $sub->where('name', 'like', $term)
                        ->orWhere('code', 'like', $term);
                });
            })
            ->orderBy('code')
            ->orderBy('name');

        $thresholds = ViolationThreshold::orderBy('min_points')->get();

        return view('livewire.pelanggaran.master', [
            'categories' => $categories,
            'types' => $this->activeTab === 'types' ? $typesQuery->paginate(10) : collect(),
            'thresholds' => $thresholds,
        ]);
    }
}