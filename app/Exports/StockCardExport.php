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

class StockCardExport implements FromArray, WithStyles, ShouldAutoSize, WithTitle
{
    protected $product;
    protected $stockCardData;
    protected $openingStock;
    protected $endingStock;
    protected $openingValue;
    protected $endingValue;
    protected $startDate;
    protected $endDate;
    protected $branchName;
    protected $companyName;

    public function __construct(
        $product,
        $stockCardData,
        $openingStock,
        $endingStock,
        $openingValue,
        $endingValue,
        $startDate,
        $endDate,
        $branchName,
        $companyName = 'TROIS DINAMIKA SENTOSA'
    ) {
        $this->product = $product;
        $this->stockCardData = $stockCardData;
        $this->openingStock = (float) $openingStock;
        $this->endingStock = (float) $endingStock;
        $this->openingValue = (float) $openingValue;
        $this->endingValue = (float) $endingValue;
        $this->startDate = $startDate;
        $this->endDate = $endDate;
        $this->branchName = $branchName;
        $this->companyName = $companyName;
    }

    public function title(): string
    {
        return 'Kartu Stok';
    }

    public function array(): array
    {
        $unitName = $this->product->unit ? $this->product->unit->name : 'Pcs';
        $formattedStart = Carbon::parse($this->startDate)->format('d/m/Y');
        $formattedEnd = Carbon::parse($this->endDate)->format('d/m/Y');

        $rows = [];

        // Row 1: Company Name
        $rows[] = [strtoupper($this->companyName)];
        // Row 2: Document Title
        $rows[] = ['LAPORAN KARTU STOK PERSEDIAAN'];
        // Row 3: Scope Info
        $rows[] = ['Lokasi / Gudang: ' . $this->branchName, '', '', '', '', 'Periode: ' . $formattedStart . ' s/d ' . $formattedEnd];
        // Row 4: Product Info
        $rows[] = [
            'Kode: ' . ($this->product->product_code ?? '-'),
            'Nama: ' . $this->product->product_name,
            '',
            'Satuan: ' . $unitName,
            '',
            'Dicetak: ' . date('d/m/Y H:i')
        ];
        // Row 5: Empty separator
        $rows[] = [];

        // Row 6: Table Header
        $rows[] = [
            'NO',
            'TANGGAL',
            'NO. REFERENSI',
            'TIPE MUTASI',
            'GUDANG / CABANG',
            'MASUK (IN)',
            'KELUAR (OUT)',
            'SALDO QTY',
            'HPP / UNIT (RP)',
            'NILAI MUTASI (RP)',
            'VALUASI AKHIR (RP)',
        ];

        // Row 7: Saldo Awal
        $rows[] = [
            '',
            $formattedStart,
            '-',
            'SALDO AWAL',
            $this->branchName,
            0,
            0,
            $this->openingStock,
            0,
            0,
            $this->openingValue,
        ];

        $no = 1;
        $totalIn = 0;
        $totalOut = 0;

        foreach ($this->stockCardData as $item) {
            $totalIn += $item->in;
            $totalOut += $item->out;
            $dateStr = Carbon::parse($item->date)->format('d/m/Y');
            $branch = !empty($item->branch_name) ? $item->branch_name : $this->branchName;

            $rows[] = [
                $no++,
                $dateStr,
                $item->reference,
                $item->type,
                $branch,
                $item->in > 0 ? (float) $item->in : 0,
                $item->out > 0 ? (float) $item->out : 0,
                (float) $item->balance,
                (float) $item->unit_cost,
                (float) $item->tx_value,
                (float) $item->balance_value,
            ];
        }

        // Summary Row: Saldo Akhir
        $rows[] = [
            '',
            $formattedEnd,
            'TOTAL / SALDO AKHIR',
            'SALDO AKHIR PERIODE',
            $this->branchName,
            $totalIn,
            $totalOut,
            $this->endingStock,
            0,
            0,
            $this->endingValue,
        ];

        return $rows;
    }

