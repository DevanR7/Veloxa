<?php

namespace App\Services;

use TCPDF;
use Carbon\Carbon;
use Illuminate\Support\Facades\Log;
use App\Models\Setting;

class ReportPdfService
{
    /**
     * Helper to create standard TCPDF instance
     */
    private function createPdf($orientation = 'P', $title = 'Laporan')
    {
        $pdf = new TCPDF($orientation, 'mm', 'A4', true, 'UTF-8', false);

        // Document Information
        $pdf->SetCreator(PDF_CREATOR);
        $pdf->SetAuthor('Sistem ERP Trois Dinamika Sentosa');
        $pdf->SetTitle($title);

        // Remove default header/footer
        $pdf->setPrintHeader(false);
        $pdf->setPrintFooter(false);

        // Margins
        $pdf->SetMargins(15, 15, 15);
        $pdf->SetAutoPageBreak(TRUE, 15);

        // Font
        $pdf->SetFont('helvetica', '', 10);

        return $pdf;
    }

    private function drawHeader($pdf, $title, $subtitle, $branchName)
    {
        $pdf->SetFont('helvetica', 'B', 14);
        $pdf->Cell(0, 8, $title, 0, 1, 'C');
        
        $pdf->SetFont('helvetica', '', 10);
        $pdf->Cell(0, 6, $subtitle, 0, 1, 'C');
        
        $pdf->SetFont('helvetica', 'I', 10);
        $pdf->Cell(0, 6, 'Cabang: ' . $branchName, 0, 1, 'C');
        
        $pdf->Ln(5);
        
        // Draw line
        $pdf->Line(15, $pdf->GetY(), $pdf->GetPageWidth() - 15, $pdf->GetY());
        $pdf->Ln(5);
    }

    /**
     * Generate General Ledger PDF
     */
    public function generateGeneralLedgerPdf($journalEntries, $branchName, $startDate = null, $endDate = null)
    {
        $pdf = $this->createPdf('L', 'Laporan Buku Besar');
        $pdf->AddPage();

        $subtitle = 'Periode: ' . ($startDate ?? 'Awal') . ' s/d ' . ($endDate ?? 'Akhir');
        $this->drawHeader($pdf, 'Laporan Buku Besar (General Ledger)', $subtitle, $branchName);

        $html = '<table border="1" cellpadding="2">';
        $html .= '<tr style="background-color:#f0f0f0; font-weight:bold; text-align:center;">';
        $html .= '<th width="9%">Tanggal</th>';
        $html .= '<th width="9%">ID Jurnal</th>';
        $html .= '<th width="10%">Ref / Doc</th>';
        $html .= '<th width="17%">Akun</th>';
        $html .= '<th width="29%">Keterangan</th>';
        $html .= '<th width="13%">Debit</th>';
        $html .= '<th width="13%">Kredit</th>';
        $html .= '</tr>';
        
        $totalDebit = 0;
        $totalCredit = 0;

        foreach ($journalEntries as $entry) {
            $date = Carbon::parse($entry->entry_date)->format('Y-m-d');
            $ref = $entry->reference_id ? 'REF-' . $entry->reference_id : '-';
            $acc = $entry->account ? $entry->account->account_number : '-';
            $desc = $entry->description;
            $debit = number_format($entry->debit, 0, ',', '.');
            $credit = number_format($entry->credit, 0, ',', '.');
            
            $totalDebit += $entry->debit;
            $totalCredit += $entry->credit;

            $html .= '<tr>';
            $html .= '<td width="9%" align="center">' . $date . '</td>';
            $html .= '<td width="9%" align="center">' . ($entry->journal_group_id ?? '-') . '</td>';
            $html .= '<td width="10%" align="center">' . $ref . '</td>';
            $html .= '<td width="17%">' . $acc . '</td>';
            $html .= '<td width="29%">' . $desc . '</td>';
            $html .= '<td width="13%" align="right">' . $debit . '</td>';
            $html .= '<td width="13%" align="right">' . $credit . '</td>';
            $html .= '</tr>';
        }

        $html .= '<tr style="background-color:#f0f0f0; font-weight:bold;">';
        $html .= '<td colspan="5" align="right">TOTAL</td>';
        $html .= '<td align="right">' . number_format($totalDebit, 0, ',', '.') . '</td>';
        $html .= '<td align="right">' . number_format($totalCredit, 0, ',', '.') . '</td>';
        $html .= '</tr>';
        $html .= '</table>';

        $pdf->writeHTML($html, true, false, false, false, '');

        return $pdf;
    }

    /**
     * Generate Aging Schedule PDF
     */
    public function generateAgingSchedulePdf($arAging, $apAging, $branchName)
    {
        $pdf = $this->createPdf('L', 'Laporan Umur Piutang & Hutang');
        $pdf->AddPage();

        $this->drawHeader($pdf, 'Laporan Umur Piutang & Hutang (Aging Schedule)', 'Per Tanggal: ' . date('d M Y'), $branchName);

        // --- AR AGING ---
        $pdf->SetFont('helvetica', 'B', 12);
        $pdf->Cell(0, 10, 'Jadwal Umur Piutang Klien (Accounts Receivable)', 0, 1, 'L');
        $pdf->SetFont('helvetica', '', 9);

        // Summary AR
        $pdf->Cell(0, 6, 'Lancar: Rp ' . number_format($arAging['current'], 0, ',', '.') . 
                         ' | 1-30 Hari: Rp ' . number_format($arAging['1_30'], 0, ',', '.') . 
                         ' | 31-60 Hari: Rp ' . number_format($arAging['31_60'], 0, ',', '.'), 0, 1);
        $pdf->Cell(0, 6, '61-90 Hari: Rp ' . number_format($arAging['61_90'], 0, ',', '.') . 
                         ' | >90 Hari: Rp ' . number_format($arAging['90_plus'], 0, ',', '.') . 
                         ' | TOTAL: Rp ' . number_format($arAging['total'], 0, ',', '.'), 0, 1);
        $pdf->Ln(3);

        $htmlAr = '<table border="1" cellpadding="2">';
        $htmlAr .= '<tr style="background-color:#f0f0f0; font-weight:bold; text-align:center;">';
        $htmlAr .= '<th width="16%">No. Invoice</th>';
        $htmlAr .= '<th width="22%">Klien</th>';
        $htmlAr .= '<th width="12%">Cabang</th>';
        $htmlAr .= '<th width="11%">Tgl Transaksi</th>';
        $htmlAr .= '<th width="11%">Jatuh Tempo</th>';
        $htmlAr .= '<th width="14%">Keterlambatan (Hari)</th>';
        $htmlAr .= '<th width="14%">Sisa Tagihan</th>';
        $htmlAr .= '</tr>';
        
        if (empty($arAging['details'])) {
            $htmlAr .= '<tr><td colspan="7" align="center">Tidak ada piutang jatuh tempo.</td></tr>';
        } else {
            foreach ($arAging['details'] as $item) {
                $daysOverdue = $item['days_overdue'] <= 0 ? 'Belum Jatuh Tempo' : $item['days_overdue'] . ' Hari';
                $amount = number_format($item['amount'], 0, ',', '.');
                $htmlAr .= '<tr>';
                $htmlAr .= '<td width="16%">' . $item['number'] . '</td>';
                $htmlAr .= '<td width="22%">' . $item['party'] . '</td>';
                $htmlAr .= '<td width="12%" align="center">' . $item['branch_name'] . '</td>';
                $htmlAr .= '<td width="11%" align="center">' . $item['date'] . '</td>';
                $htmlAr .= '<td width="11%" align="center">' . $item['due_date'] . '</td>';
                $htmlAr .= '<td width="14%" align="center">' . $daysOverdue . '</td>';
                $htmlAr .= '<td width="14%" align="right">' . $amount . '</td>';
                $htmlAr .= '</tr>';
            }
        }
        $htmlAr .= '</table>';
        
        $pdf->writeHTML($htmlAr, true, false, false, false, '');
        $pdf->Ln(10);

        // --- AP AGING ---
        $pdf->SetFont('helvetica', 'B', 12);
        $pdf->Cell(0, 10, 'Jadwal Umur Hutang Supplier (Accounts Payable)', 0, 1, 'L');
        $pdf->SetFont('helvetica', '', 9);

        // Summary AP
        $pdf->Cell(0, 6, 'Lancar: Rp ' . number_format($apAging['current'], 0, ',', '.') . 
                         ' | 1-30 Hari: Rp ' . number_format($apAging['1_30'], 0, ',', '.') . 
                         ' | 31-60 Hari: Rp ' . number_format($apAging['31_60'], 0, ',', '.'), 0, 1);
        $pdf->Cell(0, 6, '61-90 Hari: Rp ' . number_format($apAging['61_90'], 0, ',', '.') . 
                         ' | >90 Hari: Rp ' . number_format($apAging['90_plus'], 0, ',', '.') . 
                         ' | TOTAL: Rp ' . number_format($apAging['total'], 0, ',', '.'), 0, 1);
        $pdf->Ln(3);

        $htmlAp = '<table border="1" cellpadding="2">';
        $htmlAp .= '<tr style="background-color:#f0f0f0; font-weight:bold; text-align:center;">';
        $htmlAp .= '<th width="16%">No. PO/Dokumen</th>';
        $htmlAp .= '<th width="22%">Supplier</th>';
        $htmlAp .= '<th width="12%">Cabang</th>';
        $htmlAp .= '<th width="11%">Tgl Transaksi</th>';
        $htmlAp .= '<th width="11%">Jatuh Tempo</th>';
        $htmlAp .= '<th width="14%">Keterlambatan (Hari)</th>';
        $htmlAp .= '<th width="14%">Sisa Tagihan</th>';
        $htmlAp .= '</tr>';
        
        if (empty($apAging['details'])) {
            $htmlAp .= '<tr><td colspan="7" align="center">Tidak ada hutang jatuh tempo.</td></tr>';
        } else {
            foreach ($apAging['details'] as $item) {
                $daysOverdue = $item['days_overdue'] <= 0 ? 'Belum Jatuh Tempo' : $item['days_overdue'] . ' Hari';
                $amount = number_format($item['amount'], 0, ',', '.');
                $htmlAp .= '<tr>';
                $htmlAp .= '<td width="16%">' . $item['number'] . '</td>';
                $htmlAp .= '<td width="22%">' . $item['party'] . '</td>';
                $htmlAp .= '<td width="12%" align="center">' . $item['branch_name'] . '</td>';
                $htmlAp .= '<td width="11%" align="center">' . $item['date'] . '</td>';
                $htmlAp .= '<td width="11%" align="center">' . $item['due_date'] . '</td>';
                $htmlAp .= '<td width="14%" align="center">' . $daysOverdue . '</td>';
                $htmlAp .= '<td width="14%" align="right">' . $amount . '</td>';
                $htmlAp .= '</tr>';
            }
        }
        $htmlAp .= '</table>';
        
        $pdf->writeHTML($htmlAp, true, false, false, false, '');

        return $pdf;
    }

    /**
     * Generate Financial Report PDF (Laba Rugi, Neraca, Arus Kas)
     */
    public function generateFinancialReportPdf($data, $branchName)
    {
        $pdf = $this->createPdf('P', 'Laporan Keuangan');
        
        $this->printLabaRugi($pdf, $data, $branchName);
        $this->printNeraca($pdf, $data, $branchName);
        $this->printArusKas($pdf, $data, $branchName);

        return $pdf;
    }

    private function printLabaRugi($pdf, $data, $branchName)
    {
        $pdf->AddPage();
        $subtitle = 'Periode: ' . $data['startDate'] . ' s/d ' . $data['endDate'];
        $this->drawHeader($pdf, 'Laporan Laba Rugi', $subtitle, $branchName);

        $html = '<table cellpadding="4">';
        // PENDAPATAN
        $html .= '<tr><td colspan="2" style="border-bottom:1px solid #000; font-weight:bold;">Pendapatan</td></tr>';
        foreach ($data['labaRugi_pendapatan'] as $acc) {
            $html .= '<tr>';
            $html .= '<td width="70%">&nbsp;&nbsp;&nbsp;' . $acc->account_number . ' - ' . $acc->account_name . '</td>';
            $html .= '<td width="30%" align="right">' . number_format($acc->total_credit - $acc->total_debit, 0, ',', '.') . '</td>';
            $html .= '</tr>';
        }
        $html .= '<tr>';
        $html .= '<td style="border-top:1px solid #000; text-align:right; font-weight:bold;">Total Pendapatan</td>';
        $html .= '<td style="border-top:1px solid #000; text-align:right; font-weight:bold;">' . number_format($data['totalPendapatan'], 0, ',', '.') . '</td>';
        $html .= '</tr>';
        
        // HPP
        $html .= '<tr><td colspan="2" style="border-bottom:1px solid #000; font-weight:bold;"><br>Harga Pokok Penjualan (HPP)</td></tr>';
        foreach ($data['labaRugi_hpp'] as $acc) {
            $html .= '<tr>';
            $html .= '<td width="70%">&nbsp;&nbsp;&nbsp;' . $acc->account_number . ' - ' . $acc->account_name . '</td>';
            $html .= '<td width="30%" align="right">' . number_format($acc->total_debit - $acc->total_credit, 0, ',', '.') . '</td>';
            $html .= '</tr>';
        }
        $html .= '<tr>';
        $html .= '<td style="border-top:1px solid #000; text-align:right; font-weight:bold;">Total HPP</td>';
        $html .= '<td style="border-top:1px solid #000; text-align:right; font-weight:bold;">(' . number_format($data['totalHPP'], 0, ',', '.') . ')</td>';
        $html .= '</tr>';

        // LABA KOTOR
        $html .= '<tr style="background-color:#f0f0f0;">';
        $html .= '<td style="border:1px solid #000; font-weight:bold;">LABA KOTOR</td>';
        $html .= '<td style="border:1px solid #000; text-align:right; font-weight:bold;">' . number_format($data['labaKotor'], 0, ',', '.') . '</td>';
        $html .= '</tr>';

        // BEBAN
        $html .= '<tr><td colspan="2" style="border-bottom:1px solid #000; font-weight:bold;"><br>Beban Operasional</td></tr>';
        foreach ($data['labaRugi_beban'] as $acc) {
            $html .= '<tr>';
            $html .= '<td width="70%">&nbsp;&nbsp;&nbsp;' . $acc->account_number . ' - ' . $acc->account_name . '</td>';
            $html .= '<td width="30%" align="right">' . number_format($acc->total_debit - $acc->total_credit, 0, ',', '.') . '</td>';
            $html .= '</tr>';
        }
        $html .= '<tr>';
        $html .= '<td style="border-top:1px solid #000; text-align:right; font-weight:bold;">Total Beban Operasional</td>';
        $html .= '<td style="border-top:1px solid #000; text-align:right; font-weight:bold;">(' . number_format($data['totalBeban'], 0, ',', '.') . ')</td>';
        $html .= '</tr>';

        // LABA BERSIH
        $html .= '<tr style="background-color:#dce6ff;">';
        $html .= '<td style="border:1px solid #000; font-weight:bold;">LABA BERSIH (NET INCOME)</td>';
        $html .= '<td style="border:1px solid #000; text-align:right; font-weight:bold;">' . number_format($data['labaBersih'], 0, ',', '.') . '</td>';
        $html .= '</tr>';
        $html .= '</table>';

        $pdf->writeHTML($html, true, false, false, false, '');
    }

    private function printNeraca($pdf, $data, $branchName)
    {
        $pdf->AddPage();
        $subtitle = 'Per Tanggal: ' . $data['endDate'];
        $this->drawHeader($pdf, 'Laporan Neraca', $subtitle, $branchName);

        $html = '<table cellpadding="4">';
        // ASET
        $html .= '<tr><td colspan="2" style="border-bottom:1px solid #000; font-weight:bold;">ASET</td></tr>';
        foreach ($data['neraca_aset'] as $acc) {
            $html .= '<tr>';
            $html .= '<td width="70%">&nbsp;&nbsp;&nbsp;' . $acc->account_number . ' - ' . $acc->account_name . '</td>';
            $html .= '<td width="30%" align="right">' . number_format($acc->balance, 0, ',', '.') . '</td>';
            $html .= '</tr>';
        }
        $html .= '<tr>';
        $html .= '<td style="border-top:1px solid #000; text-align:right; font-weight:bold;">TOTAL ASET</td>';
        $html .= '<td style="border-top:1px solid #000; text-align:right; font-weight:bold;">' . number_format($data['totalAset'], 0, ',', '.') . '</td>';
        $html .= '</tr>';

        // LIABILITAS
        $html .= '<tr><td colspan="2" style="border-bottom:1px solid #000; font-weight:bold;"><br>LIABILITAS & EKUITAS</td></tr>';
        $html .= '<tr><td colspan="2" style="font-weight:bold;">Liabilitas</td></tr>';
        foreach ($data['neraca_liabilitas'] as $acc) {
            $html .= '<tr>';
            $html .= '<td width="70%">&nbsp;&nbsp;&nbsp;' . $acc->account_number . ' - ' . $acc->account_name . '</td>';
            $html .= '<td width="30%" align="right">' . number_format($acc->balance, 0, ',', '.') . '</td>';
            $html .= '</tr>';
        }
        $html .= '<tr>';
        $html .= '<td style="border-top:1px solid #000; text-align:right; font-weight:bold;">Total Liabilitas</td>';
        $html .= '<td style="border-top:1px solid #000; text-align:right; font-weight:bold;">' . number_format($data['totalLiabilitas'], 0, ',', '.') . '</td>';
        $html .= '</tr>';

        // EKUITAS
        $html .= '<tr><td colspan="2" style="font-weight:bold;"><br>Ekuitas</td></tr>';
        foreach ($data['neraca_ekuitas_non_pl'] as $acc) {
            $html .= '<tr>';
            $html .= '<td width="70%">&nbsp;&nbsp;&nbsp;' . $acc->account_number . ' - ' . $acc->account_name . '</td>';
            $html .= '<td width="30%" align="right">' . number_format($acc->balance, 0, ',', '.') . '</td>';
            $html .= '</tr>';
        }
        // Laba rugi tahun berjalan
        $html .= '<tr>';
        $html .= '<td width="70%">&nbsp;&nbsp;&nbsp;Laba Rugi Tahun Berjalan</td>';
        $html .= '<td width="30%" align="right">' . number_format($data['ekuitas_labaRugiAkumulasi'], 0, ',', '.') . '</td>';
        $html .= '</tr>';
        
        $html .= '<tr>';
        $html .= '<td style="border-top:1px solid #000; text-align:right; font-weight:bold;">Total Ekuitas</td>';
        $html .= '<td style="border-top:1px solid #000; text-align:right; font-weight:bold;">' . number_format($data['totalEkuitas'], 0, ',', '.') . '</td>';
        $html .= '</tr>';

        $html .= '<tr style="background-color:#f0f0f0;">';
        $html .= '<td style="border:1px solid #000; font-weight:bold;">TOTAL LIABILITAS & EKUITAS</td>';
        $html .= '<td style="border:1px solid #000; text-align:right; font-weight:bold;">' . number_format($data['totalLiabilitasDanEkuitas'], 0, ',', '.') . '</td>';
        $html .= '</tr>';
        $html .= '</table>';

        $pdf->writeHTML($html, true, false, false, false, '');
    }

