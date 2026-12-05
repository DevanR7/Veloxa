<?php

namespace App\Exports\Sheets;

use Maatwebsite\Excel\Concerns\FromArray;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithTitle;

class ClientDataSheet implements FromArray, WithHeadings, ShouldAutoSize, WithTitle
{
    public function array(): array
    {
        return [];
    }
    public function headings(): array
    {
        return [
            'client_name',
            'email',
            'phone_numbers',
            'person_in_charge',
            'address',
            'nik',
            'npwp',
            'credit_limit',
            'branch_id',
        ];
    }

    public function title(): string
    {
        return 'Data Klien';
    }
}
