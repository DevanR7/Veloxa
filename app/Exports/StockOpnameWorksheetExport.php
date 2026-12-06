<?php

namespace App\Exports;

use Maatwebsite\Excel\Concerns\FromArray;
use Maatwebsite\Excel\Concerns\WithStyles;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithTitle;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use Carbon\Carbon;

class StockOpnameWorksheetExport implements FromArray, WithStyles, ShouldAutoSize, WithTitle
{
    protected $products;
    protected $branchName;
    protected $filterInfo;
    protected $companyName;

    public function __construct($products, $branchName, $filterInfo = [], $companyName = '')
    {
        $this->products = is_array($products) ? collect($products) : $products;
        $this->branchName = $branchName;
        $this->filterInfo = $filterInfo;
        $this->companyName = $companyName;
    }

    public function title(): string
    {
        return 'Lembar Kerja Opname';
    }

    public function array(): array
    {
        $rows = [];
        $categoryName = $this->filterInfo['category'] ?? 'Semua';
        $brandName = $this->filterInfo['brand'] ?? 'Semua';
        $batchInfo = $this->filterInfo['batch_info'] ?? null;
        $printDate = Carbon::now()->translatedFormat('d F Y, H:i') . ' WIB';
        $totalCount = count($this->products);

        // Row 1: Company Header
        if ($this->companyName) {
            $rows[] = [strtoupper($this->companyName)];
        } else {
            $rows[] = ['LEMBAR KERJA STOCK OPNAME FISIK'];
        }

        // Row 2: Document Title
        $rows[] = ['DOKUMEN LEMBAR KERJA STOCK OPNAME FISIK'];

        // Row 3: Metadata 1
        $rows[] = [
            'Lokasi / Gudang: ' . $this->branchName,
            '',
            '',
            '',
            'Waktu Cetak: ' . $printDate,
            '',
            'Petugas: ..........................'
        ];

        // Row 4: Metadata 2
        $rows[] = [
            'Kategori: ' . $categoryName,
            '',
            'Merek: ' . $brandName,
            '',
            'Total Item: ' . $totalCount . ' SKU' . ($batchInfo ? ' [' . $batchInfo . ']' : ''),
            '',
            'Saksi: ..........................'
        ];

        // Row 5: Empty space
        $rows[] = [];

        // Row 6: Table Header
        $rows[] = [
            'NO',
            'KODE SKU',
            'NAMA PRODUK & SPESIFIKASI',
            'SATUAN',
            'STOK BUKU',
            'HITUNG FISIK',
            'SELISIH',
            'CATATAN FISIK / KONDISI BARANG'
        ];

        // Row 7+: Product Rows
        $no = 1;
        $rowIndex = 7;
        foreach ($this->products as $item) {
            $code = is_array($item) ? ($item['code'] ?? '-') : ($item->code ?? '-');
            $name = is_array($item) ? ($item['name'] ?? '-') : ($item->name ?? '-');
            $unit = is_array($item) ? ($item['unit'] ?? 'Pcs') : ($item->unit ?? 'Pcs');
            $systemQty = (float) (is_array($item) ? ($item['system_qty'] ?? 0) : ($item->system_qty ?? 0));

            $rows[] = [
                $no++,
                $code,
                $name,
                $unit,
                $systemQty,
                null, // Empty for physical input
                '=IF(ISBLANK(F' . $rowIndex . '),"",F' . $rowIndex . '-E' . $rowIndex . ')',
                ''
            ];
            $rowIndex++;
        }

        // Summary row at the end
        $rows[] = [
            '',
            'TOTAL / REKAPITULASI',
            'Total ' . $totalCount . ' SKU Produk Terdata',
            '',
            '=SUM(E7:E' . ($rowIndex - 1) . ')',
            '=IF(COUNT(F7:F' . ($rowIndex - 1) . ')>0,SUM(F7:F' . ($rowIndex - 1) . '),"-")',
            '=IF(COUNT(F7:F' . ($rowIndex - 1) . ')>0,F' . $rowIndex . '-E' . $rowIndex . ',"-")',
            ''
        ];

        return $rows;
    }

    public function styles(Worksheet $sheet): array
    {
        $data = $this->array();
        $lastRow = count($data);

        // Header Title
        $sheet->mergeCells('A1:H1');
        $sheet->mergeCells('A2:H2');
        $sheet->getStyle('A1')->getFont()->setBold(true)->setSize(13)->getColor()->setRGB('0F172A');
        $sheet->getStyle('A2')->getFont()->setBold(true)->setSize(11)->getColor()->setRGB('334155');

        // Metadata rows
        $sheet->getStyle('A3:H4')->getFont()->setSize(9)->getColor()->setRGB('475569');

        // Table Header (Row 6)
        $sheet->getRowDimension(6)->setRowHeight(25);
        $headerRange = 'A6:H6';
        $sheet->getStyle($headerRange)->applyFromArray([
            'font' => [
                'bold' => true,
                'color' => ['rgb' => '0F172A'],
                'size' => 9,
            ],
            'alignment' => [
                'horizontal' => Alignment::HORIZONTAL_CENTER,
                'vertical' => Alignment::VERTICAL_CENTER,
            ],
            'fill' => [
                'fillType' => Fill::FILL_SOLID,
                'startColor' => ['rgb' => 'F1F5F9'], // Light clean gray
            ],
            'borders' => [
                'allBorders' => [
                    'borderStyle' => Border::BORDER_THIN,
                    'color' => ['rgb' => '64748B'],
                ],
            ],
        ]);

        // Specific highlight for HITUNG FISIK header (fillable column)
        $sheet->getStyle('F6')->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setRGB('FEF08A'); // Soft yellow highlight

        // Data Rows Table Borders
        if ($lastRow >= 7) {
            $tableRange = 'A6:H' . $lastRow;
            $sheet->getStyle($tableRange)->applyFromArray([
                'borders' => [
                    'allBorders' => [
                        'borderStyle' => Border::BORDER_THIN,
                        'color' => ['rgb' => 'CBD5E1'],
                    ],
                ],
            ]);

            // Alignment & Formatting
            $sheet->getStyle('A7:A' . $lastRow)->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
            $sheet->getStyle('B7:B' . ($lastRow - 1))->getFont()->setBold(true)->setSize(9);
            $sheet->getStyle('D7:D' . $lastRow)->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);

            // Numbers
            $sheet->getStyle('E7:G' . $lastRow)->getNumberFormat()->setFormatCode('#,##0');
            $sheet->getStyle('E7:G' . $lastRow)->getAlignment()->setHorizontal(Alignment::HORIZONTAL_RIGHT);

            // Soft tint for input cells (Column F) to clearly show staff where to write/type
            $sheet->getStyle('F7:F' . ($lastRow - 1))->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setRGB('FEFCE8'); // Light pastel yellow

            // Summary Row (Last Row)
            $sheet->getRowDimension($lastRow)->setRowHeight(22);
            $sheet->getStyle('A' . $lastRow . ':H' . $lastRow)->applyFromArray([
                'font' => [
                    'bold' => true,
                    'size' => 9.5,
                    'color' => ['rgb' => '0F172A'],
                ],
                'fill' => [
                    'fillType' => Fill::FILL_SOLID,
                    'startColor' => ['rgb' => 'F1F5F9'],
                ],
                'borders' => [
                    'allBorders' => [
                        'borderStyle' => Border::BORDER_THIN,
                        'color' => ['rgb' => '64748B'],
                    ],
                ],
            ]);
        }

        return [];
    }
}