    private function printArusKas($pdf, $data, $branchName)
    {
        $pdf->AddPage();
        $subtitle = 'Periode: ' . $data['startDate'] . ' s/d ' . $data['endDate'];
        $this->drawHeader($pdf, 'Laporan Arus Kas', $subtitle, $branchName);

        $html = '<table cellpadding="4">';
        
        // OPERASI
        $html .= '<tr><td colspan="2" style="border-bottom:1px solid #000; font-weight:bold;">Arus Kas dari Aktivitas Operasi</td></tr>';
        $html .= $this->getCashRowHtml('Laba Bersih', $data['cf_operating_net_income']);
        $html .= $this->getCashRowHtml('Penyusutan Aset Tetap', $data['cf_operating_depreciation']);
        $html .= $this->getCashRowHtml('Perubahan Piutang Usaha', $data['cf_change_ar']);
        $html .= $this->getCashRowHtml('Perubahan Persediaan', $data['cf_change_inventory']);
        $html .= $this->getCashRowHtml('Perubahan Hutang Usaha', $data['cf_change_ap']);
        $html .= $this->getCashRowHtml('Perubahan Deposit Klien', $data['cf_change_client_deposit']);
        $html .= $this->getCashRowHtml('Perubahan Deposit Supplier', $data['cf_change_supplier_deposit']);
        
        $html .= '<tr>';
        $html .= '<td style="border-top:1px solid #000; text-align:right; font-weight:bold;">Total Kas dari Operasi</td>';
        $html .= '<td style="border-top:1px solid #000; text-align:right; font-weight:bold;">' . number_format($data['total_cash_from_operations'], 0, ',', '.') . '</td>';
        $html .= '</tr>';

        // INVESTASI
        $html .= '<tr><td colspan="2" style="border-bottom:1px solid #000; font-weight:bold;"><br>Arus Kas dari Aktivitas Investasi</td></tr>';
        $html .= $this->getCashRowHtml('Pembelian Aset Tetap', -$data['cf_investing_purchase_asset']);
        
        $html .= '<tr>';
        $html .= '<td style="border-top:1px solid #000; text-align:right; font-weight:bold;">Total Kas dari Investasi</td>';
        $html .= '<td style="border-top:1px solid #000; text-align:right; font-weight:bold;">' . number_format($data['total_cash_from_investing'], 0, ',', '.') . '</td>';
        $html .= '</tr>';

        // PENDANAAN
        $html .= '<tr><td colspan="2" style="border-bottom:1px solid #000; font-weight:bold;"><br>Arus Kas dari Aktivitas Pendanaan</td></tr>';
        $html .= $this->getCashRowHtml('Setoran Modal', $data['cf_financing_capital_in']);
        $html .= $this->getCashRowHtml('Penarikan Modal (Prive)', -$data['cf_financing_drawing']);
        $html .= $this->getCashRowHtml('Pencairan Pinjaman', $data['cf_financing_loan_in']);
        $html .= $this->getCashRowHtml('Pembayaran Pokok Pinjaman', -$data['cf_financing_loan_pay']);
        
        $html .= '<tr>';
        $html .= '<td style="border-top:1px solid #000; text-align:right; font-weight:bold;">Total Kas dari Pendanaan</td>';
        $html .= '<td style="border-top:1px solid #000; text-align:right; font-weight:bold;">' . number_format($data['total_cash_from_financing'], 0, ',', '.') . '</td>';
        $html .= '</tr>';

        // SUMMARY
        $html .= '<tr><td colspan="2"><br></td></tr>';
        $html .= '<tr>';
        $html .= '<td width="70%" style="font-weight:bold;">Kenaikan (Penurunan) Kas Bersih</td>';
        $html .= '<td width="30%" align="right">' . number_format($data['net_increase_cash'], 0, ',', '.') . '</td>';
        $html .= '</tr>';
        
        $html .= '<tr>';
        $html .= '<td width="70%">Saldo Kas Awal</td>';
        $html .= '<td width="30%" align="right">' . number_format($data['cash_beginning'], 0, ',', '.') . '</td>';
        $html .= '</tr>';
        
        $html .= '<tr style="background-color:#f0f0f0;">';
        $html .= '<td style="border:1px solid #000; font-weight:bold;">SALDO KAS AKHIR</td>';
        $html .= '<td style="border:1px solid #000; text-align:right; font-weight:bold;">' . number_format($data['cash_ending'], 0, ',', '.') . '</td>';
        $html .= '</tr>';
        $html .= '</table>';

        $pdf->writeHTML($html, true, false, false, false, '');
    }

    private function getCashRowHtml($label, $amount)
    {
        $html = '<tr>';
        $html .= '<td width="70%">&nbsp;&nbsp;&nbsp;' . $label . '</td>';
        $html .= '<td width="30%" align="right">' . number_format($amount, 0, ',', '.') . '</td>';
        $html .= '</tr>';
        return $html;
    }

    private function createAdaptivePdf($title = 'Dokumen', $paperSize = 'faktur_half')
    {
        if ($paperSize === 'A4') {
            // A4 Portrait: 210 x 297 mm
            $pdf = new TCPDF('P', 'mm', 'A4', true, 'UTF-8', false);
            $pdf->SetMargins(15, 15, 15);
            $pdf->SetAutoPageBreak(FALSE, 0);
        } elseif ($paperSize === 'faktur_full') {
            // 9.5 x 11 Inci Portrait: 241.3 x 279.4 mm
            $pdf = new TCPDF('P', 'mm', [241.3, 279.4], true, 'UTF-8', false);
            $pdf->SetMargins(10, 8, 10);
            $pdf->SetAutoPageBreak(FALSE, 0);
        } else {
            // faktur_half (9.5 x 5.5 Inci) Landscape: width 241.3, height 139.7
            $pdf = new TCPDF('L', 'mm', [139.7, 241.3], true, 'UTF-8', false);
            $pdf->SetMargins(10, 8, 10);
            $pdf->SetAutoPageBreak(FALSE, 0);
        }

        $pdf->SetCreator(PDF_CREATOR);
        $pdf->SetAuthor('Sistem ERP Trois Dinamika Sentosa');
        $pdf->SetTitle($title);
        $pdf->setPrintHeader(false);
        $pdf->setPrintFooter(false);
        $pdf->SetFont('helvetica', '', 9);

        return $pdf;
    }

    private function getAdaptiveConfig($paperSize)
    {
        $config = ['paper_size' => $paperSize];
        if ($paperSize === 'A4') {
            $config['width'] = 210;
            $config['workable_width'] = 180;
            $config['y_start'] = 75; 
            $config['y_end'] = 240; 
            
            $config['header_style'] = 'standard_clean'; 

            $config['inv_cols'] = [
                'no' => 10,
                'desc' => 70,
                'qty' => 20,
                'harga' => 25,
                'diskon' => 20,
                'total_net' => 35
            ];

            $config['sj_cols'] = [
                'no' => 10,
                'desc' => 110,
                'qty' => 30,
                'satuan' => 30
            ];
            $config['footer_height'] = 50;
        } elseif ($paperSize === 'faktur_full') {
            $config['width'] = 241.3;
            $config['workable_width'] = 221.3;
            $config['y_start'] = 40;
            $config['y_end'] = 245;
            $config['header_style'] = 'dotmatrix';

            $config['inv_cols'] = [
                'no' => 10,
                'desc' => 85,
                'qty' => 30,
                'harga' => 25,
                'subtotal' => 40,
                'total_net' => 31.3
            ];

            $config['sj_cols'] = [
                'no' => 10,
                'desc' => 135,
                'qty' => 35,
                'satuan' => 41.3
            ];
            $config['footer_height'] = 30;
        } else {
            // faktur_half (9.5 x 5.5 Inci Continuous Form)
            $config['width'] = 241.3;
            $config['workable_width'] = 221.3;
            $config['y_start'] = 37;
            $config['y_end'] = 104;
            $config['header_style'] = 'standard_clean';

            $config['inv_cols'] = [
                'no' => 10,
                'desc' => 85,
                'qty' => 25,
                'harga' => 32,
                'diskon' => 25,
                'total_net' => 44.3
            ];

            $config['sj_cols'] = [
                'no' => 10,
                'desc' => 135,
                'qty' => 35,
                'satuan' => 41.3
            ];
            $config['footer_height'] = 28;
        }
        return $config;
    }

    private function drawInvoiceHeader($pdf, $invoice, $settings, $documentTitle, $config) {
        $paperSize = $config['paper_size'] ?? 'faktur_half';
        $isHalf = ($paperSize === 'faktur_half');

        $startX = $isHalf ? 10 : (($config['header_style'] === 'standard_clean') ? 15 : 10);
        $startY = $isHalf ? 6 : (($config['header_style'] === 'standard_clean') ? 15 : 10);
        $pdf->SetXY($startX, $startY);

        if ($config['header_style'] === 'standard_clean') {
            if ($isHalf) {
                // Modern Clean Header for Faktur Half (5.5 in Continuous Form)
                if ($invoice->status === 'paid') {
                    $pdf->SetAlpha(0.08);
                    $pdf->SetTextColor(16, 185, 129);
                    $pdf->SetFont('helvetica', 'B', 48);
                    $pdf->StartTransform();
                    $pdf->Rotate(15, 120, 70);
                    $pdf->Text(100, 65, 'LUNAS / PAID');
                    $pdf->StopTransform();
                    $pdf->SetAlpha(1);
                }

                // Left Side: Company Name & Contact Info
                $pdf->SetFont('helvetica', 'B', 15);
                $pdf->SetTextColor(15, 23, 42); // slate-900
                $pdf->Cell(120, 6, $settings['company_name'] ?? 'TROIS DINAMIKA SENTOSA', 0, 1, 'L');

                $pdf->SetFont('helvetica', '', 8.5);
                $pdf->SetTextColor(71, 85, 105); // slate-600
                $compAddress = $settings['company_address'] ?? '';
                if (!empty($settings['company_phone'])) {
                    $compAddress .= ($compAddress ? ' | ' : '') . 'Telp: ' . $settings['company_phone'];
                }
                $pdf->Cell(120, 4, $compAddress, 0, 1, 'L');

                // Bill To Section (Left, Y = 17)
                $pdf->SetY(17);
                $pdf->SetFont('helvetica', 'B', 8.5);
                $pdf->SetTextColor(15, 23, 42);
                $pdf->Cell(120, 4, 'TAGIHAN KEPADA:', 0, 1, 'L');

                $pdf->SetFont('helvetica', 'B', 10);
                $pdf->Cell(120, 4.5, $invoice->client->client_name, 0, 1, 'L');

                $pdf->SetFont('helvetica', '', 8.5);
                $pdf->SetTextColor(71, 85, 105);
                $clientAddress = $invoice->client->address ?? '-';
                if (strlen($clientAddress) > 75) $clientAddress = substr($clientAddress, 0, 72) . '...';
                $pdf->Cell(120, 4, $clientAddress, 0, 1, 'L');

                // Right Side: Document Title & Meta Info
                $rightStart = $config['width'] - 95;
                $pdf->SetXY($rightStart, 6);
                $pdf->SetFont('helvetica', 'B', 16);
                $pdf->SetTextColor(15, 23, 42);
                $pdf->Cell(85, 6, strtoupper($documentTitle), 0, 1, 'R');

                $metaX = $config['width'] - 90;
                $pdf->SetXY($metaX, 14);
                $pdf->SetFont('helvetica', '', 8.5);

                $metaData = [
                    ['label' => 'No. Faktur', 'value' => $invoice->invoice_number, 'bold' => true],
                    ['label' => 'Tgl Faktur', 'value' => \Carbon\Carbon::parse($invoice->order_date)->format('d/m/Y'), 'bold' => false],
                    ['label' => 'Jatuh Tempo', 'value' => ($invoice->due_date ? \Carbon\Carbon::parse($invoice->due_date)->format('d/m/Y') : '-'), 'bold' => false],
                    ['label' => 'Salesman', 'value' => ($invoice->salesperson ? $invoice->salesperson->first_name : '-'), 'bold' => false]
                ];

                $currY = 14;
                foreach($metaData as $row) {
                    $pdf->SetXY($metaX, $currY);
                    $pdf->SetTextColor(100, 116, 139);
                    $pdf->Cell(25, 4, $row['label'], 0, 0, 'L');
                    $pdf->SetTextColor(15, 23, 42);
                    $pdf->SetFont('helvetica', $row['bold'] ? 'B' : '', 8.5);
                    $pdf->Cell(65, 4, ': ' . $row['value'], 0, 1, 'L');
                    $currY += 4.2;
                }

                // Thin divider line before table
                $pdf->SetDrawColor(203, 213, 225); // slate-300
                $pdf->SetLineWidth(0.2);
                $pdf->Line($startX, 34, $startX + $config['workable_width'], 34);
            } else {
                // Standard Clean ERP Header (A4)
            // Watermark PAID
            if ($invoice->status === 'paid') {
                $pdf->SetAlpha(0.1);
                $pdf->SetTextColor(0, 128, 0);
                $pdf->SetFont('helvetica', 'B', 100);
                // Rotate text
                $pdf->StartTransform();
                $pdf->Rotate(30, 60, 150);
                $pdf->Text(60, 150, 'PAID');
                $pdf->StopTransform();
                $pdf->SetAlpha(1);
                $pdf->SetTextColor(0, 0, 0);
            }

            // Left: Company Name & Info
            $pdf->SetFont('helvetica', 'B', 16);
            $pdf->SetTextColor(33, 37, 41);
            $pdf->Cell(100, 7, $settings['company_name'] ?? 'TROIS DINAMIKA SENTOSA', 0, 1, 'L');
            
            $pdf->SetFont('helvetica', '', 9);
            $pdf->SetTextColor(73, 80, 87);
            
            $address = $settings['company_address'] ?? '';
            if(!empty($settings['company_city_province'])) {
                $address .= "\n" . $settings['company_city_province'];
            }
            if(!empty($address)) {
                $pdf->MultiCell(90, 4, $address, 0, 'L', 0, 1, '', '', true);
            }
            
            $contacts = [];
            if(!empty($settings['company_phone'])) $contacts[] = 'Tel: ' . $settings['company_phone'];
            if(!empty($settings['company_email'])) $contacts[] = 'Email: ' . $settings['company_email'];
            if(count($contacts) > 0) {
                $pdf->Cell(90, 5, implode(' | ', $contacts), 0, 1, 'L');
            }
            
            if(!empty($settings['company_npwp'])) {
                $pdf->Cell(90, 5, 'NPWP: ' . $settings['company_npwp'], 0, 1, 'L');
            }
            
            // Right: Invoice Title & Meta
            $pdf->SetXY($config['width'] - 95, 15);
            $pdf->SetFont('helvetica', 'B', 24);
            $pdf->SetTextColor(15, 23, 42); 
            $pdf->Cell(80, 8, strtoupper($documentTitle), 0, 1, 'R');
            $pdf->SetTextColor(0, 0, 0);
            
            // Meta Box
            $metaX = $config['width'] - 85;
            $pdf->SetXY($metaX, 26);
            
            $pdf->SetFillColor(248, 249, 250);
            $pdf->SetDrawColor(222, 226, 230);
            $pdf->SetLineWidth(0.1);
            
            $metaData = [
                ['label' => 'No. Faktur', 'value' => $invoice->invoice_number],
                ['label' => 'Tgl Faktur', 'value' => \Carbon\Carbon::parse($invoice->order_date)->format('d M Y')],
                ['label' => 'Jatuh Tempo', 'value' => ($invoice->due_date ? \Carbon\Carbon::parse($invoice->due_date)->format('d M Y') : '-')],
                ['label' => 'No. Surat Jalan', 'value' => 'SJ-' . $invoice->invoice_number],
                ['label' => 'Salesman', 'value' => ($invoice->salesperson ? $invoice->salesperson->first_name . ' ' . $invoice->salesperson->last_name : '-')]
            ];
            
            $pdf->SetFont('helvetica', '', 8.5);
            $currentY = 28;
            foreach($metaData as $row) {
                $pdf->SetXY($metaX, $currentY);
                $pdf->SetTextColor(108, 117, 125);
                $pdf->Cell(25, 5, $row['label'], 0, 0, 'L');
                $pdf->SetTextColor(33, 37, 41);
                $pdf->SetFont('helvetica', 'B', 8.5);
                $pdf->Cell(50, 5, ': ' . $row['value'], 0, 1, 'R');
                $pdf->SetFont('helvetica', '', 8.5);
                $currentY += 5;
            }

            // Bill To Section (Bounding Box)
            $pdf->SetY(48);
            $pdf->SetFont('helvetica', 'B', 9);
            $pdf->SetTextColor(33, 37, 41);
            $pdf->Cell(90, 5, 'TAGIHAN KEPADA:', 0, 1, 'L');
            
            $boxY = $pdf->GetY();
            $pdf->SetFillColor(252, 252, 253);
            $pdf->SetDrawColor(226, 232, 240);
            $pdf->Rect($startX, $boxY, 95, 23, 'DF');
            
            $pdf->SetXY($startX + 3, $boxY + 2);
            $pdf->SetFont('helvetica', 'B', 10);
            $pdf->Cell(89, 5, $invoice->client->client_name, 0, 1, 'L');
            
            $pdf->SetX($startX + 3);
            $pdf->SetFont('helvetica', '', 8.5);
            $pdf->SetTextColor(71, 85, 105);
            
            // Limit address length for A4 header
            $address = $invoice->client->address ?? '-';
            if (strlen($address) > 70) $address = substr($address, 0, 67) . '...';
            $pdf->MultiCell(89, 4, $address, 0, 'L', 0, 1, '', '', true);
            
            $clientContacts = [];
            if(!empty($invoice->client->person_in_charge)) $clientContacts[] = 'PIC: ' . $invoice->client->person_in_charge;
            if(!empty($invoice->client->phone_numbers)) $clientContacts[] = is_array($invoice->client->phone_numbers) ? implode(', ', $invoice->client->phone_numbers) : $invoice->client->phone_numbers;
            if(!empty($invoice->client->email)) $clientContacts[] = $invoice->client->email;
            
            $pdf->SetX($startX + 3);
            $pdf->Cell(89, 4, implode(' | ', $clientContacts), 0, 1, 'L');
            
            if(!empty($invoice->client->npwp) || !empty($invoice->client->nik)) {
                $taxInfo = [];
                if(!empty($invoice->client->npwp)) $taxInfo[] = 'NPWP: ' . $invoice->client->npwp;
                if(!empty($invoice->client->nik)) $taxInfo[] = 'NIK: ' . $invoice->client->nik;
                $pdf->SetX($startX + 3);
                $pdf->SetFont('helvetica', 'B', 8.5);
                $pdf->Cell(89, 4, implode(' | ', $taxInfo), 0, 1, 'L');
            }
            
            $pdf->Ln(5);
            }
        } else {
            // Dot Matrix Header (Faktur Half/Full)
            $pdf->SetFont('helvetica', 'B', 11);
            $pdf->SetTextColor(0, 0, 0);
            $pdf->Cell(110, 5, $settings['company_name'] ?? 'TROIS DINAMIKA SENTOSA', 0, 1, 'L');
            
            $pdf->SetFont('helvetica', '', 8);
            $pdf->Cell(110, 4, 'Telp: ' . ($settings['company_phone'] ?? '-'), 0, 1, 'L');

            $pdf->SetY(24);
            $pdf->SetFont('helvetica', 'B', 8);
            $pdf->Cell(20, 4, 'TAGIHAN KE:', 0, 1, 'L');
            $pdf->SetFont('helvetica', 'B', 10);
            $pdf->Cell(110, 4, $invoice->client->client_name, 0, 1, 'L');
            $pdf->SetFont('helvetica', '', 8);
            $pdf->MultiCell(110, 4, $invoice->client->address ?? '-', 0, 'L', 0, 1, '', '', true);

            $rightStart = $config['width'] - 100;
            $pdf->SetXY($rightStart, 13);
            $pdf->SetFont('helvetica', 'B', 20);
            $pdf->Cell(90, 8, strtoupper($documentTitle), 0, 1, 'R');
            
            $pdf->SetFont('helvetica', '', 8.5);
            $metaX = $config['width'] - 85;
            $pdf->SetXY($metaX, 23);
            $pdf->Cell(25, 4, 'No. Faktur', 0, 0, 'L');
            $pdf->SetFont('helvetica', 'B', 8.5);
            $pdf->Cell(0, 4, ': ' . $invoice->invoice_number, 0, 1, 'L');
            
            $pdf->SetX($metaX);
            $pdf->SetFont('helvetica', '', 8.5);
            $pdf->Cell(25, 4, 'Tgl Faktur', 0, 0, 'L');
            $pdf->Cell(0, 4, ': ' . \Carbon\Carbon::parse($invoice->order_date)->format('d/m/Y'), 0, 1, 'L');
            
            $pdf->SetX($metaX);
            $pdf->Cell(25, 4, 'Jatuh Tempo', 0, 0, 'L');
            $pdf->Cell(0, 4, ': ' . ($invoice->due_date ? \Carbon\Carbon::parse($invoice->due_date)->format('d/m/Y') : '-'), 0, 1, 'L');

            $pdf->SetX($metaX);
            $pdf->Cell(25, 4, 'Salesman', 0, 0, 'L');
            $pdf->Cell(0, 4, ': ' . ($invoice->salesperson ? $invoice->salesperson->first_name : '-'), 0, 1, 'L');
        }
    }

