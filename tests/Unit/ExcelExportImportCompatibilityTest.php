<?php

use App\Exports\Sheets\BranchInfoSheet;
use App\Exports\Sheets\ClientDataSheet;
use App\Exports\StockCardExport;
use App\Exports\StockOpnameWorksheetExport;
use App\Exports\TemplateClientExport;
use App\Exports\TemplateProductExport;
use App\Imports\ClientImport;
use App\Imports\ProductImport;
use Maatwebsite\Excel\Excel as ExcelFormat;
use Maatwebsite\Excel\Facades\Excel;
use Tests\TestCase;

uses(TestCase::class);

it('renders TemplateProductExport as a valid xlsx binary', function () {
    $binary = Excel::raw(new TemplateProductExport(), ExcelFormat::XLSX);

    expect($binary)->toBeString()
        ->and(strlen($binary))->toBeGreaterThan(100)
        ->and(substr($binary, 0, 2))->toBe('PK');
});

it('renders ClientDataSheet as a valid xlsx binary', function () {
    $binary = Excel::raw(new ClientDataSheet(), ExcelFormat::XLSX);

    expect($binary)->toBeString()
        ->and(strlen($binary))->toBeGreaterThan(100)
        ->and(substr($binary, 0, 2))->toBe('PK');
});

it('renders StockCardExport with full PhpSpreadsheet styling as a valid xlsx binary', function () {
    $product = (object) [
        'product_code' => 'PRD-001',
        'product_name' => 'Kabel NYM 3x2.5',
        'unit' => (object) ['name' => 'Roll'],
    ];

    $rows = [
        (object) [
            'date' => '2026-12-01',
            'reference' => 'PO-001',
            'type' => 'Pembelian',
            'branch_name' => 'Pusat',
            'in' => 10,
            'out' => 0,
            'balance' => 20,
            'unit_cost' => 150000,
            'tx_value' => 1500000,
            'balance_value' => 3000000,
        ],
    ];

    $export = new StockCardExport(
        $product,
        $rows,
        10,
        20,
        1500000,
        3000000,
        '2026-12-01',
        '2026-12-05',
        'Pusat'
    );

    $binary = Excel::raw($export, ExcelFormat::XLSX);

    expect($binary)->toBeString()
        ->and(strlen($binary))->toBeGreaterThan(100)
        ->and(substr($binary, 0, 2))->toBe('PK');
});

it('renders StockOpnameWorksheetExport with formulas and styles as a valid xlsx binary', function () {
    $products = [
        [
            'code' => 'PRD-001',
            'name' => 'Kabel NYM 3x2.5',
            'unit' => 'Roll',
            'system_qty' => 25,
        ],
    ];

    $export = new StockOpnameWorksheetExport(
        $products,
        'Gudang Pusat',
        ['category' => 'Kabel', 'brand' => 'Supreme'],
        'Trois Dinamika Sentosa'
    );

    $binary = Excel::raw($export, ExcelFormat::XLSX);

    expect($binary)->toBeString()
        ->and(strlen($binary))->toBeGreaterThan(100)
        ->and(substr($binary, 0, 2))->toBe('PK');
});

it('enforces Laravel-Excel v4 strict return type signatures on exports and imports', function () {
    $stockCardStyles = (new ReflectionMethod(StockCardExport::class, 'styles'))->getReturnType();
    $opnameStyles = (new ReflectionMethod(StockOpnameWorksheetExport::class, 'styles'))->getReturnType();
    $branchCollection = (new ReflectionMethod(BranchInfoSheet::class, 'collection'))->getReturnType();
    $clientImportModel = (new ReflectionMethod(ClientImport::class, 'model'))->getReturnType();
    $productImportModel = (new ReflectionMethod(ProductImport::class, 'model'))->getReturnType();

    expect((string) $stockCardStyles)->toBe('array')
        ->and((string) $opnameStyles)->toBe('array')
        ->and((string) $branchCollection)->toBe(\Illuminate\Support\Collection::class)
        ->and((string) $clientImportModel)->toBe('?' . \Illuminate\Database\Eloquent\Model::class)
        ->and((string) $productImportModel)->toBe('?' . \Illuminate\Database\Eloquent\Model::class)
        ->and(in_array(\Maatwebsite\Excel\Concerns\FromArray::class, class_implements(TemplateProductExport::class), true))->toBeTrue()
        ->and(in_array(\Maatwebsite\Excel\Concerns\FromArray::class, class_implements(ClientDataSheet::class), true))->toBeTrue()
        ->and(in_array(\Maatwebsite\Excel\Concerns\Export::class, class_implements(TemplateClientExport::class), true))->toBeTrue();
});

it('returns null from ClientImport and ProductImport when required name column is empty', function () {
    expect((new ClientImport())->model(['client_name' => '']))->toBeNull()
        ->and((new ProductImport())->model(['product_name' => '']))->toBeNull();
});
