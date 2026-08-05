<?php

namespace App\Exports;

use Illuminate\Support\Collection;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithStyles;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

class InventoryMovementExport implements FromCollection, WithHeadings, WithStyles
{
    protected Collection $data;

    public function __construct($data)
    {
        $this->data = collect($data);
    }

    public function collection()
    {
        return $this->data->map(function ($row) {
            return [
                $row['created_at'] ?? '',
                $row['product_name'] ?? '',
                $row['sku'] ?? '',
                $row['warehouse_name'] ?? '',
                $row['type'] ?? '',
                $row['quantity'] ?? 0,
                $row['reference_id'] ?? '',
                $row['user_name'] ?? '',
                $row['notes'] ?? '',
            ];
        });
    }

    public function headings(): array
    {
        return [
            'Date',
            'Product',
            'SKU',
            'Warehouse',
            'Type',
            'Quantity',
            'Reference',
            'User',
            'Notes',
        ];
    }

    public function styles(Worksheet $sheet)
    {
        return [
            1 => ['font' => ['bold' => true, 'size' => 12]],
        ];
    }
}