    private function drawInvoiceTableFramework($pdf, $config) {
        $yStart = $config['y_start'];
        $yEnd = $config['y_end'];
        $w = $config['workable_width'];
        $cols = $config['inv_cols'];
        $startX = ($config['header_style'] === 'standard_clean') ? 15 : 10;
        
        if ($config['header_style'] === 'standard_clean') {
            // Clean layout: Background for header, horizontal lines only
            $pdf->SetFillColor(241, 245, 249); // slate-100
            $pdf->SetDrawColor(203, 213, 225); // slate-300
            $pdf->SetLineWidth(0.3);
            
            $headerH = 8;
            $pdf->Rect($startX, $yStart, $w, $headerH, 'DF'); // Draw filled rectangle with border
            
            $pdf->SetXY($startX, $yStart + 2);
            $pdf->SetFont('helvetica', 'B', 8.5);
            $pdf->SetTextColor(30, 41, 59);
            
            $pdf->Cell($cols['no'], $headerH - 4, 'NO', 0, 0, 'C');
            $pdf->Cell($cols['desc'], $headerH - 4, 'PRODUK / DESKRIPSI', 0, 0, 'L');
            $pdf->Cell($cols['qty'], $headerH - 4, 'QTY', 0, 0, 'C');
            $pdf->Cell($cols['harga'], $headerH - 4, 'HARGA (RP)', 0, 0, 'R');
            $pdf->Cell($cols['diskon'], $headerH - 4, 'DISKON', 0, 0, 'C');
            $pdf->Cell($cols['total_net'], $headerH - 4, 'SUBTOTAL (RP)', 0, 0, 'R');
            
            // Draw a bottom line for the table at yEnd just to close it
            $pdf->Line($startX, $yEnd, $startX + $w, $yEnd);
            
            return ['yStart' => $yStart + $headerH + 2, 'yEnd' => $yEnd, 'startX' => $startX];
        } else {
            // Dot matrix grid layout
            $pdf->SetDrawColor(0, 0, 0);
            $pdf->SetLineWidth(0.2);
            $pdf->Rect($startX, $yStart, $w, ($yEnd - $yStart));
            
            $headerH = 6.5;
            $pdf->Line($startX, $yStart + $headerH, $startX + $w, $yStart + $headerH);
            
            $currentX = $startX;
            foreach(['no', 'desc', 'qty', 'harga', 'subtotal'] as $key) {
                $currentX += $cols[$key];
                $pdf->Line($currentX, $yStart, $currentX, $yEnd);
            }
            
            $pdf->SetXY($startX, $yStart + 1.2);
            $pdf->SetFont('helvetica', 'B', 8.5);
            $pdf->SetTextColor(0, 0, 0);
            
            $pdf->Cell($cols['no'], $headerH - 2, 'NO', 0, 0, 'C');
            $pdf->Cell($cols['desc'], $headerH - 2, 'DESKRIPSI BARANG / PRODUK', 0, 0, 'L');
            $pdf->Cell($cols['qty'], $headerH - 2, 'QTY / SATUAN', 0, 0, 'C');
            $pdf->Cell($cols['harga'], $headerH - 2, 'HARGA (RP)', 0, 0, 'R');
            $pdf->Cell($cols['subtotal'], $headerH - 2, 'SUBTOTAL (RP)', 0, 0, 'R');
            $pdf->Cell($cols['total_net'], $headerH - 2, 'TOTAL NET (RP)', 0, 0, 'R');
            
            return ['yStart' => $yStart + $headerH + 1, 'yEnd' => $yEnd, 'startX' => $startX];
        }
    }

    public function generateBulkInvoicePdf($invoices, $settings, $bankAccounts, $paperSize = 'faktur_half')
    {
        $pdf = null;
        foreach ($invoices as $index => $invoice) {
            $pdf = $this->generateInvoicePdf($invoice, $settings, $bankAccounts, 'INVOICE', $paperSize, $pdf);
        }
        return $pdf;
    }