    public function styles(Worksheet $sheet): array
    {
        $lastRow = count($this->array());

        // Header Document Styles
        $sheet->mergeCells('A1:K1');
        $sheet->mergeCells('A2:K2');

        $sheet->getStyle('A1')->getFont()->setBold(true)->setSize(14)->getColor()->setRGB('0F172A');
        $sheet->getStyle('A2')->getFont()->setBold(true)->setSize(12)->getColor()->setRGB('0369A1');
        $sheet->getStyle('A3:K4')->getFont()->setSize(9)->getColor()->setRGB('475569');

        // Table Header (Row 6)
        $sheet->getRowDimension(6)->setRowHeight(26);
        $headerRange = 'A6:K6';
        $sheet->getStyle($headerRange)->applyFromArray([
            'font' => [
                'bold' => true,
                'color' => ['rgb' => 'FFFFFF'],
                'size' => 9,
            ],
            'alignment' => [
                'horizontal' => Alignment::HORIZONTAL_CENTER,
                'vertical' => Alignment::VERTICAL_CENTER,
            ],
            'fill' => [
                'fillType' => Fill::FILL_SOLID,
                'startColor' => ['rgb' => '0F172A'],
            ],
        ]);

        // Specific sub-color for IN/OUT/SALDO columns in header
        $sheet->getStyle('F6')->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setRGB('065F46'); // Emerald
        $sheet->getStyle('G6')->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setRGB('9F1239'); // Rose
        $sheet->getStyle('H6')->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setRGB('0369A1'); // Sky
        $sheet->getStyle('K6')->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setRGB('0369A1'); // Sky

        // Saldo Awal Row (Row 7)
        $sheet->getStyle('A7:K7')->applyFromArray([
            'font' => ['bold' => true, 'size' => 9],
            'fill' => [
                'fillType' => Fill::FILL_SOLID,
                'startColor' => ['rgb' => 'FEF3C7'], // Amber-100
            ],
        ]);

        // Data Rows styling & borders
        $dataRange = 'A6:K' . $lastRow;
        $sheet->getStyle($dataRange)->applyFromArray([
            'borders' => [
                'allBorders' => [
                    'borderStyle' => Border::BORDER_THIN,
                    'color' => ['rgb' => 'CBD5E1'],
                ],
            ],
        ]);

        // Alignments & Number formats
        $sheet->getStyle('A7:A' . $lastRow)->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
        $sheet->getStyle('B7:B' . $lastRow)->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
        $sheet->getStyle('C7:C' . $lastRow)->getAlignment()->setHorizontal(Alignment::HORIZONTAL_LEFT);
        $sheet->getStyle('D7:D' . $lastRow)->getAlignment()->setHorizontal(Alignment::HORIZONTAL_LEFT);
        $sheet->getStyle('E7:E' . $lastRow)->getAlignment()->setHorizontal(Alignment::HORIZONTAL_LEFT);

        // Qty & Currency Formats
        $sheet->getStyle('F7:H' . $lastRow)->getNumberFormat()->setFormatCode('#,##0');
        $sheet->getStyle('F7:H' . $lastRow)->getAlignment()->setHorizontal(Alignment::HORIZONTAL_RIGHT);

        $sheet->getStyle('I7:K' . $lastRow)->getNumberFormat()->setFormatCode('"Rp "#,##0');
        $sheet->getStyle('I7:K' . $lastRow)->getAlignment()->setHorizontal(Alignment::HORIZONTAL_RIGHT);

        // Zebra rows for data
        for ($r = 8; $r < $lastRow; $r++) {
            if ($r % 2 === 0) {
                $sheet->getStyle('A' . $r . ':K' . $r)->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setRGB('F8FAFC');
            }
            $sheet->getStyle('F' . $r)->getFont()->getColor()->setRGB('059669'); // Green for IN
            $sheet->getStyle('G' . $r)->getFont()->getColor()->setRGB('E11D48'); // Red for OUT
            $sheet->getStyle('H' . $r)->getFont()->setBold(true);
            $sheet->getStyle('K' . $r)->getFont()->setBold(true)->getColor()->setRGB('0369A1');
        }

        // Summary Row (Last Row)
        $sheet->getRowDimension($lastRow)->setRowHeight(24);
        $sheet->getStyle('A' . $lastRow . ':K' . $lastRow)->applyFromArray([
            'font' => [
                'bold' => true,
                'size' => 10,
                'color' => ['rgb' => '0369A1'],
            ],
            'fill' => [
                'fillType' => Fill::FILL_SOLID,
                'startColor' => ['rgb' => 'E0F2FE'], // Sky-100
            ],
            'borders' => [
                'top' => [
                    'borderStyle' => Border::BORDER_THIN,
                    'color' => ['rgb' => '0284C7'],
                ],
                'bottom' => [
                    'borderStyle' => Border::BORDER_DOUBLE,
                    'color' => ['rgb' => '0284C7'],
                ],
            ],
            'alignment' => [
                'vertical' => Alignment::VERTICAL_CENTER,
            ],
        ]);

        return [];
    }
}
