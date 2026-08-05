<?php

namespace App\Exports;

use Illuminate\Support\Collection;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithStyles;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

class SalesAnalysisExport implements FromCollection, WithHeadings, WithStyles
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
                $row['date'] ?? '',
                $row['invoice_no'] ?? '',
                $row['customer_name'] ?? '',
                $row['product_name'] ?? '',
                $row['quantity'] ?? 0,
                $row['unit_price'] ?? 0,
                $row['subtotal'] ?? 0,
                $row['group_name'] ?? '',
            ];
        });
    }

    public function headings(): array
    {
        return [
            'Date',
            'Invoice Number',
            'Customer',
            'Product',
            'Quantity',
            'Unit Price',
            'Subtotal',
            'Group By',
        ];
    }

    public function styles(Worksheet $sheet)
    {
        return [
            1 => ['font' => ['bold' => true, 'size' => 12]],
        ];
    }
}