    public function generateInvoicePdf($invoice, $settings, $bankAccounts, $documentTitle, $paperSize = 'faktur_half', $existingPdf = null)
    {
        $pdf = $existingPdf ?? $this->createAdaptivePdf($documentTitle . ' - ' . $invoice->invoice_number, $paperSize);
        $config = $this->getAdaptiveConfig($paperSize);
        
        $items = $invoice->items;
        $totalItems = count($items);
        $currentItem = 0;
        $cols = $config['inv_cols'];
        
        while ($currentItem < $totalItems || $totalItems == 0) {
            $pdf->AddPage();
            
            $this->drawInvoiceHeader($pdf, $invoice, $settings, $documentTitle, $config);
            $framework = $this->drawInvoiceTableFramework($pdf, $config);
            
            $y = $framework['yStart'];
            $startX = $framework['startX'];
            
            $isClean = ($config['header_style'] === 'standard_clean');
            $pdf->SetFont('helvetica', '', ($isClean ? 9 : 8.5));
            $pdf->SetTextColor(30, 41, 59);
            
            $rowH = $isClean ? 6 : 4.5;

            while ($currentItem < $totalItems) {
                // For clean layout, item rows might take 2 lines because of product code
                $requiredH = $isClean ? 9 : $rowH;
                if ($y > $framework['yEnd'] - $requiredH) {
                    break;
                }
                
                $item = $items[$currentItem];
                $pdf->SetXY($startX, $y);
                
                if ($isClean) {
                    // Clean Layout Data Row
                    $pdf->Cell($cols['no'], 5, ($currentItem + 1), 0, 0, 'C');
                    
                    $productName = substr($item->product->product_name, 0, 40);
                    $productCode = $item->product->product_code ?? '-';
                    
                    // Desc column (MultiCell or two Cells)
                    $descX = $pdf->GetX();
                    $pdf->SetFont('helvetica', 'B', 9);
                    $pdf->Cell($cols['desc'], 4, $productName, 0, 0, 'L');
                    $pdf->SetXY($descX, $y + 4);
                    $pdf->SetFont('helvetica', '', 8);
                    $pdf->SetTextColor(100, 116, 139); // lighter gray
                    $pdf->Cell($cols['desc'], 4, 'SKU: ' . $productCode, 0, 0, 'L');
                    
                    // Reset font
                    $pdf->SetFont('helvetica', '', 9);
                    $pdf->SetTextColor(30, 41, 59);
                    $pdf->SetXY($descX + $cols['desc'], $y);
                    
                    $qtyUom = number_format($item->quantity, 0) . ' ' . ($item->product->unit->name ?? 'Pcs');
                    $pdf->Cell($cols['qty'], 5, $qtyUom, 0, 0, 'C');
                    
                    $pdf->Cell($cols['harga'], 5, number_format($item->price_per_unit, 0, ',', '.'), 0, 0, 'R');
                    
                    // Format discounts
                    $discStr = '-';
                    if (!empty($item->discounts) && is_array($item->discounts) && count($item->discounts) > 0) {
                        $discStr = implode('%+', $item->discounts) . '%';
                    }
                    $pdf->Cell($cols['diskon'], 5, $discStr, 0, 0, 'C');
                    
                    $pdf->SetFont('helvetica', 'B', 9);
                    $pdf->Cell($cols['total_net'], 5, number_format($item->subtotal, 0, ',', '.'), 0, 0, 'R');
                    $pdf->SetFont('helvetica', '', 9);
                    
                    // subtle bottom border for each row
                    $y += 9;
                    $pdf->SetDrawColor(241, 245, 249);
                    $pdf->Line($startX, $y, $startX + $config['workable_width'], $y);
                    $y += 2;
                } else {
                    // Dot matrix layout data row
                    $pdf->Cell($cols['no'], $rowH, ($currentItem + 1), 0, 0, 'C');
                    $desc = substr($item->product->product_name, 0, 45);
                    $pdf->Cell($cols['desc'], $rowH, $desc, 0, 0, 'L');
                    
                    $qtyUom = number_format($item->quantity, 0) . ' ' . ($item->product->unit->name ?? 'Pcs');
                    $pdf->Cell($cols['qty'], $rowH, $qtyUom, 0, 0, 'C');
                    
                    $pdf->Cell($cols['harga'], $rowH, number_format($item->price_per_unit, 0, ',', '.'), 0, 0, 'R');
                    $pdf->Cell($cols['subtotal'], $rowH, number_format($item->price_per_unit * $item->quantity, 0, ',', '.'), 0, 0, 'R');
                    $pdf->Cell($cols['total_net'], $rowH, number_format($item->subtotal, 0, ',', '.'), 0, 0, 'R');
                    $y += $rowH;
                }
                
                $currentItem++;
            }
            
            if ($currentItem >= $totalItems) {
                // FOOTER SECTION
                $paperSize = $config['paper_size'] ?? 'faktur_half';
                $isHalf = ($paperSize === 'faktur_half');
                $yFoot = $config['y_end'] + 4;
                $pdf->SetXY($startX, $yFoot);
                
                if ($isClean) {
                    if ($isHalf) {
                        // Modern Clean Footer for Faktur Half (5.5 in)
                        // Left Side: Notes, Bank Transfer, Signatures
                        $pdf->SetFont('helvetica', 'B', 8);
                        $pdf->SetTextColor(15, 23, 42);
                        $pdf->Cell(110, 3.5, 'Catatan & Pembayaran Transfer:', 0, 1, 'L');
                        $pdf->SetFont('helvetica', '', 7.5);
                        $pdf->SetTextColor(71, 85, 105);

                        $bankStr = '';
                        if (count($bankAccounts) > 0) {
                            $bankStr = 'Bank: ' . $bankAccounts[0]->bank_name . ' ' . $bankAccounts[0]->account_number . ' a/n ' . $bankAccounts[0]->account_name;
                        }
                        $publicNotes = ($invoice->public_notes ? $invoice->public_notes . ' | ' : '') . $bankStr;
                        if (empty(trim($publicNotes))) $publicNotes = 'Pembayaran sah bila telah masuk ke rekening kami.';
                        $pdf->MultiCell(110, 3.2, $publicNotes, 0, 'L', 0, 1, '', '', true);

                        // Signatures
                        $sigY = $pdf->GetY() + 2;
                        $pdf->SetXY($startX, $sigY);
                        $pdf->SetFont('helvetica', 'B', 8);
                        $pdf->SetTextColor(15, 23, 42);
                        $pdf->Cell(45, 3.5, 'Diterima Oleh,', 0, 0, 'C');
                        $pdf->Cell(50, 3.5, 'Hormat Kami,', 0, 1, 'C');

                        $pdf->SetXY($startX, $sigY + 12);
                        $pdf->SetFont('helvetica', '', 8);
                        $pdf->Cell(45, 3.5, '(_________________)', 0, 0, 'C');
                        $pdf->SetFont('helvetica', 'B', 8);
                        $pdf->Cell(50, 3.5, ($settings['company_name'] ?? 'Manajemen'), 0, 1, 'C');

                        // Right Side: Totals & Grand Total
                        $boxW = 95;
                        $boxX = $startX + $config['workable_width'] - $boxW;

                        $totals = [];
                        $totals[] = ['label' => 'Subtotal', 'value' => $invoice->subtotal, 'bold' => false];
                        if (($invoice->discount_amount ?? 0) > 0) $totals[] = ['label' => 'Diskon Dokumen', 'value' => -$invoice->discount_amount, 'bold' => false];
                        if (($invoice->disc_fee_amount ?? 0) > 0) $totals[] = ['label' => 'Diskon Fee', 'value' => -$invoice->disc_fee_amount, 'bold' => false];
                        if (($invoice->rounding_discount_amount ?? 0) > 0) $totals[] = ['label' => 'Pembulatan', 'value' => -$invoice->rounding_discount_amount, 'bold' => false];
                        if (($invoice->ppn ?? 0) > 0) {
                            $totals[] = ['label' => $this->formatDppLabel($invoice, 'DPP'), 'value' => $invoice->dpp, 'bold' => true];
                            $taxRate = $invoice->tax ? $invoice->tax->rate : '';
                            $totals[] = ['label' => 'PPN' . ($taxRate ? " ($taxRate%)" : ''), 'value' => $invoice->ppn, 'bold' => false];
                        }
                        if ($invoice->additionalCosts && $invoice->additionalCosts->count() > 0) {
                            foreach ($invoice->additionalCosts as $cost) {
                                $totals[] = ['label' => $cost->description ?: 'Biaya Tambahan', 'value' => $cost->amount, 'bold' => false];
                            }
                        }

                        $yTotal = $yFoot;
                        foreach ($totals as $t) {
                            $pdf->SetXY($boxX, $yTotal);
                            $pdf->SetFont('helvetica', $t['bold'] ? 'B' : '', 8);
                            $pdf->SetTextColor(71, 85, 105);
                            $pdf->Cell($boxW - 35, 3.8, $t['label'], 0, 0, 'L');
                            $valStr = ($t['value'] < 0 ? '- Rp ' : 'Rp ') . number_format(abs($t['value']), 0, ',', '.');
                            $pdf->SetTextColor(15, 23, 42);
                            $pdf->Cell(35, 3.8, $valStr, 0, 1, 'R');
                            $yTotal += 3.8;
                        }

                        // Grand Total Box
                        $pdf->SetFillColor(241, 245, 249); // slate-100 fill
                        $pdf->SetDrawColor(203, 213, 225);
                        $pdf->SetLineWidth(0.2);
                        $pdf->Rect($boxX, $yTotal + 1, $boxW, 7, 'DF');

                        $pdf->SetXY($boxX + 2, $yTotal + 2.5);
                        $pdf->SetFont('helvetica', 'B', 9.5);
                        $pdf->SetTextColor(15, 23, 42);
                        $pdf->Cell($boxW - 37, 4, 'GRAND TOTAL', 0, 0, 'L');
                        $pdf->SetTextColor(2, 132, 199); // sky-600 accent
                        $pdf->Cell(33, 4, 'Rp ' . number_format($invoice->total_amount, 0, ',', '.'), 0, 1, 'R');
                    } else {
                        // Modern Clean Footer for A4
                    // Notes Box
                    $pdf->SetFont('helvetica', 'B', 8.5);
                    $pdf->SetTextColor(30, 41, 59);
                    $pdf->Cell(80, 5, 'Catatan & Syarat Pembayaran:', 0, 1, 'L');
                    $pdf->SetFont('helvetica', '', 8);
                    $pdf->SetTextColor(71, 85, 105);
                    $publicNotes = $invoice->public_notes ?: '1. Barang yang sudah dibeli tidak dapat ditukar/dikembalikan.' . "\n" . '2. Pembayaran dianggap lunas apabila telah masuk ke rekening kami.';
                    $pdf->MultiCell(80, 4, $publicNotes, 0, 'L', 0, 1, '', '', true);
                    
                    // Bank Info
                    if (count($bankAccounts) > 0) {
                        $pdf->SetY($pdf->GetY() + 3);
                        $pdf->SetFont('helvetica', 'B', 8.5);
                        $pdf->SetTextColor(30, 41, 59);
                        $pdf->Cell(80, 5, 'Informasi Transfer Bank:', 0, 1, 'L');
                        $pdf->SetFont('helvetica', 'B', 9);
                        $pdf->SetTextColor(15, 23, 42);
                        
                        foreach($bankAccounts as $idx => $acc) {
                            if ($idx > 1) break; // show max 2
                            $pdf->Cell(80, 4, $acc->bank_name . ' - ' . $acc->account_number, 0, 1, 'L');
                            $pdf->SetFont('helvetica', '', 8.5);
                            $pdf->SetTextColor(71, 85, 105);
                            $pdf->Cell(80, 4, 'A/N: ' . $acc->account_name, 0, 1, 'L');
                            $pdf->SetFont('helvetica', 'B', 9);
                            $pdf->SetTextColor(15, 23, 42);
                        }
                    }

                    // Signatures
                    $sigY = $pdf->GetY() + 5;
                    $pdf->SetXY($startX, $sigY);
                    $pdf->SetFont('helvetica', 'B', 8.5);
                    $pdf->SetTextColor(30, 41, 59);
                    $pdf->Cell(35, 4, 'Diterima Oleh,', 0, 0, 'C');
                    $pdf->Cell(45, 4, 'Hormat Kami,', 0, 1, 'C');
                    
                    $pdf->SetXY($startX, $sigY + 20);
                    $pdf->SetFont('helvetica', '', 8.5);
                    $pdf->Cell(35, 4, '(_________________)', 0, 0, 'C');
                    $pdf->SetFont('helvetica', 'B', 9);
                    $pdf->Cell(45, 4, ($settings['company_name'] ?? 'Manajemen'), 0, 1, 'C');
                    
                    // Totals Box (Right Side)
                    $boxW = 75;
                    $boxX = $startX + $config['workable_width'] - $boxW;
                    $pdf->SetDrawColor(203, 213, 225);
                    $pdf->SetLineWidth(0.3);
                    
                    $totals = [];
                    $totals[] = ['label' => 'Subtotal', 'value' => $invoice->subtotal, 'bold' => false];
                    if (($invoice->discount_amount ?? 0) > 0) $totals[] = ['label' => 'Diskon Dokumen', 'value' => -$invoice->discount_amount, 'bold' => false];
                    if (($invoice->disc_fee_amount ?? 0) > 0) $totals[] = ['label' => 'Diskon Fee', 'value' => -$invoice->disc_fee_amount, 'bold' => false];
                    if (($invoice->rounding_discount_amount ?? 0) > 0) $totals[] = ['label' => 'Pembulatan', 'value' => -$invoice->rounding_discount_amount, 'bold' => false];
                    
                    // DPP line if taxes are present
                    if (($invoice->ppn ?? 0) > 0) {
                        $totals[] = ['label' => $this->formatDppLabel($invoice, 'Dasar Pengenaan Pajak (DPP)'), 'value' => $invoice->dpp, 'bold' => true];
                        $taxRate = $invoice->tax ? $invoice->tax->rate : '';
                        $totals[] = ['label' => 'PPN' . ($taxRate ? " ($taxRate%)" : ''), 'value' => $invoice->ppn, 'bold' => false];
                    }
                    
                    if ($invoice->additionalCosts && $invoice->additionalCosts->count() > 0) {
                        foreach ($invoice->additionalCosts as $cost) {
                            $totals[] = ['label' => $cost->description ?: 'Biaya Tambahan', 'value' => $cost->amount, 'bold' => false];
                        }
                    }

                    $yTotal = $yFoot;
                    foreach ($totals as $t) {
                        $pdf->SetXY($boxX, $yTotal);
                        $pdf->SetFont('helvetica', $t['bold'] ? 'B' : '', 8.5);
                        $pdf->SetTextColor(71, 85, 105);
                        $pdf->Cell($boxW - 30, 5, $t['label'], 0, 0, 'L');
                        $valStr = ($t['value'] < 0 ? '- Rp ' : 'Rp ') . number_format(abs($t['value']), 0, ',', '.');
                        $pdf->SetTextColor(30, 41, 59);
                        $pdf->Cell(30, 5, $valStr, 0, 1, 'R');
                        $yTotal += 5;
                    }
                    
                    // Grand Total Background
                    $pdf->SetFillColor(241, 245, 249);
                    $pdf->Rect($boxX, $yTotal + 2, $boxW, 9, 'F');
                    
                    $pdf->SetXY($boxX + 2, $yTotal + 4);
                    $pdf->SetFont('helvetica', 'B', 11);
                    $pdf->SetTextColor(15, 23, 42);
                    $pdf->Cell($boxW - 34, 5, 'GRAND TOTAL', 0, 0, 'L');
                    $pdf->SetTextColor(37, 99, 235); // Blue for Grand Total
                    $pdf->Cell(30, 5, 'Rp ' . number_format($invoice->total_amount, 0, ',', '.'), 0, 1, 'R');
                    
                    // Amount Due
                    if ($invoice->amount_paid > 0) {
                        $yTotal += 14;
                        $pdf->SetXY($boxX, $yTotal);
                        $pdf->SetFont('helvetica', '', 9);
                        $pdf->SetTextColor(71, 85, 105);
                        $pdf->Cell($boxW - 30, 5, 'Telah Dibayar (Total)', 0, 0, 'L');
                        $pdf->SetTextColor(22, 163, 74); // Green
                        $pdf->Cell(30, 5, 'Rp ' . number_format($invoice->amount_paid, 0, ',', '.'), 0, 1, 'R');
                        
                        // Calculated remaining (Sisa Tagihan)
                        // This relies on simple math, logic in vue computes "real_remaining_balance"
                        // but we will do a basic sub here
                        $sisa = $invoice->total_amount - $invoice->amount_paid;
                        if ($invoice->total_refunded > 0) {
                            $sisa += $invoice->total_refunded; // If refunded, they still owe? Usually refund means giving money back, wait, just use basic math or don't show if complex.
                        }
                        if ($sisa > 0 && $invoice->status !== 'paid') {
                            $pdf->SetXY($boxX, $yTotal + 5);
                            $pdf->SetFont('helvetica', 'B', 9);
                            $pdf->SetTextColor(220, 38, 38); // Red
                            $pdf->Cell($boxW - 30, 5, 'SISA TAGIHAN', 0, 0, 'L');
                            $pdf->Cell(30, 5, 'Rp ' . number_format($sisa, 0, ',', '.'), 0, 1, 'R');
                        }
                    }
                }
                } else {
                    // Dot matrix footer (Legacy)
                    $pdf->SetFont('helvetica', 'B', 8);
                    $pdf->SetTextColor(0, 0, 0);
                    $pdf->Cell(75, 4, 'CATATAN / KETERANGAN:', 0, 1, 'L');
                    $pdf->SetFont('helvetica', '', 8);
                    $publicNotes = $invoice->public_notes ?: '-';
                    $pdf->MultiCell(75, 3.5, $publicNotes, 0, 'L', 0, 1, '', '', true);
                    
                    if (count($bankAccounts) > 0) {
                        $pdf->SetY($pdf->GetY() + 2);
                        $pdf->SetFont('helvetica', 'B', 8);
                        $pdf->Cell(75, 3.5, 'PEMBAYARAN TRANSFER:', 0, 1, 'L');
                        $pdf->SetFont('helvetica', '', 8);
                        $pdf->Cell(75, 3.5, $bankAccounts[0]->bank_name . ' - ' . $bankAccounts[0]->account_number, 0, 1, 'L');
                        $pdf->Cell(75, 3.5, 'A/N: ' . $bankAccounts[0]->account_name, 0, 1, 'L');
                    }
                    
                    $midX = $startX + ($config['workable_width'] / 2) - 30;
                    
                    $pdf->SetXY($midX, $yFoot + 1);
                    $pdf->SetFont('helvetica', 'B', 8.5);
                    $pdf->Cell(30, 4, 'HORMAT KAMI,', 0, 0, 'C');
                    $pdf->Cell(30, 4, 'PENERIMA,', 0, 1, 'C');
                    
                    $pdf->SetXY($midX, $yFoot + 18);
                    $pdf->SetFont('helvetica', 'B', 9);
                    $companyName = $settings['company_name'] ?? 'PT. TROIS DINAMIKA SENTOSA';
                    $pdf->Cell(30, 4, $companyName, 0, 0, 'C');
                    $pdf->SetFont('helvetica', '', 8.5);
                    $pdf->Cell(30, 4, '(_________________)', 0, 1, 'C');
                    
                    // Totals Box
                    $totals = [];
                    $totals[] = ['label' => 'Subtotal', 'value' => $invoice->subtotal];
                    if (($invoice->discount_amount ?? 0) > 0) $totals[] = ['label' => 'Diskon Dokumen', 'value' => -$invoice->discount_amount];
                    if (($invoice->disc_fee_amount ?? 0) > 0) $totals[] = ['label' => 'Diskon Fee', 'value' => -$invoice->disc_fee_amount];
                    if (($invoice->rounding_discount_amount ?? 0) > 0) $totals[] = ['label' => 'Pembulatan', 'value' => -$invoice->rounding_discount_amount];
                    if (($invoice->dpp ?? 0) > 0) $totals[] = ['label' => $this->formatDppLabel($invoice, 'DPP'), 'value' => $invoice->dpp];
                    if (($invoice->ppn ?? 0) > 0) {
                        $taxRate = $invoice->tax ? $invoice->tax->rate : '';
                        $totals[] = ['label' => 'PPN' . ($taxRate ? " ($taxRate%)" : ''), 'value' => $invoice->ppn];
                    }
                    if ($invoice->additionalCosts && $invoice->additionalCosts->count() > 0) {
                        foreach ($invoice->additionalCosts as $cost) {
                            $totals[] = ['label' => $cost->description ?: 'Biaya Tambahan', 'value' => $cost->amount];
                        }
                    }
                    
                    $boxWidth = $cols['subtotal'] + $cols['total_net'];
                    $boxX = $startX + $config['workable_width'] - $boxWidth;
                    
                    $pdf->SetDrawColor(0, 0, 0);
                    $pdf->Rect($boxX, $yFoot, $boxWidth, 27, 'D');
                    
                    $yTotal = $yFoot + 1.5;
                    foreach ($totals as $t) {
                        if ($yTotal > $yFoot + 20) break;
                        $pdf->SetXY($boxX + 2, $yTotal);
                        $pdf->SetFont('helvetica', '', 8);
                        $pdf->Cell($cols['subtotal'] - 2, 3.2, $t['label'], 0, 0, 'L');
                        $valStr = ($t['value'] < 0 ? '- Rp ' : 'Rp ') . number_format(abs($t['value']), 0, ',', '.');
                        $pdf->Cell($cols['total_net'] - 2, 3.2, $valStr, 0, 1, 'R');
                        $yTotal += 3.2;
                    }
                    
                    $pdf->Line($boxX + 2, $yFoot + 19.5, $boxX + $boxWidth - 2, $yFoot + 19.5);
                    $pdf->SetXY($boxX + 2, $yFoot + 20.5);
                    $pdf->SetFont('helvetica', 'B', 9.5);
                    $pdf->Cell($cols['subtotal'] - 2, 4, 'TOTAL NET', 0, 0, 'L');
                    $pdf->Cell($cols['total_net'] - 2, 4, 'Rp ' . number_format($invoice->total_amount, 0, ',', '.'), 0, 1, 'R');
                }
            }
            
            if ($totalItems == 0) break;
        }

        return $pdf;
    }

    private function drawSuratJalanHeader($pdf, $invoice, $settings, $config) {
        $paperSize = $config['paper_size'] ?? 'faktur_half';
        $paperSizeLower = strtolower($paperSize);
        $isHalf = ($paperSizeLower === 'faktur_half' || strpos($paperSizeLower, '5.5') !== false || strpos($paperSizeLower, '9x') !== false || strpos($paperSizeLower, 'half') !== false);

        $startX = $isHalf ? 10 : (($config['header_style'] === 'standard_clean') ? 15 : 10);
        $startY = $isHalf ? 6 : (($config['header_style'] === 'standard_clean') ? 15 : 10);
        $pdf->SetXY($startX, $startY);
        
        if ($config['header_style'] === 'standard_clean') {
            if ($isHalf) {
                // Modern Clean Header for Surat Jalan (5.5 in)
                $pdf->SetFont('helvetica', 'B', 15);
                $pdf->SetTextColor(15, 23, 42); // slate-900
                $pdf->Cell(120, 6, $settings['company_name'] ?? 'TROIS DINAMIKA SENTOSA', 0, 1, 'L');
                
                $pdf->SetFont('helvetica', '', 8.5);
                $pdf->SetTextColor(71, 85, 105); // slate-600
                $compAddress = $settings['company_address'] ?? '';
                if (!empty($settings['company_phone'])) {
                    $compAddress .= ($compAddress ? ' | ' : '') . 'Telp: ' . $settings['company_phone'];
                }
                $pdf->Cell(120, 4, $compAddress, 0, 1, 'L');
                
                // Destination / Bill To (Y = 17)
                $pdf->SetY(17);
                $pdf->SetFont('helvetica', 'B', 8.5);
                $pdf->SetTextColor(15, 23, 42);
                $pdf->Cell(120, 4, 'TUJUAN PENGIRIMAN:', 0, 1, 'L');
                
                $pdf->SetFont('helvetica', 'B', 10);
                $pdf->Cell(120, 4.5, $invoice->client->client_name, 0, 1, 'L');
                
                $pdf->SetFont('helvetica', '', 8.5);
                $pdf->SetTextColor(71, 85, 105);
                $clientAddress = $invoice->client->address ?? '-';
                if (strlen($clientAddress) > 75) $clientAddress = substr($clientAddress, 0, 72) . '...';
                $pdf->Cell(120, 4, $clientAddress, 0, 1, 'L');

                // Right Side: SURAT JALAN & Meta
                $rightStart = $config['width'] - 95;
                $pdf->SetXY($rightStart, 6);
                $pdf->SetFont('helvetica', 'B', 16);
                $pdf->SetTextColor(15, 23, 42);
                $pdf->Cell(85, 6, 'SURAT JALAN', 0, 1, 'R');
                
                $metaX = $config['width'] - 90;
                $pdf->SetXY($metaX, 14);
                $pdf->SetFont('helvetica', '', 8.5);
                
                $metaData = [
                    ['label' => 'No. Surat Jalan', 'value' => 'SJ-' . $invoice->invoice_number, 'bold' => true],
                    ['label' => 'Tgl Kirim', 'value' => \Carbon\Carbon::parse($invoice->order_date)->format('d/m/Y'), 'bold' => false],
                    ['label' => 'Ref Invoice', 'value' => $invoice->invoice_number, 'bold' => false]
                ];
                
                $currY = 14;
                foreach($metaData as $row) {
                    $pdf->SetXY($metaX, $currY);
                    $pdf->SetTextColor(100, 116, 139);
                    $pdf->Cell(28, 4, $row['label'], 0, 0, 'L');
                    $pdf->SetTextColor(15, 23, 42);
                    $pdf->SetFont('helvetica', $row['bold'] ? 'B' : '', 8.5);
                    $pdf->Cell(60, 4, ': ' . $row['value'], 0, 1, 'L');
                    $currY += 4.2;
                }
                
                // Thin divider line
                $pdf->SetDrawColor(203, 213, 225); // slate-300
                $pdf->SetLineWidth(0.2);
                $pdf->Line($startX, 34, $startX + $config['workable_width'], 34);
            } else {
                // A4 Standard Clean Header
            $pdf->SetFont('helvetica', 'B', 16);
            $pdf->SetTextColor(33, 37, 41);
            $pdf->Cell(100, 7, $settings['company_name'] ?? 'TROIS DINAMIKA SENTOSA', 0, 1, 'L');
            
            $pdf->SetFont('helvetica', '', 9);
            $pdf->SetTextColor(73, 80, 87);
            $address = $settings['company_address'] ?? '';
            if(!empty($settings['company_city_province'])) {
                $address .= "\n" . $settings['company_city_province'];
            }
            if(!empty($address)) {
                $pdf->MultiCell(90, 4, $address, 0, 'L', 0, 1, '', '', true);
            }
            $contacts = [];
            if(!empty($settings['company_phone'])) $contacts[] = 'Tel: ' . $settings['company_phone'];
            if(!empty($settings['company_email'])) $contacts[] = 'Email: ' . $settings['company_email'];
            if(count($contacts) > 0) {
                $pdf->Cell(90, 5, implode(' | ', $contacts), 0, 1, 'L');
            }

            $pdf->SetXY($config['width'] - 95, 15);
            $pdf->SetFont('helvetica', 'B', 24);
            $pdf->SetTextColor(15, 23, 42);
            $pdf->Cell(80, 8, 'SURAT JALAN', 0, 1, 'R');
            $pdf->SetTextColor(0, 0, 0);

            $metaX = $config['width'] - 85;
            $pdf->SetXY($metaX, 26);
            $pdf->SetFont('helvetica', '', 8.5);
            $pdf->SetTextColor(108, 117, 125);
            $pdf->Cell(25, 5, 'No. Surat Jalan', 0, 0, 'L');
            $pdf->SetTextColor(33, 37, 41);
            $pdf->SetFont('helvetica', 'B', 8.5);
            $pdf->Cell(50, 5, ': SJ-' . $invoice->invoice_number, 0, 1, 'R');
            
            $pdf->SetX($metaX);
            $pdf->SetFont('helvetica', '', 8.5);
            $pdf->SetTextColor(108, 117, 125);
            $pdf->Cell(25, 5, 'Tgl Kirim', 0, 0, 'L');
            $pdf->SetTextColor(33, 37, 41);
            $pdf->SetFont('helvetica', 'B', 8.5);
            $pdf->Cell(50, 5, ': ' . \Carbon\Carbon::parse($invoice->order_date)->format('d M Y'), 0, 1, 'R');

            // Bill To
            $pdf->SetY(48);
            $pdf->SetFont('helvetica', 'B', 9);
            $pdf->SetTextColor(33, 37, 41);
            $pdf->Cell(90, 5, 'TUJUAN PENGIRIMAN:', 0, 1, 'L');
            
            $boxY = $pdf->GetY();
            $pdf->SetFillColor(252, 252, 253);
            $pdf->SetDrawColor(226, 232, 240);
            $pdf->Rect($startX, $boxY, 95, 20, 'DF');
            
            $pdf->SetXY($startX + 3, $boxY + 2);
            $pdf->SetFont('helvetica', 'B', 10);
            $pdf->Cell(89, 5, $invoice->client->client_name, 0, 1, 'L');
            
            $pdf->SetX($startX + 3);
            $pdf->SetFont('helvetica', '', 8.5);
            $pdf->SetTextColor(71, 85, 105);
            
            $address = $invoice->client->address ?? '-';
            if (strlen($address) > 70) $address = substr($address, 0, 67) . '...';
            $pdf->MultiCell(89, 4, $address, 0, 'L', 0, 1, '', '', true);
            
            if(!empty($invoice->client->person_in_charge) || !empty($invoice->client->phone_numbers)) {
                $clientContacts = [];
                if(!empty($invoice->client->person_in_charge)) $clientContacts[] = 'PIC: ' . $invoice->client->person_in_charge;
                if(!empty($invoice->client->phone_numbers)) $clientContacts[] = is_array($invoice->client->phone_numbers) ? implode(', ', $invoice->client->phone_numbers) : $invoice->client->phone_numbers;
                $pdf->SetX($startX + 3);
                $pdf->Cell(89, 4, implode(' | ', $clientContacts), 0, 1, 'L');
            }
            $pdf->Ln(5);
            }
        } else {
            $pdf->SetFont('helvetica', 'B', 11);
            $pdf->Cell(110, 5, $settings['company_name'] ?? 'TROIS DINAMIKA SENTOSA', 0, 1, 'L');
            
            $pdf->SetFont('helvetica', '', 8);
            $pdf->Cell(110, 4, 'Telp: ' . ($settings['company_phone'] ?? '-'), 0, 1, 'L');

            $pdf->SetY(24);
            $pdf->SetFont('helvetica', 'B', 8);
            $pdf->Cell(30, 4, 'TUJUAN PENGIRIMAN:', 0, 1, 'L');
            $pdf->SetFont('helvetica', 'B', 10);
            $pdf->Cell(110, 4, $invoice->client->client_name, 0, 1, 'L');
            $pdf->SetFont('helvetica', '', 8);
            $pdf->MultiCell(110, 4, $invoice->client->address ?? '-', 0, 'L', 0, 1, '', '', true);

            $rightStart = $config['width'] - 100;
            $pdf->SetXY($rightStart, 13);
            $pdf->SetFont('helvetica', 'B', 20);
            $pdf->Cell(90, 8, 'SURAT JALAN', 0, 1, 'R');
            
            $metaX = $config['width'] - 85;
            $pdf->SetXY($metaX, 23);
            $pdf->SetFont('helvetica', '', 8.5);
            $pdf->Cell(25, 4, 'No. Surat Jalan', 0, 0, 'L');
            $pdf->SetFont('helvetica', 'B', 8.5);
            $pdf->Cell(0, 4, ': SJ-' . $invoice->invoice_number, 0, 1, 'L');
            
            $pdf->SetX($metaX);
            $pdf->SetFont('helvetica', '', 8.5);
            $pdf->Cell(25, 4, 'Tgl Kirim', 0, 0, 'L');
            $pdf->Cell(0, 4, ': ' . \Carbon\Carbon::parse($invoice->order_date)->format('d/m/Y'), 0, 1, 'L');
        }
    }

