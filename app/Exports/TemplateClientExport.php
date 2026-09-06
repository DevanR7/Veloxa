<?php

namespace App\Exports;

use Maatwebsite\Excel\Concerns\WithMultipleSheets;
use App\Exports\Sheets\ClientDataSheet;
use App\Exports\Sheets\BranchInfoSheet;

class TemplateClientExport implements WithMultipleSheets
{
    public function sheets(): array
    {
        return [
            new ClientDataSheet(),
            new BranchInfoSheet(),
        ];
    }
}
