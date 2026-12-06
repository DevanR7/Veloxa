<?php

namespace App\Exports;

use Maatwebsite\Excel\Concerns\FromArray;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;

class TemplateProductExport implements FromArray, WithHeadings, ShouldAutoSize
{
    public function array(): array
    {
        return [];
    }
    public function headings(): array
    {
        return [
            'product_code',
            'product_name',
            'category_id',    
            'brand_id', 
            'supplier_id', 
            'unit_id',     
            'purchase_price',
            'selling_price',
            'stock_quantity',
            'description',
            'is_active',
            'reorder_point'
        ];
    }
}