    private function drawSuratJalanTableFramework($pdf, $config) {
        $yStart = $config['y_start'];
        $yEnd = $config['y_end'];
        $w = $config['workable_width'];
        $cols = $config['sj_cols'];
        $startX = ($config['header_style'] === 'standard_clean') ? 15 : 10;
        
        if ($config['header_style'] === 'standard_clean') {
            $pdf->SetFillColor(241, 245, 249);
            $pdf->SetDrawColor(203, 213, 225);
            $pdf->SetLineWidth(0.3);
            
            $headerH = 8;
            $pdf->Rect($startX, $yStart, $w, $headerH, 'DF');
            
            $pdf->SetXY($startX, $yStart + 2);
            $pdf->SetFont('helvetica', 'B', 8.5);
            $pdf->SetTextColor(30, 41, 59);
            
            $pdf->Cell($cols['no'], $headerH - 4, 'NO', 0, 0, 'C');
            $pdf->Cell($cols['desc'], $headerH - 4, 'PRODUK / DESKRIPSI', 0, 0, 'L');
            $pdf->Cell($cols['qty'], $headerH - 4, 'JUMLAH (QTY)', 0, 0, 'C');
            $pdf->Cell($cols['satuan'], $headerH - 4, 'SATUAN', 0, 0, 'C');
            
            $pdf->Line($startX, $yEnd, $startX + $w, $yEnd);
            
            return ['yStart' => $yStart + $headerH + 2, 'yEnd' => $yEnd, 'startX' => $startX];
        } else {
            $pdf->SetDrawColor(0, 0, 0);
            $pdf->SetLineWidth(0.2);
            $pdf->Rect($startX, $yStart, $w, ($yEnd - $yStart));
            
            $headerH = 6.5;
            $pdf->Line($startX, $yStart + $headerH, $startX + $w, $yStart + $headerH);
            
            $currentX = $startX;
            foreach(['no', 'desc', 'qty'] as $key) {
                $currentX += $cols[$key];
                $pdf->Line($currentX, $yStart, $currentX, $yEnd);
            }
            
            $pdf->SetXY($startX, $yStart + 1.2);
            $pdf->SetFont('helvetica', 'B', 8.5);
            $pdf->SetTextColor(0, 0, 0);
            
            $pdf->Cell($cols['no'], $headerH - 2, 'NO', 0, 0, 'C');
            $pdf->Cell($cols['desc'], $headerH - 2, 'NAMA BARANG / DESKRIPSI PRODUK', 0, 0, 'L');
            $pdf->Cell($cols['qty'], $headerH - 2, 'JUMLAH (QTY)', 0, 0, 'C');
            $pdf->Cell($cols['satuan'], $headerH - 2, 'SATUAN', 0, 0, 'C');
            
            return ['yStart' => $yStart + $headerH + 1, 'yEnd' => $yEnd, 'startX' => $startX];
        }
    }

    public function generateSuratJalanPdf($invoice, $settings, $paperSize = 'faktur_half')
    {
        $pdf = $this->createAdaptivePdf('Surat Jalan - ' . $invoice->invoice_number, $paperSize);
        $config = $this->getAdaptiveConfig($paperSize);
        
        $items = $invoice->items;
        $totalItems = count($items);
        $currentItem = 0;
        $cols = $config['sj_cols'];
        
        while ($currentItem < $totalItems || $totalItems == 0) {
            $pdf->AddPage();
            
            $this->drawSuratJalanHeader($pdf, $invoice, $settings, $config);
            $framework = $this->drawSuratJalanTableFramework($pdf, $config);
            
            $y = $framework['yStart'];
            $startX = $framework['startX'];
            
            $isClean = ($config['header_style'] === 'standard_clean');
            $pdf->SetFont('helvetica', '', ($isClean ? 9 : 8.5));
            $pdf->SetTextColor(30, 41, 59);
            
            $rowH = $isClean ? 6 : 4.5;
            
            while ($currentItem < $totalItems) {
                $requiredH = $isClean ? 9 : $rowH;
                if ($y > $framework['yEnd'] - $requiredH) {
                    break;
                }
                
                $item = $items[$currentItem];
                
                $pdf->SetXY($startX, $y);
                
                if ($isClean) {
                    $pdf->Cell($cols['no'], 5, ($currentItem + 1), 0, 0, 'C');
                    
                    $productName = substr($item->product->product_name, 0, 60);
                    $productCode = $item->product->product_code ?? '-';
                    
                    $descX = $pdf->GetX();
                    $pdf->SetFont('helvetica', 'B', 9);
                    $pdf->Cell($cols['desc'], 4, $productName, 0, 0, 'L');
                    $pdf->SetXY($descX, $y + 4);
                    $pdf->SetFont('helvetica', '', 8);
                    $pdf->SetTextColor(100, 116, 139); 
                    $pdf->Cell($cols['desc'], 4, 'SKU: ' . $productCode, 0, 0, 'L');
                    
                    $pdf->SetFont('helvetica', '', 9);
                    $pdf->SetTextColor(30, 41, 59);
                    $pdf->SetXY($descX + $cols['desc'], $y);
                    
                    $pdf->Cell($cols['qty'], 5, number_format($item->quantity, 0), 0, 0, 'C');
                    $pdf->Cell($cols['satuan'], 5, ($item->product->unit->name ?? '-'), 0, 0, 'C');
                    
                    $y += 9;
                    $pdf->SetDrawColor(241, 245, 249);
                    $pdf->Line($startX, $y, $startX + $config['workable_width'], $y);
                    $y += 2;
                } else {
                    $pdf->Cell($cols['no'], $rowH, ($currentItem + 1), 0, 0, 'C');
                    $desc = substr($item->product->product_name, 0, 75);
                    $pdf->Cell($cols['desc'], $rowH, $desc, 0, 0, 'L');
                    $pdf->Cell($cols['qty'], $rowH, number_format($item->quantity, 0), 0, 0, 'C');
                    $pdf->Cell($cols['satuan'], $rowH, ($item->product->unit->name ?? '-'), 0, 0, 'C');
                    $y += $rowH;
                }
                
                $currentItem++;
            }
            
            if ($currentItem >= $totalItems) {
                $yFoot = $config['y_end'] + 6;
                $pdf->SetXY($startX, $yFoot);
                $pdf->SetFont('helvetica', 'B', 8.5);
                
                $w3 = floor($config['workable_width'] / 3);
                
                $pdf->Cell($w3, 4, 'PENGIRIM / SUPIR,', 0, 0, 'C');
                $pdf->Cell($w3, 4, 'HORMAT KAMI,', 0, 0, 'C');
                $pdf->Cell($w3, 4, 'PENERIMA BARANG,', 0, 1, 'C');
                
                $pdf->SetXY($startX, $yFoot + 22);
                $pdf->SetFont('helvetica', 'B', 9);
                $companyName = $settings['company_name'] ?? 'PT. TROIS DINAMIKA SENTOSA';
                
                $pdf->Cell($w3, 4, '(_________________)', 0, 0, 'C');
                $pdf->Cell($w3, 4, $companyName, 0, 0, 'C');
                $pdf->Cell($w3, 4, '(_________________)', 0, 1, 'C');
            }
            
            if ($totalItems == 0) break;
        }

        return $pdf;
    }

    public static function generateDeliveryOrderPdf($deliveryOrder, $paperSize = 'A4', $action = 'I')
    {
        $setting = Setting::getAllSettings();

        $orientation = ($paperSize === 'Faktur_Half') ? 'L' : 'P';

        $pdf = new \TCPDF($orientation, 'mm', PDF_PAGE_FORMAT, true, 'UTF-8', false);
        $pdf->SetCreator(PDF_CREATOR);
        $pdf->SetAuthor($setting['company_name'] ?? 'Trois Dinamika Sentosa');
        $pdf->SetTitle('Surat Jalan - ' . $deliveryOrder->delivery_order_number);

        $pdf->setPrintHeader(false);
        $pdf->setPrintFooter(false);
        
        if ($paperSize === 'Faktur_Half') {
            $pdf->SetMargins(5, 4.5, 5);
            $pdf->SetAutoPageBreak(TRUE, 1);
            $pdf->SetFont('helvetica', '', 9);
            $pdf->AddPage('L', array(139.7, 215.9)); // 8.5" x 5.5" Landscape (Continuous Form Half Page)
        } elseif ($paperSize === 'Faktur_Full') {
            $pdf->SetMargins(8, 6, 8);
            $pdf->SetAutoPageBreak(TRUE, 5);
            $pdf->SetFont('helvetica', '', 9);
            $pdf->AddPage('P', array(241.3, 279.4)); // 9.5" x 11" Portrait
        } else {
            $pdf->SetMargins(10, 8, 10);
            $pdf->SetAutoPageBreak(TRUE, 5);
            $pdf->SetFont('helvetica', '', 9);
            $pdf->AddPage('P', 'A4'); // A4 Portrait
        }

        $parts = self::buildDeliveryOrderHtmlParts($deliveryOrder, $setting, $paperSize);
        
        // Render Main Body
        $pdf->writeHTML($parts['main'], true, false, true, false, '');

        // Position Signature Block at bottom of the page
        $pageHeight = $pdf->getPageHeight();
        $bottomMargin = ($paperSize === 'Faktur_Half') ? 1.5 : 4;
        $sigBoxHeight = ($paperSize === 'Faktur_Half') ? 20 : 25;
        $targetY = $pageHeight - $bottomMargin - $sigBoxHeight;

        if ($pdf->GetY() < $targetY) {
            $pdf->SetY($targetY);
        } else {
            $pdf->Ln(1);
        }

        $pdf->writeHTML($parts['signature'], true, false, true, false, '');

        if ($action === 'S') {
            return $pdf->Output('SJ_' . $deliveryOrder->delivery_order_number . '.pdf', 'S');
        }
        $pdf->Output('SJ_' . $deliveryOrder->delivery_order_number . '.pdf', $action);
        exit;
    }

