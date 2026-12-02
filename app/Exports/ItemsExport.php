<?php

namespace App\Exports;

use App\Models\Item;
use Maatwebsite\Excel\Concerns\FromQuery;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;

class ItemsExport implements FromQuery, WithHeadings, WithMapping
{
    protected string $search;
    protected string $categoryFilter;

    public function __construct(string $search = '', string $categoryFilter = '')
    {
        $this->search = $search;
        $this->categoryFilter = $categoryFilter;
    }

    public function query()
    {
        return Item::query()
            ->with('category')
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
            })
            ->orderBy('name', 'asc');
    }

    public function headings(): array
    {
        return [
            'Nama Barang',
            'Kategori',
            'Stok',
            'Satuan',
            'Min. Stok',
        ];
    }

    public function map($item): array
    {
        return [
            $item->name,
            $item->category->name ?? 'Tanpa Kategori',
            $item->stock,
            $item->unit,
            $item->min_stock,
        ];
    }
}