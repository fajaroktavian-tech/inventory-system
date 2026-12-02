<?php

namespace App\Livewire\Sarpras;

use App\Models\Item;
use App\Models\Category;
use Livewire\Component;
use Livewire\WithPagination;
use App\Exports\ItemsExport;
use Maatwebsite\Excel\Facades\Excel;
use Barryvdh\DomPDF\Facade\Pdf;
use Livewire\WithFileUploads;
use Illuminate\Support\Facades\Storage;
use Spatie\Image\Image; 
use Spatie\Image\Enums\Fit;
use Illuminate\Support\Str;



class ItemManagement extends Component
{
    use WithPagination, WithFileUploads;
    public $isItemsGuideOpen = false;

    public $search = '';
    public $categoryFilter = '';
    public $photo, $new_photo;
    public $itemId, $name, $category_id, $unit, $stock, $min_stock;
    public $isModalOpen = false;

    protected function getFilteredQuery()
    {
        return Item::with('category')
            ->when($this->search !== '', function ($query) {
                $query->where(function ($q) {
                    $q->where('name', 'like', '%' . $this->search . '%')
                      ->orWhereHas('category', function ($catQuery) {
                          $catQuery->where('name', 'like', '%' . $this->search . '%');
                      });
                });
            })
            ->when($this->categoryFilter !== '', function ($query) {
                $query->where('category_id', $this->categoryFilter);
            });
    }
    public function updatingCategoryFilter()
    {
        $this->resetPage();
    }
    public function updatingSearch()
    {
        $this->resetPage();
    }
    public function mount()
    {
        // Izinkan Admin dan Petugas
        if (!in_array(auth()->user()->role, ['admin', 'petugas'])) {
            abort(403);
        }
    }

    public function render()
    {
        return view('livewire.item-management', [
            'items' => $this->getFilteredQuery()
                ->latest()
                ->paginate(10),
            'categories' => Category::orderBy('name', 'asc')->get(),
        ])->layout('layouts.app');
    }

    public function create()
    {
        $this->reset(['name', 'category_id', 'unit', 'stock', 'min_stock', 'itemId', 'photo', 'new_photo']);
        $this->stock = 0;
        $this->min_stock = 0;
        $this->isModalOpen = true;
    }

    public function edit($id)
    {
        $item = Item::findOrFail($id);
        $this->itemId = $id;
        $this->name = $item->name;
        $this->category_id = $item->category_id;
        $this->unit = $item->unit;
        $this->stock = $item->stock;
        $this->min_stock = $item->min_stock;
        $this->photo = $item->photo; // Simpan path foto lama
        $this->new_photo = null;
        $this->isModalOpen = true;
    }

    public function store()
    {
        $this->validate([
            'name' => 'required|string|max:255',
            'category_id' => 'required|exists:categories,id', // Pastikan ID ada di tabel categories
            'unit' => 'required|string|max:50',
            'stock' => 'required|numeric|min:0',
            'min_stock' => 'required|numeric|min:0',
            'new_photo' => 'nullable|image|max:2048',
        ]);

        $data = [
            'name' => $this->name,
            'category_id' => $this->category_id,
            'unit' => $this->unit,
            'stock' => $this->stock,
            'min_stock' => $this->min_stock,
        ];

        if ($this->new_photo) {
            // Hapus foto lama jika ada (saat edit)
            if ($this->photo) {
                Storage::disk('public')->delete($this->photo); 
            }

            // --- LOGIC AUTO COMPRESS MULAI ---
            
            // a. Buat nama file unik (Timestamp + Nama Asli)
            $filename = time() . '_' . $this->new_photo->getClientOriginalName();
            $folder = 'items';
            
            // b. Tentukan path lengkap penyimpanan fisik (Drive D)
            $targetPath = storage_path('app/public/' . $folder . '/' . $filename);

            // c. Pastikan direktori ada, jika tidak, buat
            if (!file_exists(storage_path('app/public/' . $folder))) {
                mkdir(storage_path('app/public/' . $folder), 0777, true);
            }

            // d. Lakukan Kompresi & Manipulasi (Kotak 500x500)
            Image::load($this->new_photo->getRealPath())
                ->fit(Fit::Crop, 500, 500) 
                ->quality(70) 
                ->save($targetPath); 

            
            $data['photo'] = $folder . '/' . $filename;
        }
        Item::updateOrCreate(['id' => $this->itemId], $data);

        $this->isModalOpen = false;
        session()->flash('message', 'Data Barang Berhasil Disimpan.');
    }
    public function delete($id)
    {
        $item = Item::find($id);
        if ($item && $item->photo) {
            Storage::disk('public')->delete($item->photo);
        }
        Item::destroy($id);
        session()->flash('message', 'Barang Berhasil Dihapus.');
    }

    protected function getSelectedCategoryLabel(): string
    {
        if ($this->categoryFilter === '') {
            return 'Semua-Kategori';
        }

        $category = Category::find($this->categoryFilter);
        return $category ? Str::slug($category->name) : 'Kategori-' . $this->categoryFilter;
    }
    public function exportExcel()
    {
        $categorySlug = $this->getSelectedCategoryLabel();
        $filename = 'Data-Barang-' . $categorySlug . '-' . now()->format('Ymd') . '.xlsx';

        return Excel::download(
            new ItemsExport($this->search, $this->categoryFilter),
            $filename
        );
    }

    public function exportPDF()
    {
        $items = $this->getFilteredQuery()
            ->orderBy('name', 'asc')
            ->get();

        $selectedCategory = $this->categoryFilter !== ''
            ? Category::find($this->categoryFilter)
            : null;

        $categorySlug = $this->getSelectedCategoryLabel();

        $pdf = Pdf::loadView('pdf.items-report', [
            'items' => $items,
            'date' => now()->format('d/m/Y'),
            'selectedCategory' => $selectedCategory,
            'search' => $this->search,
        ])->setPaper('a4', 'portrait');

        return response()->streamDownload(function () use ($pdf) {
            echo $pdf->stream();
        }, 'Data-Barang-' . $categorySlug . '-' . now()->format('Ymd') . '.pdf');
    }
}