    public static function buildDeliveryOrderHtmlParts($deliveryOrder, $setting, $paperSize)
    {
        $companyName = htmlspecialchars($setting['company_name'] ?? 'Trois Dinamika Sentosa');
        $companyAddress = htmlspecialchars($setting['company_address'] ?? '');
        $companyPhone = htmlspecialchars($setting['company_phone'] ?? '');
        $companyEmail = htmlspecialchars($setting['company_email'] ?? '');
        
        $client = $deliveryOrder->client;
        $clientName = htmlspecialchars($client ? $client->client_name : '-');
        $clientAddress = htmlspecialchars($client ? ($client->address ?? '-') : '-');
        $clientPhone = htmlspecialchars($client ? ($client->phone_number ?? '-') : '-');

        // Quantity formatter: omit decimal .00, format clean numbers
        $formatQty = function($val) {
            $floatVal = (float)$val;
            if (floor($floatVal) == $floatVal) {
                return number_format($floatVal, 0, ',', '.');
            }
            $formatted = number_format($floatVal, 4, ',', '.');
            return rtrim(rtrim($formatted, '0'), ',');
        };

        $paperSizeLower = strtolower($paperSize);
        $isHalf = ($paperSizeLower === 'faktur_half' || strpos($paperSizeLower, '5.5') !== false || strpos($paperSizeLower, '9x') !== false || strpos($paperSizeLower, '9.5') !== false || strpos($paperSizeLower, 'half') !== false);

        $cellPadding = $isHalf ? '0.8px 2px' : '2.5px 4px';
        $cellFontSize = '9pt';

        $totalItemsCount = count($deliveryOrder->items);
        $totalQuantitySum = 0;

        $itemsHtml = '';
        foreach ($deliveryOrder->items as $index => $item) {
            $prodName = htmlspecialchars($item->product->product_name ?? '-');
            $qtyFormatted = $formatQty($item->quantity);
            $unitName = htmlspecialchars($item->unit_name ?: 'Pcs');
            $remarks = htmlspecialchars($item->remarks ?: '-');

            $totalQuantitySum += (float)$item->quantity;

            $itemsHtml .= '<tr>
                <td width="5%" style="text-align: center; padding: '.$cellPadding.'; font-size: '.$cellFontSize.'; vertical-align: top; color: #000000;">'.($index + 1).'</td>
                <td width="59%" style="padding: '.$cellPadding.'; font-size: '.$cellFontSize.'; vertical-align: top;"><strong style="color: #000000;">'.$prodName.'</strong></td>
                <td width="18%" style="text-align: center; padding: '.$cellPadding.'; font-size: '.$cellFontSize.'; vertical-align: top; color: #000000; font-weight: bold;">'.$qtyFormatted.' '.$unitName.'</td>
                <td width="18%" style="padding: '.$cellPadding.'; font-size: '.$cellFontSize.'; vertical-align: top; color: #000000;">'.$remarks.'</td>
            </tr>';
        }

        $formattedTotalQty = $formatQty($totalQuantitySum);

        $headerFontSize = $isHalf ? '13pt' : '15pt';
        $titleFontSize = $isHalf ? '15pt' : '17pt';

        $companyContact = [];
        if ($companyPhone) $companyContact[] = 'Telp: ' . $companyPhone;
        if ($companyEmail) $companyContact[] = $companyEmail;
        $companyContactStr = implode(' | ', $companyContact);

        $invoiceRef = $deliveryOrder->invoice ? htmlspecialchars($deliveryOrder->invoice->invoice_number) : '-';
        $driverName = htmlspecialchars($deliveryOrder->driver_name ?: '-');
        $licensePlate = htmlspecialchars($deliveryOrder->license_plate ?: '-');
        $deliveryDateFormatted = date('d M Y', strtotime($deliveryOrder->delivery_date));

        $mainHtml = '<table width="100%" cellpadding="0" cellspacing="0">
<tr>
<td width="100%" style="text-align: right; vertical-align: top; padding-bottom: 8px;">
<div style="font-size: '.$titleFontSize.'; font-weight: bold; color: #000000; letter-spacing: 1px; line-height: 16pt;">SURAT JALAN</div>
</td>
</tr>
</table>
<div style="border-bottom: 1px solid #000000; font-size: 1px; line-height: 1px;">&nbsp;</div>
<table width="100%" cellpadding="0" cellspacing="0"><tr><td style="font-size: 8pt; line-height: 8pt;">&nbsp;</td></tr></table>

<table width="100%" cellpadding="0" cellspacing="0">
<tr>
<td width="55%" style="vertical-align: top;">
<div style="line-height: 11.5pt;">
<strong style="font-size: '.$headerFontSize.'; color: #000000;">'.$companyName.'</strong><br>
<span style="font-size: 10pt; color: #000000;">'.$companyAddress.($companyPhone ? ', '.$companyPhone : '').'</span>
</div>

<div style="padding-top: 1px; line-height: 11.5pt;">
<span style="font-size: 10pt; font-weight: bold; color: #000000;">KEPADA YTH (PENERIMA):</span><br>
<strong style="font-size: 10pt; color: #000000;">'.$clientName.'</strong><br>
<span style="font-size: 10pt; color: #000000;">'.$clientAddress.($clientPhone && $clientPhone !== '-' ? ', '.$clientPhone : '').'</span>
</div>
</td>
<td width="3%">&nbsp;</td>
<td width="42%" style="vertical-align: top; line-height: 11.5pt;">
<table width="100%" cellpadding="0" cellspacing="0" style="font-size: 10pt; color: #000000; line-height: 11.5pt;">
<tr>
<td width="48%" style="color: #000000;">No. Surat Jalan</td>
<td width="52%" style="color: #000000; font-weight: bold;">: '.$deliveryOrder->delivery_order_number.'</td>
</tr>
<tr>
<td style="color: #000000;">Tgl. Pengiriman</td>
<td style="color: #000000;">: '.$deliveryDateFormatted.'</td>
</tr>
<tr>
<td style="color: #000000;">No. Ref Invoice</td>
<td style="color: #000000;">: '.$invoiceRef.'</td>
</tr>
<tr>
<td style="color: #000000;">Pengemudi (Driver)</td>
<td style="color: #000000; font-weight: bold;">: '.$driverName.'</td>
</tr>
<tr>
<td style="color: #000000; padding-bottom: 4px;">Plat No. Kendaraan</td>
<td style="color: #000000; font-weight: bold; padding-bottom: 4px;">: '.$licensePlate.'</td>
</tr>
</table>
</td>
</tr>
</table>
<table width="100%" cellpadding="0" cellspacing="0"><tr><td style="font-size: 3pt; line-height: 3pt;">&nbsp;</td></tr></table>

<table width="100%" cellpadding="2" cellspacing="0" style="border-collapse: collapse;">
<thead>
<tr style="color: #000000;">
<th width="5%" style="border-top: 1px solid #000000; border-bottom: 1px solid #000000; text-align: center; font-weight: bold; font-size: 10pt; padding: 2px 1px;">NO</th>
<th width="59%" style="border-top: 1px solid #000000; border-bottom: 1px solid #000000; text-align: left; font-weight: bold; font-size: 10pt; padding: 2px 1px;">DESKRIPSI / NAMA PRODUK</th>
<th width="18%" style="border-top: 1px solid #000000; border-bottom: 1px solid #000000; text-align: center; font-weight: bold; font-size: 10pt; padding: 2px 1px;">JUMLAH (QTY)</th>
<th width="18%" style="border-top: 1px solid #000000; border-bottom: 1px solid #000000; text-align: left; font-weight: bold; font-size: 10pt; padding: 2px 1px;">KETERANGAN</th>
</tr>
</thead>
<tbody>
'.$itemsHtml.'
</tbody>
<tfoot>
<tr style="font-weight: bold; color: #000000;">
<td width="64%" style="border-top: 1px solid #000000; border-bottom: 1px solid #000000; padding: '.$cellPadding.'; font-size: 10pt; text-align: right;">TOTAL:</td>
<td width="18%" style="border-top: 1px solid #000000; border-bottom: 1px solid #000000; padding: '.$cellPadding.'; font-size: 10pt; text-align: center;">'.$formattedTotalQty.'</td>
<td width="18%" style="border-top: 1px solid #000000; border-bottom: 1px solid #000000; padding: '.$cellPadding.'; font-size: 10pt; color: #000000;">('.$totalItemsCount.' Jenis Barang)</td>
</tr>
</tfoot>
</table>';

        $sigFontSize = '8pt';
        $sigGap = $isHalf ? '<br><br><br>' : '<br><br><br><br>';

        $signatureHtml = '<table width="100%" cellpadding="0" cellspacing="0">
<tr>
<td width="33%" style="text-align: center; font-size: '.$sigFontSize.'; color: #000000; font-weight: bold; vertical-align: top;">
Diterima Oleh (Customer),'.$sigGap.'
<span style="font-weight: normal; color: #000000;">( ___________________ )</span>
</td>
<td width="33%" style="text-align: center; font-size: '.$sigFontSize.'; color: #000000; font-weight: bold; vertical-align: top;">
Pengemudi (Driver),'.$sigGap.'
<span style="font-weight: normal; color: #000000;">( ___________________ )</span>
</td>
<td width="34%" style="text-align: center; font-size: '.$sigFontSize.'; color: #000000; font-weight: bold; vertical-align: top;">
Hormat Kami (Pengirim),'.$sigGap.'
<span style="font-weight: normal; color: #000000;">( ___________________ )</span>
</td>
</tr>
</table>';

        return [
            'main' => $mainHtml,
            'signature' => $signatureHtml
        ];
    }

    /**
     * Helper formatting DPP label with factor details (e.g., 11/12 or 0.9xxxx)
     */
    private function formatDppLabel($invoice, string $baseLabel = 'DPP'): string
    {
        $factorText = null;
        if (!empty($invoice->custom_dpp_factor)) {
            $factorText = $this->decimalToFraction(floatval($invoice->custom_dpp_factor));
        } elseif (!empty($invoice->use_custom_dpp_factor)) {
            $factorText = '11/12 (0.91667)';
        } elseif (!empty($invoice->dpp) && !empty($invoice->taxable_amount) && $invoice->taxable_amount > 0) {
            $ratio = $invoice->dpp / $invoice->taxable_amount;
            if (abs($ratio - 1) > 0.001) {
                $factorText = $this->decimalToFraction($ratio);
            }
        }

        if ($factorText) {
            return $baseLabel . ' (' . $factorText . ')';
        }

        return $baseLabel;
    }

    private function decimalToFraction(float $dec): string
    {
        if (abs($dec - (11/12)) < 0.0005) {
            return '11/12 (' . number_format($dec, 5) . ')';
        }

        $tolerance = 1.0E-6;
        $h1 = 1; $h2 = 0; $k1 = 0; $k2 = 1;
        $b = $dec;

        do {
            $a = floor($b);
            $aux = $h1; $h1 = $a * $h1 + $h2; $h2 = $aux;
            $aux = $k1; $k1 = $a * $k1 + $k2; $k2 = $aux;
            if (abs($b - $a) < $tolerance) break;
            $b = 1 / ($b - $a);
        } while (abs($dec - $h1 / $k1) > $tolerance && $k1 <= 1000);

        if ($k1 > 1 && $k1 <= 1000) {
            return "{$h1}/{$k1} (" . number_format($dec, 5) . ')';
        }

        return number_format($dec, 5);
    }

    /**
     * Generate Lembar Kerja Stock Opname Fisik PDF using TCPDF (Memory-Optimized Chunked Renderer)
     */
    public function generateStockOpnameWorksheetPdf($products, $branchName, $filterInfo = [], $action = 'I', $template = null)
    {
        @ini_set('memory_limit', '512M');
        @set_time_limit(300);

        // Resolve Print Template (ID, model, or default fallback)
        if (is_numeric($template)) {
            $template = app(\App\Services\PrintTemplateService::class)->getTemplateForModule('stock_opname', (int)$template);
        } elseif (!$template instanceof \App\Models\PrintTemplate && !is_array($template)) {
            $template = app(\App\Services\PrintTemplateService::class)->getTemplateForModule('stock_opname');
        }

        $templateData = is_array($template) ? $template : $template->toArray();

        if (is_array($templateData)) {
            foreach (['margins', 'header_config', 'columns_config', 'footer_config', 'styling_config'] as $f) {
                if (isset($templateData[$f]) && is_string($templateData[$f])) {
                    $templateData[$f] = json_decode($templateData[$f], true) ?? [];
                }
            }
        }

        // Extract Configuration from Template
        $paperSize = $templateData['paper_size'] ?? 'A4';
        $templateService = app(\App\Services\PrintTemplateService::class);
        $paperDimensions = $templateService->resolvePaperDimensions($paperSize, $templateData);
        $orientation = $templateData['orientation'] ?? 'P';
        $margins = $templateData['margins'] ?? ['top' => 6, 'bottom' => 6, 'left' => 6, 'right' => 6];
        $marginTop = (float)($margins['top'] ?? 6);
        $marginBottom = (float)($margins['bottom'] ?? 6);
        $marginLeft = (float)($margins['left'] ?? 6);
        $marginRight = (float)($margins['right'] ?? 6);

        $styling = $templateData['styling_config'] ?? [];
        $fontSize = (float)($styling['font_size'] ?? 6.8);
        $borderWidth = (float)($styling['border_width'] ?? 0.08);
        $borderColor = $styling['border_color'] ?? '#333333';
        $theme = $styling['theme'] ?? 'ink_saver';

        $headerConfig = $templateData['header_config'] ?? [];
        $docTitle = $headerConfig['custom_title'] ?? 'LEMBAR KERJA STOCK OPNAME FISIK';
        $showCompanyInfo = !isset($headerConfig['show_company_info']) || (bool)$headerConfig['show_company_info'];
        $showMetadata = !isset($headerConfig['show_metadata']) || (bool)$headerConfig['show_metadata'];
        $metaSubtitle = $headerConfig['metadata_subtitle'] ?? 'Sistem Kontrol Audit & Manajemen Persediaan Gudang';

        $footerConfig = $templateData['footer_config'] ?? [];
        $showSignatures = !isset($footerConfig['show_signatures']) || (bool)$footerConfig['show_signatures'];
        $signatures = $footerConfig['signatures'] ?? [];
        $customNotes = $footerConfig['custom_notes'] ?? '';

        // Columns Configuration (Filter visible columns)
        $rawColumns = $templateData['columns_config'] ?? [];
        $visibleColumns = array_values(array_filter($rawColumns, fn($c) => !isset($c['visible']) || (bool)$c['visible']));

        if (empty($visibleColumns)) {
            $visibleColumns = [
                ['key' => 'no', 'label' => 'NO', 'width_pct' => 4, 'align' => 'center', 'visible' => true],
                ['key' => 'sku', 'label' => 'KODE SKU', 'width_pct' => 27, 'align' => 'left', 'visible' => true],
                ['key' => 'name', 'label' => 'NAMA PRODUK & SPESIFIKASI', 'width_pct' => 35, 'align' => 'left', 'visible' => true],
                ['key' => 'unit', 'label' => 'SATUAN', 'width_pct' => 6, 'align' => 'center', 'visible' => true],
                ['key' => 'system_qty', 'label' => 'STOK BUKU', 'width_pct' => 6, 'align' => 'center', 'visible' => true],
                ['key' => 'physical_qty', 'label' => 'HITUNG FISIK', 'width_pct' => 11, 'align' => 'center', 'visible' => true],
                ['key' => 'difference', 'label' => 'SELISIH', 'width_pct' => 11, 'align' => 'center', 'visible' => true],
            ];
        }

        $settings = Setting::getAllSettings();
        $companyName = $settings['company_name'] ?? '';
        $companyAddress = $settings['company_address'] ?? '';
        $companyPhone = $settings['company_phone'] ?? '';

        $categoryName = $filterInfo['category'] ?? 'Semua';
        $brandName = $filterInfo['brand'] ?? 'Semua';
        $batchInfo = $filterInfo['batch_info'] ?? null;
        $printDate = Carbon::now()->translatedFormat('d F Y, H:i') . ' WIB';

        $pdf = new class($orientation, 'mm', $paperDimensions, true, 'UTF-8', false) extends \TCPDF {
            public function Footer() {
                $this->SetY(-8);
                $this->SetFont('helvetica', 'I', 7);
                $this->SetTextColor(80, 80, 80);
                $pageText = 'Halaman ' . $this->getAliasNumPage() . ' dari ' . $this->getAliasNbPages();
                $this->Cell(0, 5, $pageText . '  |  Dokumen Lembar Kerja Stock Opname Fisik', 0, 0, 'C');
            }
        };

        $pdf->SetCreator(PDF_CREATOR);
        $pdf->SetAuthor($companyName ?: 'Stock Opname');
        $pdf->SetTitle($docTitle . ' - ' . $branchName);
        $pdf->setPrintHeader(false);
        $pdf->setPrintFooter(true);
        $pdf->SetMargins($marginLeft, $marginTop, $marginRight);
        $pdf->SetAutoPageBreak(TRUE, $marginBottom);
        $pdf->SetLineWidth($borderWidth);
        $pdf->SetDrawColor(160, 160, 160);

        // Calculate printable width & height based on paper and margins
        $pageW = $pdf->getPageWidth();
        $pageH = $pdf->getPageHeight();
        $printableWidth = $pageW - $marginLeft - $marginRight;
        $printableHeight = $pageH - $marginTop - $marginBottom;

        $totalCount = count($products);

        // Find width in mm for multi-line columns (SKU and Name)
        $skuColWidthMm = 53.46;
        $nameColWidthMm = 69.30;
        foreach ($visibleColumns as $col) {
            $colWidthMm = $printableWidth * (((float)($col['width_pct'] ?? 10)) / 100);
            if (($col['key'] ?? '') === 'sku') $skuColWidthMm = $colWidthMm;
            if (($col['key'] ?? '') === 'name') $nameColWidthMm = $colWidthMm;
        }

        // Dynamic Row Height Calculator
        $calculateRowHeight = function($item) use ($pdf, $skuColWidthMm, $nameColWidthMm, $fontSize) {
            $code = is_array($item) ? ($item['code'] ?? '-') : ($item->code ?? '-');
            $name = is_array($item) ? ($item['name'] ?? '-') : ($item->name ?? '-');
            $sku = substr($code, 0, 32);
            $prodName = substr($name, 0, 45);

            $pdf->SetFont('helvetica', 'B', max(6.0, $fontSize - 0.6));
            $skuLines = $pdf->getNumLines($sku, $skuColWidthMm);

            $pdf->SetFont('helvetica', '', $fontSize);
            $nameLines = $pdf->getNumLines($prodName, $nameColWidthMm);

            $lines = max(1, $skuLines, $nameLines);
            return 4.5 + ($lines - 1) * 3.2;
        };

        // Helper to render table items chunk dynamically based on visible columns
        $renderChunkTable = function($items, $startIdx, $isFirstPage = false) use ($visibleColumns, $fontSize, $borderColor, $theme) {
            $isClassic = ($theme === 'classic');
            $thBg = $isClassic ? '#f1f5f9' : '#ffffff';
            $thColor = '#000000';

            $out = '<table border="1" cellpadding="1.8" cellspacing="0" style="border-collapse: collapse; font-size: ' . $fontSize . 'pt; border: 0.3px solid ' . $borderColor . ';">';
            $out .= '<thead>';
            $out .= '<tr style="background-color: ' . $thBg . '; color: ' . $thColor . '; font-weight: bold; text-align: center;">';
            foreach ($visibleColumns as $col) {
                $align = $col['align'] ?? 'center';
                $out .= '<th width="' . $col['width_pct'] . '%" align="' . $align . '" style="border: 0.3px solid ' . $borderColor . ';">' . htmlspecialchars($col['label'] ?? '') . '</th>';
            }
            $out .= '</tr>';
            $out .= '</thead><tbody>';

            $rowCounter = $startIdx + 1;
            foreach ($items as $item) {
                $code = is_array($item) ? ($item['code'] ?? '-') : ($item->code ?? '-');
                $name = is_array($item) ? ($item['name'] ?? '-') : ($item->name ?? '-');
                $unit = is_array($item) ? ($item['unit'] ?? 'Pcs') : ($item->unit ?? 'Pcs');
                $systemQty = (float)(is_array($item) ? ($item['system_qty'] ?? 0) : ($item->system_qty ?? 0));

                $out .= '<tr style="background-color: #ffffff;">';
                foreach ($visibleColumns as $col) {
                    $key = $col['key'] ?? '';
                    $width = $col['width_pct'] ?? 10;
                    $align = $col['align'] ?? 'center';

                    switch ($key) {
                        case 'no':
                            $out .= '<td width="' . $width . '%" align="center" style="font-weight: bold; border: 0.3px solid #555555;">' . ($rowCounter) . '</td>';
                            break;
                        case 'sku':
                            $out .= '<td width="' . $width . '%" align="' . $align . '" style="font-weight: bold; font-size: ' . max(6.0, $fontSize - 0.6) . 'pt; border: 0.3px solid #555555;">' . htmlspecialchars(substr($code, 0, 32)) . '</td>';
                            break;
                        case 'name':
                            $out .= '<td width="' . $width . '%" align="' . $align . '" style="border: 0.3px solid #555555;">' . htmlspecialchars(substr($name, 0, 45)) . '</td>';
                            break;
                        case 'unit':
                            $out .= '<td width="' . $width . '%" align="center" style="border: 0.3px solid #555555;">' . htmlspecialchars($unit) . '</td>';
                            break;
                        case 'system_qty':
                            $out .= '<td width="' . $width . '%" align="center" style="font-weight: bold; border: 0.3px solid #555555;">' . number_format($systemQty, 0, ',', '.') . '</td>';
                            break;
                        case 'physical_qty':
                        case 'difference':
                        case 'notes':
                            $out .= '<td width="' . $width . '%" style="border: 0.3px solid ' . $borderColor . ';"></td>';
                            break;
                        default:
                            $out .= '<td width="' . $width . '%" align="' . $align . '" style="border: 0.3px solid #555555;"></td>';
                            break;
                    }
                }
                $out .= '</tr>';
                $rowCounter++;
            }

            if (count($items) === 0 && $isFirstPage) {
                $out .= '<tr><td colspan="' . count($visibleColumns) . '" align="center" style="padding: 15px; color: #555555; font-style: italic;">Tidak ada produk yang memenuhi kriteria filter.</td></tr>';
            }

            $out .= '</tbody></table>';
            return $out;
        };

        if ($totalCount === 0) {
            $pdf->AddPage($orientation, $paperDimensions);
            $html1 = '<table width="100%" cellpadding="0" cellspacing="0">';
            if ($companyName && $showCompanyInfo) {
                $html1 .= '<tr><td><strong style="font-size: 11pt; color: #000000;">' . htmlspecialchars(strtoupper($companyName)) . '</strong></td></tr>';
            }
            $html1 .= '</table>';
            $html1 .= '<hr style="border: none; border-top: 0.5px solid #000000; margin: 2px 0 4px 0;">';
            $html1 .= '<div style="text-align: center; margin-bottom: 6px;"><strong style="font-size: 11pt;">' . htmlspecialchars($docTitle) . '</strong></div>';
            $html1 .= $renderChunkTable([], 0, true);
            $pdf->writeHTML($html1, true, false, false, false, '');
        } else {
            // Adaptive Height Budget (mm) based on printable page height:
            // Page 1 header takes ~35-38mm; Page 2+ subheader takes ~10-12mm.
            $maxHeightFirst = max(180.0, $printableHeight - 38.0);
            $maxHeightOther = max(200.0, $printableHeight - 14.0);

            // Smart Pre-Pagination based on actual item height calculation
            $pages = [];
            $currentPageItems = [];
            $currentHeight = 0;
            $targetMax = $maxHeightFirst;

            $itemsCollection = is_array($products) ? $products : $products->all();
            foreach ($itemsCollection as $item) {
                $h = $calculateRowHeight($item);
                if ($currentHeight + $h > $targetMax && !empty($currentPageItems)) {
                    $pages[] = $currentPageItems;
                    $currentPageItems = [$item];
                    $currentHeight = $h;
                    $targetMax = $maxHeightOther;
                } else {
                    $currentPageItems[] = $item;
                    $currentHeight += $h;
                }
            }
            if (!empty($currentPageItems)) {
                $pages[] = $currentPageItems;
            }

            $startItemIdx = 0;

            foreach ($pages as $pIdx => $chunk) {
                $isFirstPage = ($pIdx === 0);
                $pdf->AddPage($orientation, $paperDimensions);
                $chunkCount = count($chunk);

                if ($isFirstPage) {
                    $html1 = '<table width="100%" cellpadding="0" cellspacing="0" style="margin-bottom: 2px;">';
                    $html1 .= '<tr>';
                    $html1 .= '<td width="55%">';
                    if ($companyName && $showCompanyInfo) {
                        $html1 .= '<strong style="font-size: 9.5pt; color: #000000;">' . htmlspecialchars(strtoupper($companyName)) . '</strong><br>';
                    }
                    if ($companyAddress && $showCompanyInfo) {
                        $html1 .= '<span style="font-size: 6.5pt; color: #444444;">' . htmlspecialchars($companyAddress) . ($companyPhone ? ' | Telp: ' . htmlspecialchars($companyPhone) : '') . '</span><br>';
                    }
                    $html1 .= '<span style="font-size: 6.5pt; color: #444444;">' . htmlspecialchars($metaSubtitle) . '</span>';
                    $html1 .= '</td>';
                    $html1 .= '<td width="45%" align="right">';
                    $html1 .= '<div style="border: 0.4px solid #333333; padding: 2px 4px; font-size: 6.8pt; text-align: right; background-color: #ffffff;">';
                    $html1 .= '<strong style="color: #000000;">' . htmlspecialchars($docTitle) . '</strong><br>';
                    $html1 .= '<span style="color: #444444;">Lokasi: ' . htmlspecialchars($branchName) . '  |  Kode: SOP-WS/' . date('Ymd') . '</span>';
                    $html1 .= '</div>';
                    $html1 .= '</td>';
                    $html1 .= '</tr>';
                    $html1 .= '</table>';

                    $html1 .= '<hr style="border: none; border-top: 0.4px solid #000000; margin: 1px 0 2px 0;">';

                    // Compact Metadata Strip
                    if ($showMetadata) {
                        $html1 .= '<table border="1" width="100%" cellpadding="1.0" cellspacing="0" style="font-size: 6.8pt; margin-bottom: 2px; border: 0.3px solid #444444; background-color: #ffffff;">';
                        $html1 .= '<tr>';
                        $html1 .= '<td width="11%"><strong style="color: #222222;">Gudang:</strong></td>';
                        $html1 .= '<td width="27%"><strong style="color: #000000;">' . htmlspecialchars($branchName) . '</strong></td>';
                        $html1 .= '<td width="12%"><strong style="color: #222222;">Waktu Cetak:</strong></td>';
                        $html1 .= '<td width="22%" style="color: #000000;">' . $printDate . '</td>';
                        $html1 .= '<td width="11%"><strong style="color: #222222;">Petugas:</strong></td>';
                        $html1 .= '<td width="17%" style="color: #000000;">.........................</td>';
                        $html1 .= '</tr>';
                        $html1 .= '<tr>';
                        $html1 .= '<td><strong style="color: #222222;">Kategori:</strong></td>';
                        $html1 .= '<td style="color: #000000;">' . htmlspecialchars($categoryName) . '</td>';
                        $html1 .= '<td><strong style="color: #222222;">Merek (Brand):</strong></td>';
                        $html1 .= '<td style="color: #000000;">' . htmlspecialchars($brandName) . '</td>';
                        $html1 .= '<td><strong style="color: #222222;">Total Item:</strong></td>';
                        $html1 .= '<td style="color: #000000;"><strong>' . $totalCount . ' SKU' . ($batchInfo ? ' [' . $batchInfo . ']' : '') . '</strong></td>';
                        $html1 .= '</tr>';
                        $html1 .= '</table>';
                    }

                    $html1 .= $renderChunkTable($chunk, 0, true);
                    $pdf->writeHTML($html1, true, false, false, false, '');
                } else {
                    $subHeader = '<table width="100%" cellpadding="0" cellspacing="0" style="font-size: 6.8pt; color: #444444; margin-bottom: 2px; border-bottom: 0.4px solid #333333;">';
                    $subHeader .= '<tr>';
                    $subHeader .= '<td><strong>' . htmlspecialchars($docTitle) . '</strong> (' . htmlspecialchars($branchName) . ')</td>';
                    $subHeader .= '<td align="right">Item ' . ($startItemIdx + 1) . ' s/d ' . ($startItemIdx + $chunkCount) . '  |  Total: ' . $totalCount . ' SKU</td>';
                    $subHeader .= '</tr></table>';

                    $tableHtml = $renderChunkTable($chunk, $startItemIdx);
                    $pdf->writeHTML($subHeader . $tableHtml, true, false, false, false, '');
                }

                $startItemIdx += $chunkCount;
            }

            // Custom Footnote / Notes if set
            if (!empty($customNotes)) {
                $notesHtml = '<div style="margin-top: 3px; font-size: 6.2pt; color: #555555; font-style: italic; border: 0.3px dashed #888888; padding: 2px 4px;">';
                $notesHtml .= '<strong>Catatan Khusus:</strong> ' . htmlspecialchars($customNotes);
                $notesHtml .= '</div>';
                $pdf->writeHTML($notesHtml, true, false, false, false, '');
            }

            // Signatures block at the end (Dynamic columns based on template with stamp support)
            $this->renderSignaturesWithStamp($pdf, $footerConfig, $marginLeft, $marginRight, $theme);
        }

        $filename = 'Lembar_Kerja_Opname_' . preg_replace('/[^A-Za-z0-9_-]/', '_', $branchName) . '_' . date('Ymd_His') . '.pdf';

        if ($action === 'S') {
            return $pdf->Output('', 'S');
        }

        $disposition = ($action === 'D') ? 'attachment' : 'inline';

        return response($pdf->Output($filename, 'S'))
            ->header('Content-Type', 'application/pdf')
            ->header('Content-Disposition', $disposition . '; filename="' . $filename . '"')
            ->header('Cache-Control', 'no-cache, no-store, must-revalidate')
            ->header('Pragma', 'no-cache')
            ->header('Expires', '0');
    }

