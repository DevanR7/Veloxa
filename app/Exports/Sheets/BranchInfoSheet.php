<?php

namespace App\Exports\Sheets;

use App\Models\Branch;
use Illuminate\Support\Collection;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithTitle;

class BranchInfoSheet implements FromCollection, WithHeadings, ShouldAutoSize, WithTitle
{
    public function collection(): Collection
    {
        return Branch::select('id', 'name', 'code', 'is_hq')
            ->orderBy('is_hq', 'desc')
            ->orderBy('name')
            ->get()
            ->map(function ($branch) {
                return [
                    'branch_id' => $branch->id,
                    'branch_name' => $branch->name,
                    'branch_code' => $branch->code,
                    'type' => $branch->is_hq ? 'Pusat (HQ)' : 'Cabang',
                ];
            });
    }

    public function headings(): array
    {
        return [
            'ID Cabang (Masukkan ke kolom branch_id)',
            'Nama Cabang',
            'Kode Cabang',
            'Tipe',
        ];
    }

    public function title(): string
    {
        return 'Referensi Cabang';
    }
}