    /**
     * Render signature blocks with optional digital signature image and company stamp.
     */
    protected function renderSignaturesWithStamp(
        \TCPDF $pdf, 
        array $footerConfig, 
        float $marginLeft, 
        float $marginRight, 
        string $theme = 'ink_saver'
    ): void {
        $showSignatures = !isset($footerConfig['show_signatures']) || (bool)$footerConfig['show_signatures'];
        $signatures = $footerConfig['signatures'] ?? [];

        if (!$showSignatures || empty($signatures)) {
            return;
        }

        // Custom Notes if set
        $customNotes = $footerConfig['custom_notes'] ?? '';
        if (!empty($customNotes)) {
            $notesHtml = '<div style="margin-top: 3px; font-size: 6.5pt; color: #555555; font-style: italic; border: 0.3px dashed #888888; padding: 2px 4px;">';
            $notesHtml .= '<strong>Catatan Khusus:</strong> ' . htmlspecialchars($customNotes);
            $notesHtml .= '</div>';
            $pdf->writeHTML($notesHtml, true, false, false, false, '');
        }

        // Ensure there is enough vertical space on the page for signatures (at least 38mm)
        // Ensure there is enough vertical space on the page for signatures (at least 45mm)
        if ($pdf->GetY() > ($pdf->getPageHeight() - 45)) {
            $pdf->AddPage();
        }

        $usableWidth = $pdf->getPageWidth() - $marginLeft - $marginRight;
        $count = count($signatures);
        $colWidth = $usableWidth / $count;
        $boxY = $pdf->GetY() + 4;

        // Stamp image path resolution
        $companyStamp = $footerConfig['company_stamp'] ?? [];
        $stampRelative = $companyStamp['image_path'] ?? null;
        $stampImgPath = null;
        if (!empty($stampRelative)) {
            if (file_exists(storage_path('app/public/' . $stampRelative))) {
                $stampImgPath = storage_path('app/public/' . $stampRelative);
            } elseif (file_exists(public_path($stampRelative))) {
                $stampImgPath = public_path($stampRelative);
            }
        }

        $defaultStampSize = (float)($companyStamp['width'] ?? 28);
        $stampOpacity = (float)($companyStamp['opacity'] ?? 0.85);
        if ($stampOpacity > 1.0) {
            $stampOpacity = $stampOpacity / 100.0;
        }
        if ($stampOpacity <= 0) {
            $stampOpacity = 0.85;
        }

        foreach ($signatures as $i => $sig) {
            $colX = $marginLeft + ($i * $colWidth);
            $title = $sig['title'] ?? 'Penanggung Jawab,';
            $subtitle = $sig['subtitle'] ?? '';
            $name = $sig['name'] ?? '( ________________________ )';

            // 1. Print Title
            $pdf->SetXY($colX, $boxY);
            $pdf->SetFont('helvetica', 'B', 7.5);
            $pdf->SetTextColor(30, 41, 59);
            $pdf->Cell($colWidth, 4, $title, 0, 1, 'C');

            // Shared exact center origin for signature column
            $colCenterX = $colX + ($colWidth / 2);
            $sigCenterY = $boxY + 13; // Vertical middle between title and underline

            // 2. Render Signature Image if exists
            $sigRelative = $sig['signature_image'] ?? null;
            if (!empty($sigRelative)) {
                $sigImgPath = null;
                if (file_exists(storage_path('app/public/' . $sigRelative))) {
                    $sigImgPath = storage_path('app/public/' . $sigRelative);
                } elseif (file_exists(public_path($sigRelative))) {
                    $sigImgPath = public_path($sigRelative);
                }

                if ($sigImgPath) {
                    $sigW = (float)($sig['signature_width'] ?? 38);
                    if ($sigW <= 0) $sigW = 38;

                    list($pixW, $pixH) = @getimagesize($sigImgPath);
                    $aspect = ($pixW > 0 && $pixH > 0) ? ($pixW / $pixH) : 2.5;

                    $finalW = $sigW;
                    if (!empty($sig['signature_height']) && (float)$sig['signature_height'] > 0) {
                        $finalH = (float)$sig['signature_height'];
                    } else {
                        $finalH = ($aspect > 0) ? ($sigW / $aspect) : 18;
                    }

                    $sigOffsetX = (float)($sig['signature_offset_x'] ?? 0);
                    $sigOffsetY = (float)($sig['signature_offset_y'] ?? 0);

                    $sigX = $colCenterX - ($finalW / 2) + $sigOffsetX;
                    $sigY = $sigCenterY - ($finalH / 2) + $sigOffsetY;

                    $pdf->Image($sigImgPath, $sigX, $sigY, $finalW, $finalH, '', '', '', false, 300, '', false, false, 0, false);
                }
            }

            // 3. Render Company Stamp if enabled for this signature
            if (!empty($sig['has_stamp']) && $stampImgPath) {
                $customSize = isset($sig['stamp_size']) && is_numeric($sig['stamp_size']) ? (float)$sig['stamp_size'] : 0;
                $stampSize = ($customSize > 0) ? $customSize : $defaultStampSize;
                if ($stampSize <= 0) $stampSize = 28;
                $stampOffsetX = (float)($sig['stamp_offset_x'] ?? 0);
                $stampOffsetY = (float)($sig['stamp_offset_y'] ?? -10);

                $stampX = $colCenterX - ($stampSize / 2) + $stampOffsetX;
                $stampY = $sigCenterY - ($stampSize / 2) + $stampOffsetY;

                $pdf->SetAlpha($stampOpacity);
                $pdf->Image($stampImgPath, $stampX, $stampY, $stampSize, $stampSize, '', '', '', false, 300, '', false, false, 0, false);
                $pdf->SetAlpha(1.0);
            }

            // 4. Print Name line / Person name
            $pdf->SetXY($colX, $boxY + 23);
            $pdf->SetFont('helvetica', 'B', 7.5);
            $pdf->SetTextColor(15, 23, 42);
            $pdf->Cell($colWidth, 4, $name, 0, 1, 'C');

            // 5. Print Subtitle
            if (!empty($subtitle)) {
                $pdf->SetXY($colX, $boxY + 27);
                $pdf->SetFont('helvetica', '', 6.8);
                $pdf->SetTextColor(100, 116, 139);
                $pdf->Cell($colWidth, 3.5, $subtitle, 0, 1, 'C');
            }
        }

        // Advance cursor below signatures safely
        $pdf->SetY($boxY + 34);
        $pdf->SetTextColor(0, 0, 0);
    }

    /**
     * Generate Stock Card (Kartu Stok) PDF with dynamic template support
     */
    public function generateStockCardPdf(
        $product,
        $stockCardData,
        $openingStock,
        $endingStock,
        $openingValue,
        $endingValue,
        $startDate,
        $endDate,
        $branchName,
        $action = 'I',
        $template = null
    ) {
        @ini_set('memory_limit', '512M');
        @set_time_limit(300);

        // Resolve Print Template
        if (is_numeric($template)) {
            $template = app(\App\Services\PrintTemplateService::class)->getTemplateForModule('stock_card', (int)$template);
        } elseif (!$template instanceof \App\Models\PrintTemplate && !is_array($template)) {
            $template = app(\App\Services\PrintTemplateService::class)->getTemplateForModule('stock_card');
        }

        $templateData = is_array($template) ? $template : $template->toArray();

        if (is_array($templateData)) {
            foreach (['margins', 'header_config', 'columns_config', 'footer_config', 'styling_config'] as $f) {
                if (isset($templateData[$f]) && is_string($templateData[$f])) {
                    $templateData[$f] = json_decode($templateData[$f], true) ?? [];
                }
            }
        }

        // Extract Configuration from Template
        $paperSize = $templateData['paper_size'] ?? 'A4';
        $templateService = app(\App\Services\PrintTemplateService::class);
        $paperDimensions = $templateService->resolvePaperDimensions($paperSize, $templateData);
        $orientation = $templateData['orientation'] ?? 'L';
        $margins = $templateData['margins'] ?? ['top' => 8, 'bottom' => 8, 'left' => 10, 'right' => 10];
        $marginTop = (float)($margins['top'] ?? 8);
        $marginBottom = (float)($margins['bottom'] ?? 8);
        $marginLeft = (float)($margins['left'] ?? 10);
        $marginRight = (float)($margins['right'] ?? 10);

        $styling = $templateData['styling_config'] ?? [];
        $fontSize = (float)($styling['font_size'] ?? 7.2);
        $borderWidth = (float)($styling['border_width'] ?? 0.08);
        $borderColor = $styling['border_color'] ?? '#333333';
        $theme = $styling['theme'] ?? 'ink_saver';

        $headerConfig = $templateData['header_config'] ?? [];
        $docTitle = $headerConfig['custom_title'] ?? 'KARTU STOK PERSEDIAAN';
        $showCompanyInfo = !isset($headerConfig['show_company_info']) || (bool)$headerConfig['show_company_info'];
        $showMetadata = !isset($headerConfig['show_metadata']) || (bool)$headerConfig['show_metadata'];
        $showProductCard = !isset($headerConfig['show_product_card']) || (bool)$headerConfig['show_product_card'];
        $showKpiSummary = !isset($headerConfig['show_kpi_summary']) || (bool)$headerConfig['show_kpi_summary'];

        $footerConfig = $templateData['footer_config'] ?? [];

        // Columns Configuration (Filter visible columns)
        $rawColumns = $templateData['columns_config'] ?? [];
        $visibleColumns = array_values(array_filter($rawColumns, fn($c) => !isset($c['visible']) || (bool)$c['visible']));

        if (empty($visibleColumns)) {
            $visibleColumns = [
                ['key' => 'no', 'label' => 'NO', 'width_pct' => 4, 'align' => 'center', 'visible' => true],
                ['key' => 'date', 'label' => 'TANGGAL', 'width_pct' => 8, 'align' => 'center', 'visible' => true],
                ['key' => 'reference', 'label' => 'NO. REFERENSI', 'width_pct' => 13, 'align' => 'left', 'visible' => true],
                ['key' => 'type', 'label' => 'TIPE TRANSAKSI', 'width_pct' => 11, 'align' => 'left', 'visible' => true],
                ['key' => 'branch', 'label' => 'GUDANG / CABANG', 'width_pct' => 12, 'align' => 'left', 'visible' => true],
                ['key' => 'in', 'label' => 'MASUK', 'width_pct' => 7, 'align' => 'center', 'visible' => true],
                ['key' => 'out', 'label' => 'KELUAR', 'width_pct' => 7, 'align' => 'center', 'visible' => true],
                ['key' => 'balance', 'label' => 'SALDO QTY', 'width_pct' => 8, 'align' => 'right', 'visible' => true],
                ['key' => 'unit_cost', 'label' => 'UNIT COST', 'width_pct' => 9, 'align' => 'right', 'visible' => true],
                ['key' => 'tx_value', 'label' => 'NILAI MUTASI', 'width_pct' => 9, 'align' => 'right', 'visible' => true],
                ['key' => 'balance_value', 'label' => 'VALUASI AKHIR', 'width_pct' => 12, 'align' => 'right', 'visible' => true],
            ];
        }

        // Normalize widths to 100%
        $sumWidth = array_sum(array_column($visibleColumns, 'width_pct'));
        if ($sumWidth > 0 && abs($sumWidth - 100) > 0.1) {
            foreach ($visibleColumns as &$col) {
                $col['width_pct'] = round(($col['width_pct'] / $sumWidth) * 100, 2);
            }
            unset($col);
        }

        $settings = Setting::getAllSettings();
        $companyName = $settings['company_name'] ?? 'TROIS DINAMIKA SENTOSA';
        $companyAddress = $settings['company_address'] ?? '';
        $companyPhone = $settings['company_phone'] ?? '';

        $formattedStart = Carbon::parse($startDate)->format('d M Y');
        $formattedEnd = Carbon::parse($endDate)->format('d M Y');

        $pdf = new class($orientation, 'mm', $paperDimensions, true, 'UTF-8', false) extends \TCPDF {
            public function Footer() {
                $this->SetY(-8);
                $this->SetFont('helvetica', 'I', 7);
                $this->SetTextColor(80, 80, 80);
                $this->Cell(0, 5, 'Hal ' . $this->getAliasNumPage() . ' dari ' . $this->getAliasNbPages(), 0, 0, 'R');
            }
        };

        $pdf->SetCreator('Trois Dinamika Sentosa ERP');
        $pdf->SetAuthor($companyName);
        $pdf->SetTitle($docTitle . ' - ' . ($product->product_code ?? $product->product_name));
        $pdf->setPrintHeader(false);
        $pdf->setPrintFooter(true);
        $pdf->SetMargins($marginLeft, $marginTop, $marginRight);
        $pdf->SetAutoPageBreak(true, $marginBottom + 8);
        $pdf->AddPage($orientation, $paperDimensions);

        $pageWidth = $pdf->getPageWidth();
        $usableWidth = $pageWidth - $marginLeft - $marginRight;

        // 1. HEADER PERUSAHAAN & JUDUL DOKUMEN
        $headerHtml = '<table cellpadding="1" cellspacing="0" style="width: 100%; border-bottom: 1.5px solid ' . ($theme === 'classic' ? '#0f172a' : '#222222') . '; padding-bottom: 3px;"><tr>';
        
        $headerHtml .= '<td style="width: 55%;">';
        if ($showCompanyInfo) {
            $headerHtml .= '<span style="font-size: 11pt; font-weight: bold; color: #000000;">' . htmlspecialchars($companyName) . '</span><br>';
            if ($companyAddress || $companyPhone) {
                $headerHtml .= '<span style="font-size: 7.5pt; color: #444444;">' . htmlspecialchars($companyAddress) . ($companyPhone ? ' | Telp: ' . htmlspecialchars($companyPhone) : '') . '</span><br>';
            }
        }
        $headerHtml .= '<span style="font-size: 8pt; font-weight: bold; color: #0284c7;">Lokasi / Gudang: ' . htmlspecialchars($branchName) . '</span>';
        $headerHtml .= '</td>';

        $headerHtml .= '<td style="width: 45%; text-align: right;">';
        $headerHtml .= '<span style="font-size: 13pt; font-weight: 900; color: #000000; letter-spacing: 0.5px;">' . htmlspecialchars($docTitle) . '</span><br>';
        if ($showMetadata) {
            $headerHtml .= '<span style="font-size: 8pt; color: #444444;">Periode: <strong>' . $formattedStart . '</strong> s/d <strong>' . $formattedEnd . '</strong></span><br>';
            $headerHtml .= '<span style="font-size: 7pt; color: #666666;">Dicetak: ' . date('d/m/Y H:i') . '</span>';
        }
        $headerHtml .= '</td>';
        $headerHtml .= '</tr></table>';

        $pdf->writeHTML($headerHtml, true, false, false, false, '');

        // 2. KARTU IDENTITAS PRODUK
        $unitName = $product->unit ? (is_object($product->unit) ? $product->unit->name : $product->unit) : 'Pcs';
        $categoryName = $product->category ? (is_object($product->category) ? ($product->category->name ?? $product->category->category_name ?? '-') : $product->category) : '-';
        $brandName = $product->brand ? (is_object($product->brand) ? ($product->brand->name ?? $product->brand->brand_name ?? '-') : $product->brand) : '-';

        if ($showProductCard) {
            $productBoxBg = ($theme === 'classic') ? '#f8fafc' : '#ffffff';
            $productBoxBorder = ($theme === 'classic') ? '#cbd5e1' : '#333333';
            $productBoxHtml = '
            <table cellpadding="3" cellspacing="0" style="width: 100%; margin-top: 3px; background-color: ' . $productBoxBg . '; border: ' . $borderWidth . 'pt solid ' . $productBoxBorder . ';">
                <tr>
                    <td style="width: 25%; font-size: 8pt;"><strong>KODE PRODUK:</strong> <span style="font-family: courier; color: #0284c7; font-weight: bold;">' . htmlspecialchars($product->product_code ?? '-') . '</span></td>
                    <td style="width: 35%; font-size: 8pt;"><strong>NAMA PRODUK:</strong> ' . htmlspecialchars($product->product_name) . '</td>
                    <td style="width: 20%; font-size: 8pt;"><strong>KATEGORI / MEREK:</strong> ' . htmlspecialchars($categoryName . ' / ' . $brandName) . '</td>
                    <td style="width: 20%; font-size: 8pt; text-align: right;"><strong>SATUAN:</strong> ' . htmlspecialchars($unitName) . '</td>
                </tr>
            </table>';
            $pdf->writeHTML($productBoxHtml, true, false, false, false, '');
        }

        // 3. KPI SUMMARY CARDS
        $totalIn = 0;
        $totalOut = 0;
        $totalInValue = 0;
        $totalOutValue = 0;
        foreach ($stockCardData as $row) {
            $totalIn += $row->in;
            $totalOut += $row->out;
            if ($row->in > 0) $totalInValue += $row->tx_value;
            if ($row->out > 0) $totalOutValue += $row->tx_value;
        }

        if ($showKpiSummary) {
            $summaryHtml = '
            <table cellpadding="3" cellspacing="2" style="width: 100%; margin-top: 3px; margin-bottom: 3px;">
                <tr>
                    <td style="width: 25%; background-color: ' . ($theme === 'classic' ? '#f1f5f9' : '#ffffff') . '; border: ' . $borderWidth . 'pt solid #94a3b8; text-align: center;">
                        <span style="font-size: 6.5pt; color: #475569; text-transform: uppercase;">SALDO AWAL (' . $formattedStart . ')</span><br>
                        <span style="font-size: 9.5pt; font-weight: bold; font-family: courier; color: #0f172a;">' . number_format($openingStock, 0, ',', '.') . ' ' . $unitName . '</span><br>
                        <span style="font-size: 7pt; color: #334155; font-family: courier;">Rp ' . number_format($openingValue, 0, ',', '.') . '</span>
                    </td>
                    <td style="width: 25%; background-color: ' . ($theme === 'classic' ? '#ecfdf5' : '#ffffff') . '; border: ' . $borderWidth . 'pt solid #94a3b8; text-align: center;">
                        <span style="font-size: 6.5pt; color: #065f46; text-transform: uppercase;">TOTAL MUTASI MASUK (IN)</span><br>
                        <span style="font-size: 9.5pt; font-weight: bold; font-family: courier; color: #059669;">+' . number_format($totalIn, 0, ',', '.') . ' ' . $unitName . '</span><br>
                        <span style="font-size: 7pt; color: #047857; font-family: courier;">+Rp ' . number_format($totalInValue, 0, ',', '.') . '</span>
                    </td>
                    <td style="width: 25%; background-color: ' . ($theme === 'classic' ? '#fff1f2' : '#ffffff') . '; border: ' . $borderWidth . 'pt solid #94a3b8; text-align: center;">
                        <span style="font-size: 6.5pt; color: #9f1239; text-transform: uppercase;">TOTAL MUTASI KELUAR (OUT)</span><br>
                        <span style="font-size: 9.5pt; font-weight: bold; font-family: courier; color: #e11d48;">-' . number_format($totalOut, 0, ',', '.') . ' ' . $unitName . '</span><br>
                        <span style="font-size: 7pt; color: #be123c; font-family: courier;">-Rp ' . number_format($totalOutValue, 0, ',', '.') . '</span>
                    </td>
                    <td style="width: 25%; background-color: ' . ($theme === 'classic' ? '#f0f9ff' : '#ffffff') . '; border: ' . $borderWidth . 'pt solid #94a3b8; text-align: center;">
                        <span style="font-size: 6.5pt; color: #0369a1; text-transform: uppercase;">SALDO AKHIR (' . $formattedEnd . ')</span><br>
                        <span style="font-size: 9.5pt; font-weight: bold; font-family: courier; color: #0284c7;">' . number_format($endingStock, 0, ',', '.') . ' ' . $unitName . '</span><br>
                        <span style="font-size: 7pt; color: #0369a1; font-family: courier;">Rp ' . number_format($endingValue, 0, ',', '.') . '</span>
                    </td>
                </tr>
            </table>';
            $pdf->writeHTML($summaryHtml, true, false, false, false, '');
        }

        // 4. TABEL BUKU KARTU STOK
        $thBg = ($theme === 'classic') ? '#0f172a' : '#ffffff';
        $thColor = ($theme === 'classic') ? '#ffffff' : '#000000';
        $tableHtml = '<table cellpadding="2" cellspacing="0" border="1" style="width: 100%; border-collapse: collapse; font-size: ' . $fontSize . 'pt; border-color: ' . $borderColor . ';">';
        
        // Header Kolom
        $tableHtml .= '<thead><tr style="background-color: ' . $thBg . '; color: ' . $thColor . '; font-weight: bold; text-align: center;">';
        foreach ($visibleColumns as $col) {
            $tableHtml .= '<th style="width: ' . $col['width_pct'] . '%; text-align: ' . ($col['align'] ?? 'center') . ';">' . htmlspecialchars($col['label']) . '</th>';
        }
        $tableHtml .= '</tr></thead>';

        $tableHtml .= '<tbody>';

        // Baris Saldo Awal (jika ada kolom balance)
        $hasBalance = count(array_filter($visibleColumns, fn($c) => $c['key'] === 'balance')) > 0;
        if ($hasBalance) {
            $tableHtml .= '<tr style="background-color: ' . ($theme === 'classic' ? '#fef3c7' : '#ffffff') . '; font-weight: bold;">';
            $beforeBalCols = 0;
            foreach ($visibleColumns as $col) {
                if ($col['key'] === 'balance') break;
                $beforeBalCols++;
            }
            if ($beforeBalCols > 0) {
                $tableHtml .= '<td colspan="' . $beforeBalCols . '" style="text-align: right; color: #92400e;">SALDO AWAL PER ' . $formattedStart . '</td>';
            }
            $tableHtml .= '<td style="text-align: right; font-family: courier; font-weight: bold;">' . number_format($openingStock, 0, ',', '.') . '</td>';
            
            $afterBalCols = count($visibleColumns) - $beforeBalCols - 1;
            if ($afterBalCols > 0) {
                $hasValuation = count(array_filter($visibleColumns, fn($c) => $c['key'] === 'balance_value')) > 0;
                if ($hasValuation && $afterBalCols >= 2) {
                    $tableHtml .= '<td colspan="' . ($afterBalCols - 1) . '" style="text-align: center; color: #94a3b8;">-</td>';
                    $tableHtml .= '<td style="text-align: right; font-family: courier; font-weight: bold;">Rp ' . number_format($openingValue, 0, ',', '.') . '</td>';
                } else {
                    $tableHtml .= '<td colspan="' . $afterBalCols . '" style="text-align: center; color: #94a3b8;">-</td>';
                }
            }
            $tableHtml .= '</tr>';
        }

        // Data Rows
        $no = 1;
        if (empty($stockCardData)) {
            $tableHtml .= '<tr><td colspan="' . count($visibleColumns) . '" style="text-align: center; padding: 8px; color: #94a3b8; font-style: italic;">Tidak ada mutasi pergerakan barang pada rentang tanggal terpilih.</td></tr>';
        } else {
            foreach ($stockCardData as $row) {
                $bg = ($theme === 'classic' && $no % 2 === 0) ? '#f8fafc' : '#ffffff';
                $tableHtml .= '<tr style="background-color: ' . $bg . ';">';

                foreach ($visibleColumns as $col) {
                    $key = $col['key'];
                    $align = $col['align'] ?? 'left';
                    $width = $col['width_pct'];
                    $val = '';

                    switch ($key) {
                        case 'no':
                            $val = $no;
                            break;
                        case 'date':
                            $val = Carbon::parse($row->date)->format('d/m/Y');
                            break;
                        case 'reference':
                            $val = '<strong>' . htmlspecialchars($row->reference) . '</strong>';
                            break;
                        case 'type':
                            $val = htmlspecialchars($row->type);
                            break;
                        case 'branch':
                            $val = htmlspecialchars(!empty($row->branch_name) ? $row->branch_name : '-');
                            break;
                        case 'in':
                            $val = $row->in > 0 ? '+' . number_format($row->in, 0, ',', '.') : '-';
                            break;
                        case 'out':
                            $val = $row->out > 0 ? '-' . number_format($row->out, 0, ',', '.') : '-';
                            break;
                        case 'balance':
                            $val = number_format($row->balance, 0, ',', '.');
                            break;
                        case 'unit_cost':
                            $val = 'Rp ' . number_format($row->unit_cost, 0, ',', '.');
                            break;
                        case 'tx_value':
                            $sign = $row->in > 0 ? '+' : ($row->out > 0 ? '-' : '');
                            $val = $sign . 'Rp ' . number_format($row->tx_value, 0, ',', '.');
                            break;
                        case 'balance_value':
                            $val = 'Rp ' . number_format($row->balance_value, 0, ',', '.');
                            break;
                    }

                    $fontFamily = in_array($key, ['date', 'reference', 'in', 'out', 'balance', 'unit_cost', 'tx_value', 'balance_value']) ? 'font-family: courier;' : '';
                    $tableHtml .= '<td style="width: ' . $width . '%; text-align: ' . $align . '; ' . $fontFamily . '">' . $val . '</td>';
                }

                $tableHtml .= '</tr>';
                $no++;
            }
        }

        // Baris Saldo Akhir
        if ($hasBalance) {
            $tableHtml .= '<tr style="background-color: ' . ($theme === 'classic' ? '#e0f2fe' : '#ffffff') . '; font-weight: bold; border-top: 1.5px solid #0284c7;">';
            $beforeBalCols = 0;
            foreach ($visibleColumns as $col) {
                if ($col['key'] === 'balance') break;
                $beforeBalCols++;
            }
            if ($beforeBalCols > 0) {
                $tableHtml .= '<td colspan="' . $beforeBalCols . '" style="text-align: right; color: #0284c7;">SALDO AKHIR PER ' . $formattedEnd . '</td>';
            }
            $tableHtml .= '<td style="text-align: right; font-family: courier; font-weight: bold; color: #0284c7;">' . number_format($endingStock, 0, ',', '.') . '</td>';

            $afterBalCols = count($visibleColumns) - $beforeBalCols - 1;
            if ($afterBalCols > 0) {
                $hasValuation = count(array_filter($visibleColumns, fn($c) => $c['key'] === 'balance_value')) > 0;
                if ($hasValuation && $afterBalCols >= 2) {
                    $tableHtml .= '<td colspan="' . ($afterBalCols - 1) . '" style="text-align: center; color: #94a3b8;">-</td>';
                    $tableHtml .= '<td style="text-align: right; font-family: courier; font-weight: bold; color: #0284c7;">Rp ' . number_format($endingValue, 0, ',', '.') . '</td>';
                } else {
                    $tableHtml .= '<td colspan="' . $afterBalCols . '" style="text-align: center; color: #94a3b8;">-</td>';
                }
            }
            $tableHtml .= '</tr>';
        }

        $tableHtml .= '</tbody></table>';

        $pdf->writeHTML($tableHtml, true, false, false, false, '');

        // 5. SIGNATURE BLOCK WITH COMPANY STAMP
        $this->renderSignaturesWithStamp($pdf, $footerConfig, $marginLeft, $marginRight, $theme);

        $cleanCode = preg_replace('/[^A-Za-z0-9_-]/', '', $product->product_code ?: $product->product_name);
        $filename = 'Kartu_Stok_' . $cleanCode . '_' . date('Ymd_His') . '.pdf';

        if ($action === 'S') {
            return $pdf->Output('', 'S');
        }

        if ($action === 'TCPDF' || $action === 'OBJECT') {
            return $pdf;
        }

        $disposition = ($action === 'D') ? 'attachment' : 'inline';

        return response($pdf->Output($filename, 'S'))
            ->header('Content-Type', 'application/pdf')
            ->header('Content-Disposition', $disposition . '; filename="' . $filename . '"')
            ->header('Cache-Control', 'no-cache, no-store, must-revalidate')
            ->header('Pragma', 'no-cache')
            ->header('Expires', '0');
    }
}