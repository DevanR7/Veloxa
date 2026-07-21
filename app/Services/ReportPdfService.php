<?php

namespace App\Services;

use TCPDF;
use Carbon\Carbon;
use Illuminate\Support\Facades\Log;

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
        $pdf->SetAuthor('Sistem ERP Veloxa');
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

    private function createDotMatrixPdf($title = 'Dokumen')
    {
        // 9.5" x 5.5" = 241.3mm x 139.7mm (L landscape forces width 241.3 and height 139.7)
        $pdf = new TCPDF('L', 'mm', [139.7, 241.3], true, 'UTF-8', false);

        $pdf->SetCreator(PDF_CREATOR);
        $pdf->SetAuthor('Sistem ERP Veloxa');
        $pdf->SetTitle($title);

        $pdf->setPrintHeader(false);
        $pdf->setPrintFooter(false);

        $pdf->SetMargins(10, 8, 10);
        $pdf->SetAutoPageBreak(FALSE, 0);

        // Menggunakan font Helvetica untuk tampilan modern dan bersih
        $pdf->SetFont('helvetica', '', 9);

        return $pdf;
    }

    private function drawInvoiceHeader($pdf, $invoice, $settings, $documentTitle) {
        // Kiri Atas: Informasi Perusahaan & Customer
        $pdf->SetXY(10, 10);
        $pdf->SetFont('helvetica', 'B', 11);
        $pdf->SetTextColor(0, 0, 0);
        $pdf->Cell(110, 5, $settings['company_name'] ?? 'VELOXA ERP SYSTEM', 0, 1, 'L');
        
        $pdf->SetFont('helvetica', '', 8);
        $pdf->SetTextColor(0, 0, 0);
        $pdf->Cell(110, 4, 'Telp: ' . ($settings['company_phone'] ?? '-'), 0, 1, 'L');

        $pdf->SetY(24);
        $pdf->SetFont('helvetica', 'B', 8);
        $pdf->SetTextColor(0, 0, 0);
        $pdf->Cell(20, 4, 'TAGIHAN KE:', 0, 1, 'L');
        $pdf->SetFont('helvetica', 'B', 10);
        $pdf->SetTextColor(0, 0, 0);
        $pdf->Cell(110, 4, $invoice->client->client_name, 0, 1, 'L');
        $pdf->SetFont('helvetica', '', 8);
        $pdf->SetTextColor(0, 0, 0);
        $pdf->MultiCell(110, 4, $invoice->client->address ?? '-', 0, 'L', 0, 1, '', '', true);

        // Kanan Atas: Judul & Meta Informasi
        $pdf->SetXY(140, 13);
        $pdf->SetFont('helvetica', 'B', 20);
        $pdf->SetTextColor(0, 0, 0);
        $pdf->Cell(91.3, 8, strtoupper($documentTitle), 0, 1, 'R');
        
        $pdf->SetFont('helvetica', '', 8.5);
        $startX = 155;
        $pdf->SetXY($startX, 23);
        $pdf->SetTextColor(0, 0, 0);
        $pdf->Cell(25, 4, 'No. Faktur', 0, 0, 'L');
        $pdf->SetFont('helvetica', 'B', 8.5);
        $pdf->Cell(0, 4, ': ' . $invoice->invoice_number, 0, 1, 'L');
        
        $pdf->SetX($startX);
        $pdf->SetFont('helvetica', '', 8.5);
        $pdf->Cell(25, 4, 'Tgl Faktur', 0, 0, 'L');
        $pdf->Cell(0, 4, ': ' . \Carbon\Carbon::parse($invoice->order_date)->format('d/m/Y'), 0, 1, 'L');
        
        $pdf->SetX($startX);
        $pdf->Cell(25, 4, 'Jatuh Tempo', 0, 0, 'L');
        $pdf->Cell(0, 4, ': ' . ($invoice->due_date ? \Carbon\Carbon::parse($invoice->due_date)->format('d/m/Y') : '-'), 0, 1, 'L');

        $pdf->SetX($startX);
        $pdf->Cell(25, 4, 'Salesman', 0, 0, 'L');
        $pdf->Cell(0, 4, ': ' . ($invoice->sales ? $invoice->sales->name : '-'), 0, 1, 'L');
    }

    private function drawInvoiceTableFramework($pdf) {
        $yStart = 40;
        $yEnd = 106;
        
        // Border Luar Kotak Utama - Solid Black
        $pdf->SetDrawColor(0, 0, 0);
        $pdf->SetLineWidth(0.2);
        $pdf->Rect(10, $yStart, 221.3, ($yEnd - $yStart));
        $pdf->Line(10, $yStart + 6.5, 231.3, $yStart + 6.5); // Garis bawah header
        
        // Garis Pembagi Kolom Vertikal - Solid Black
        $cols = [20, 105, 135, 160, 190]; // X positions internal
        foreach ($cols as $x) {
            $pdf->Line($x, $yStart, $x, $yEnd);
        }
        
        // Text Header Tabel
        $pdf->SetXY(10, $yStart + 1.2);
        $pdf->SetFont('helvetica', 'B', 8.5);
        $pdf->SetTextColor(0, 0, 0);
        $pdf->Cell(10, 4.5, 'NO', 0, 0, 'C');
        $pdf->Cell(85, 4.5, 'DESKRIPSI BARANG / PRODUK', 0, 0, 'L');
        $pdf->Cell(30, 4.5, 'QTY / SATUAN', 0, 0, 'C');
        $pdf->Cell(25, 4.5, 'HARGA (RP)', 0, 0, 'R');
        $pdf->Cell(30, 4.5, 'SUBTOTAL (RP)', 0, 0, 'R');
        $pdf->Cell(31.3, 4.5, 'TOTAL NET (RP)', 0, 0, 'R');
        
        return ['yStart' => $yStart + 7.5, 'yEnd' => $yEnd];
    }

    public function generateInvoicePdf($invoice, $settings, $bankAccounts, $documentTitle)
    {
        $pdf = $this->createDotMatrixPdf($documentTitle . ' - ' . $invoice->invoice_number);
        
        $items = $invoice->items;
        $totalItems = count($items);
        $currentItem = 0;
        
        while ($currentItem < $totalItems || $totalItems == 0) {
            $pdf->AddPage();
            
            $this->drawInvoiceHeader($pdf, $invoice, $settings, $documentTitle);
            $framework = $this->drawInvoiceTableFramework($pdf);
            
            $y = $framework['yStart'];
            $pdf->SetFont('helvetica', '', 8.5);
            $pdf->SetTextColor(0, 0, 0);
            
            // Draw items for this page (tanpa garis pemisah antar-item agar clean)
            while ($currentItem < $totalItems) {
                if ($y > $framework['yEnd'] - 4.5) {
                    break; // Need new page
                }
                
                $item = $items[$currentItem];
                
                $pdf->SetXY(10, $y);
                $pdf->Cell(10, 4.5, ($currentItem + 1), 0, 0, 'C');
                
                $desc = substr($item->product->product_name, 0, 45);
                $pdf->Cell(85, 4.5, $desc, 0, 0, 'L');
                
                $qtyUom = number_format($item->quantity, 0) . ' ' . ($item->product->unit->name ?? 'Pcs');
                $pdf->Cell(30, 4.5, $qtyUom, 0, 0, 'C');
                
                $pdf->Cell(25, 4.5, number_format($item->price_per_unit, 0, ',', '.'), 0, 0, 'R');
                $pdf->Cell(30, 4.5, number_format($item->price_per_unit * $item->quantity, 0, ',', '.'), 0, 0, 'R');
                $pdf->Cell(31.3, 4.5, number_format($item->subtotal, 0, ',', '.'), 0, 0, 'R');
                
                $y += 4.5;
                $currentItem++;
            }
            
            // If this is the last page, draw the footer
            if ($currentItem >= $totalItems) {
                // Catatan & Bank Info (Left Side)
                $pdf->SetXY(10, 108);
                $pdf->SetFont('helvetica', 'B', 8);
                $pdf->SetTextColor(0, 0, 0);
                $pdf->Cell(75, 4, 'CATATAN / KETERANGAN:', 0, 1, 'L');
                $pdf->SetFont('helvetica', '', 8);
                $pdf->MultiCell(75, 3.5, ($invoice->notes ?? '-'), 0, 'L', 0, 1, '', '', true);
                
                if (count($bankAccounts) > 0) {
                    $pdf->SetY(119);
                    $pdf->SetFont('helvetica', 'B', 8);
                    $pdf->Cell(75, 3.5, 'PEMBAYARAN TRANSFER:', 0, 1, 'L');
                    $pdf->SetFont('helvetica', '', 8);
                    $pdf->Cell(75, 3.5, $bankAccounts[0]->bank_name . ' - ' . $bankAccounts[0]->account_number, 0, 1, 'L');
                    $pdf->Cell(75, 3.5, 'A/N: ' . $bankAccounts[0]->account_name, 0, 1, 'L');
                }
                
                // Tanda Tangan (Center Middle)
                $pdf->SetXY(87, 109);
                $pdf->SetFont('helvetica', 'B', 8.5);
                $pdf->SetTextColor(0, 0, 0);
                $pdf->Cell(30, 4, 'HORMAT KAMI,', 0, 0, 'C');
                $pdf->Cell(30, 4, 'PENERIMA,', 0, 1, 'C');
                
                $pdf->SetXY(87, 126);
                $pdf->SetFont('helvetica', 'B', 9);
                $companyName = $settings['company_name'] ?? 'PT. VELOXA';
                $pdf->Cell(30, 4, $companyName, 0, 0, 'C');
                $pdf->SetFont('helvetica', '', 8.5);
                $pdf->Cell(30, 4, '(_________________)', 0, 1, 'C');
                
                // Totals Box (Right Side) - Comprehensive Financial Breakdown
                $totals = [];
                $totals[] = ['label' => 'Subtotal', 'value' => $invoice->subtotal];
                
                if (($invoice->discount_amount ?? 0) > 0) {
                    $totals[] = ['label' => 'Diskon Dokumen', 'value' => -$invoice->discount_amount];
                }
                if (($invoice->disc_fee_amount ?? 0) > 0) {
                    $totals[] = ['label' => 'Diskon Fee', 'value' => -$invoice->disc_fee_amount];
                }
                if (($invoice->rounding_discount_amount ?? 0) > 0) {
                    $totals[] = ['label' => 'Pembulatan', 'value' => -$invoice->rounding_discount_amount];
                }
                if (($invoice->dpp ?? 0) > 0) {
                    $totals[] = ['label' => 'DPP', 'value' => $invoice->dpp];
                }
                if (($invoice->ppn ?? 0) > 0) {
                    $taxRate = $invoice->tax ? $invoice->tax->rate : '';
                    $totals[] = ['label' => 'PPN' . ($taxRate ? " ($taxRate%)" : ''), 'value' => $invoice->ppn];
                }
                if ($invoice->additionalCosts && $invoice->additionalCosts->count() > 0) {
                    foreach ($invoice->additionalCosts as $cost) {
                        $totals[] = ['label' => $cost->description ?: 'Biaya Tambahan', 'value' => $cost->amount];
                    }
                }
                
                $pdf->SetDrawColor(0, 0, 0);
                $pdf->Rect(150, 108, 81.3, 27, 'D');
                
                $yTotal = 109.5;
                foreach ($totals as $t) {
                    if ($yTotal > 128) break; // prevent overflowing totals box
                    $pdf->SetXY(152, $yTotal);
                    $pdf->SetFont('helvetica', '', 8);
                    $pdf->SetTextColor(0, 0, 0);
                    $pdf->Cell(40, 3.2, $t['label'], 0, 0, 'L');
                    $valStr = ($t['value'] < 0 ? '- Rp ' : 'Rp ') . number_format(abs($t['value']), 0, ',', '.');
                    $pdf->Cell(37.3, 3.2, $valStr, 0, 1, 'R');
                    $yTotal += 3.2;
                }
                
                $pdf->Line(152, 127.5, 229.3, 127.5);
                $pdf->SetXY(152, 128.5);
                $pdf->SetFont('helvetica', 'B', 9.5);
                $pdf->SetTextColor(0, 0, 0);
                $pdf->Cell(40, 4, 'TOTAL NET', 0, 0, 'L');
                $pdf->Cell(37.3, 4, 'Rp ' . number_format($invoice->total_amount, 0, ',', '.'), 0, 1, 'R');
            }
            
            // To ensure we print at least one page if no items
            if ($totalItems == 0) break;
        }

        return $pdf;
    }

    private function drawSuratJalanHeader($pdf, $invoice, $settings) {
        // Kiri Atas: Informasi Perusahaan & Tujuan Pengiriman
        $pdf->SetXY(10, 10);
        $pdf->SetFont('helvetica', 'B', 11);
        $pdf->SetTextColor(0, 0, 0);
        $pdf->Cell(110, 5, $settings['company_name'] ?? 'VELOXA ERP SYSTEM', 0, 1, 'L');
        
        $pdf->SetFont('helvetica', '', 8);
        $pdf->SetTextColor(0, 0, 0);
        $pdf->Cell(110, 4, 'Telp: ' . ($settings['company_phone'] ?? '-'), 0, 1, 'L');

        $pdf->SetY(24);
        $pdf->SetFont('helvetica', 'B', 8);
        $pdf->SetTextColor(0, 0, 0);
        $pdf->Cell(30, 4, 'TUJUAN PENGIRIMAN:', 0, 1, 'L');
        $pdf->SetFont('helvetica', 'B', 10);
        $pdf->SetTextColor(0, 0, 0);
        $pdf->Cell(110, 4, $invoice->client->client_name, 0, 1, 'L');
        $pdf->SetFont('helvetica', '', 8);
        $pdf->SetTextColor(0, 0, 0);
        $pdf->MultiCell(110, 4, $invoice->client->address ?? '-', 0, 'L', 0, 1, '', '', true);

        // Kanan Atas: Judul & Detail
        $pdf->SetXY(140, 13);
        $pdf->SetFont('helvetica', 'B', 20);
        $pdf->SetTextColor(0, 0, 0);
        $pdf->Cell(91.3, 8, 'SURAT JALAN', 0, 1, 'R');
        
        $pdf->SetFont('helvetica', '', 8.5);
        $startX = 155;
        $pdf->SetXY($startX, 23);
        $pdf->SetTextColor(0, 0, 0);
        $pdf->Cell(25, 4, 'No. Referensi', 0, 0, 'L');
        $pdf->SetFont('helvetica', 'B', 8.5);
        $pdf->Cell(0, 4, ': ' . $invoice->invoice_number, 0, 1, 'L');
        
        $pdf->SetX($startX);
        $pdf->SetFont('helvetica', '', 8.5);
        $pdf->Cell(25, 4, 'Tgl Kirim', 0, 0, 'L');
        $pdf->Cell(0, 4, ': ' . \Carbon\Carbon::parse($invoice->order_date)->format('d/m/Y'), 0, 1, 'L');
    }

    private function drawSuratJalanTableFramework($pdf) {
        $yStart = 40;
        $yEnd = 106;
        
        // Border Luar Kotak Utama - Solid Black
        $pdf->SetDrawColor(0, 0, 0);
        $pdf->SetLineWidth(0.2);
        $pdf->Rect(10, $yStart, 221.3, ($yEnd - $yStart));
        $pdf->Line(10, $yStart + 6.5, 231.3, $yStart + 6.5); // Garis bawah header
        
        // Garis Pembagi Kolom Vertikal - Solid Black
        $cols = [20, 155, 190]; // X positions internal
        foreach ($cols as $x) {
            $pdf->Line($x, $yStart, $x, $yEnd);
        }
        
        // Headers
        $pdf->SetXY(10, $yStart + 1.2);
        $pdf->SetFont('helvetica', 'B', 8.5);
        $pdf->SetTextColor(0, 0, 0);
        $pdf->Cell(10, 4.5, 'NO', 0, 0, 'C');
        $pdf->Cell(135, 4.5, 'NAMA BARANG / DESKRIPSI PRODUK', 0, 0, 'L');
        $pdf->Cell(35, 4.5, 'JUMLAH (QTY)', 0, 0, 'C');
        $pdf->Cell(41.3, 4.5, 'SATUAN', 0, 0, 'C');
        
        return ['yStart' => $yStart + 7.5, 'yEnd' => $yEnd];
    }

    public function generateSuratJalanPdf($invoice, $settings)
    {
        $pdf = $this->createDotMatrixPdf('Surat Jalan - ' . $invoice->invoice_number);
        
        $items = $invoice->items;
        $totalItems = count($items);
        $currentItem = 0;
        
        while ($currentItem < $totalItems || $totalItems == 0) {
            $pdf->AddPage();
            
            $this->drawSuratJalanHeader($pdf, $invoice, $settings);
            $framework = $this->drawSuratJalanTableFramework($pdf);
            
            $y = $framework['yStart'];
            $pdf->SetFont('helvetica', '', 8.5);
            $pdf->SetTextColor(0, 0, 0);
            
            // Draw items for this page (tanpa garis pemisah antar item agar clean)
            while ($currentItem < $totalItems) {
                if ($y > $framework['yEnd'] - 4.5) {
                    break; // Need new page
                }
                
                $item = $items[$currentItem];
                
                $pdf->SetXY(10, $y);
                $pdf->Cell(10, 4.5, ($currentItem + 1), 0, 0, 'C');
                
                $desc = substr($item->product->product_name, 0, 75);
                $pdf->Cell(135, 4.5, $desc, 0, 0, 'L');
                
                $pdf->Cell(35, 4.5, number_format($item->quantity, 0), 0, 0, 'C');
                $pdf->Cell(41.3, 4.5, ($item->product->unit->name ?? '-'), 0, 0, 'C');
                
                $y += 4.5;
                $currentItem++;
            }
            
            // If this is the last page, draw the footer
            if ($currentItem >= $totalItems) {
                // Tanda Tangan
                $pdf->SetXY(10, 112);
                $pdf->SetFont('helvetica', 'B', 8.5);
                $pdf->SetTextColor(0, 0, 0);
                $pdf->Cell(70, 4, 'PENGIRIM / SUPIR,', 0, 0, 'C');
                $pdf->Cell(70, 4, 'HORMAT KAMI,', 0, 0, 'C');
                $pdf->Cell(81.3, 4, 'PENERIMA BARANG,', 0, 1, 'C');
                
                $pdf->SetXY(10, 128);
                $pdf->SetFont('helvetica', 'B', 9);
                $pdf->SetTextColor(0, 0, 0);
                $companyName = $settings['company_name'] ?? 'PT. VELOXA';
                
                $pdf->Cell(70, 4, '(_________________)', 0, 0, 'C');
                $pdf->Cell(70, 4, $companyName, 0, 0, 'C');
                $pdf->Cell(81.3, 4, '(_________________)', 0, 1, 'C');
            }
            
            if ($totalItems == 0) break;
        }

        return $pdf;
    }

    public function generateReceiptPdf($payment, $settings, $type = 'single')
    {
        $title = 'Kuitansi Pembayaran';
        if ($type === 'bulk') {
            $title .= ' Massal';
            $clientName = $payment->client ? $payment->client->client_name : '-';
            $paymentNumber = $payment->payment_number ?? '-';
            $amount = $payment->total_amount ?? 0;
            $paymentMethod = $payment->payment_method ? $payment->payment_method->name : '-';
            $paymentDate = $payment->payment_date ?? date('Y-m-d');
            $description = 'Pembayaran massal ' . ($payment->details ? count($payment->details) : 0) . ' faktur';
        } else {
            $clientName = $payment->invoice && $payment->invoice->client ? $payment->invoice->client->client_name : '-';
            $paymentNumber = 'PAY-' . str_pad($payment->payment_id ?? rand(1, 9999), 5, '0', STR_PAD_LEFT);
            $amount = $payment->amount ?? 0;
            $paymentMethod = $payment->paymentMethod ? $payment->paymentMethod->name : '-';
            $paymentDate = $payment->payment_date ?? date('Y-m-d');
            $description = 'Pembayaran Invoice ' . ($payment->invoice ? $payment->invoice->invoice_number : '-');
        }

        // Use landscape 9.5" x 5.5" format for receipt
        $pdf = $this->createDotMatrixPdf($title . ' - ' . $paymentNumber);
        $pdf->AddPage();

        // Kiri Atas: Informasi Perusahaan
        $pdf->SetXY(10, 10);
        $pdf->SetFont('helvetica', 'B', 14);
        $pdf->SetTextColor(0, 0, 0);
        $pdf->Cell(110, 6, $settings['company_name'] ?? 'VELOXA ERP SYSTEM', 0, 1, 'L');
        
        $pdf->SetFont('helvetica', '', 9);
        $pdf->Cell(110, 5, 'Telp: ' . ($settings['company_phone'] ?? '-'), 0, 1, 'L');
        $pdf->Cell(110, 5, $settings['company_address'] ?? '', 0, 1, 'L');

        // Kanan Atas: Judul
        $pdf->SetXY(140, 10);
        $pdf->SetFont('helvetica', 'B', 20);
        $pdf->Cell(91.3, 8, strtoupper($title), 0, 1, 'R');
        
        $pdf->SetFont('helvetica', '', 9);
        $startX = 160;
        $pdf->SetXY($startX, 20);
        $pdf->Cell(25, 5, 'No. Kuitansi', 0, 0, 'L');
        $pdf->SetFont('helvetica', 'B', 9);
        $pdf->Cell(0, 5, ': ' . $paymentNumber, 0, 1, 'L');
        
        $pdf->SetX($startX);
        $pdf->SetFont('helvetica', '', 9);
        $pdf->Cell(25, 5, 'Tgl. Bayar', 0, 0, 'L');
        $pdf->Cell(0, 5, ': ' . \Carbon\Carbon::parse($paymentDate)->format('d F Y'), 0, 1, 'L');

        // Garis Pembatas
        $pdf->SetLineWidth(0.5);
        $pdf->Line(10, 35, 231.3, 35);
        $pdf->SetLineWidth(0.2);

        // Konten Kuitansi
        $pdf->SetXY(10, 45);
        $pdf->SetFont('helvetica', '', 11);
        $pdf->Cell(45, 8, 'Telah terima dari', 0, 0, 'L');
        $pdf->Cell(5, 8, ':', 0, 0, 'C');
        $pdf->SetFont('helvetica', 'B', 12);
        $pdf->Cell(0, 8, $clientName, 0, 1, 'L');

        $pdf->SetFont('helvetica', '', 11);
        $pdf->Cell(45, 8, 'Uang Sejumlah', 0, 0, 'L');
        $pdf->Cell(5, 8, ':', 0, 0, 'C');
        $pdf->SetFont('helvetica', 'BI', 12);
        
        // Terbilang sederhana (just amount)
        $amountFmt = 'Rp ' . number_format($amount, 0, ',', '.');
        $pdf->Cell(0, 8, $amountFmt, 0, 1, 'L');

        $pdf->SetFont('helvetica', '', 11);
        $pdf->Cell(45, 8, 'Untuk Pembayaran', 0, 0, 'L');
        $pdf->Cell(5, 8, ':', 0, 0, 'C');
        $pdf->SetFont('helvetica', '', 11);
        $pdf->Cell(0, 8, $description, 0, 1, 'L');

        $pdf->Cell(45, 8, 'Metode Bayar', 0, 0, 'L');
        $pdf->Cell(5, 8, ':', 0, 0, 'C');
        $pdf->Cell(0, 8, $paymentMethod, 0, 1, 'L');

        // Kotak Nominal
        $pdf->SetXY(10, 95);
        $pdf->SetFillColor(230, 230, 230);
        $pdf->SetFont('helvetica', 'B', 16);
        $pdf->Cell(80, 15, $amountFmt, 1, 0, 'C', true);

        // Tanda Tangan
        $pdf->SetXY(180, 90);
        $pdf->SetFont('helvetica', '', 10);
        $pdf->Cell(40, 5, 'Penerima,', 0, 1, 'C');
        $pdf->SetXY(180, 110);
        $pdf->SetFont('helvetica', 'BU', 10);
        $pdf->Cell(40, 5, $settings['company_name'] ?? 'Perusahaan', 0, 1, 'C');

        return $pdf;
    }

    public function generateDashboardPdf($financeData, $salesData, $inventoryData, $branchName, $periodName)
    {
        $pdf = $this->createPdf('P', 'Dashboard Report');
        $pdf->AddPage();

        // Subtitle
        $subtitle = 'Periode: ' . $periodName;
        $this->drawHeader($pdf, 'LAPORAN DASHBOARD COMMAND CENTER', $subtitle, $branchName);

        // Styling HTML
        $style = '
            <style>
                h2 { color: #1e293b; font-size: 14pt; margin-bottom: 5px; }
                .box { border: 1px solid #cbd5e1; background-color: #f8fafc; padding: 10px; margin-bottom: 15px; }
                .tbl { border-collapse: collapse; width: 100%; }
                .tbl th { background-color: #334155; color: #ffffff; font-weight: bold; padding: 8px; border: 1px solid #475569; text-align: left; }
                .tbl td { padding: 6px; border: 1px solid #cbd5e1; }
                .val { text-align: right; font-weight: bold; }
                .hl { background-color: #e2e8f0; font-weight: bold; }
            </style>
        ';

        // Helper Format
        $fmt = function($val) {
            return 'Rp ' . number_format((float)($val ?? 0), 0, ',', '.');
        };

        // Extrak Data
        $fs = $financeData['stats'] ?? [];
        $ss = $salesData['stats'] ?? [];
        $ls = $inventoryData['lowStockProducts'] ?? [];
        $ds = $inventoryData['deadStockProducts'] ?? [];
        
        $f_revenue = $fmt($fs['revenue'] ?? 0);
        $f_expense = $fmt($fs['expense'] ?? 0);
        $f_profit = $fmt($fs['net_profit'] ?? 0);
        $f_liquidity = $fmt($fs['liquidity_balance'] ?? 0);

        $k_cr = ($fs['current_ratio'] ?? 0) . ' %';
        $k_ccc = ($fs['cash_conversion_cycle'] ?? 0) . ' Hari';
        $k_dio = round($fs['dio'] ?? 0, 1) . ' Hari';
        $k_dso = round($fs['dso'] ?? 0, 1) . ' Hari';
        $k_dpo = round($fs['dpo'] ?? 0, 1) . ' Hari';

        $s_tgt = $fmt($fs['monthly_target'] ?? 0);
        $s_pct = ($fs['target_percentage'] ?? 0) . ' %';
        $s_ar = $fmt($fs['receivables'] ?? 0);
        $s_ap = $fmt($fs['payables'] ?? 0);

        $html = $style . '
        <h2>1. RINGKASAN FINANSIAL</h2>
        <table class="tbl">
            <tr>
                <th width="50%">Indikator</th>
                <th width="50%" style="text-align: right;">Nilai</th>
            </tr>
            <tr>
                <td>Total Pendapatan (Revenue)</td>
                <td class="val">' . $f_revenue . '</td>
            </tr>
            <tr>
                <td>Total Pengeluaran (Expense)</td>
                <td class="val">' . $f_expense . '</td>
            </tr>
            <tr class="hl">
                <td>Laba Bersih (Net Profit)</td>
                <td class="val">' . $f_profit . '</td>
            </tr>
            <tr>
                <td>Total Likuiditas (Kas/Bank Aktif)</td>
                <td class="val">' . $f_liquidity . '</td>
            </tr>
        </table>
        <br><br>

        <h2>2. KESEHATAN FINANSIAL (KPI)</h2>
        <table class="tbl">
            <tr>
                <th width="50%">Indikator KPI</th>
                <th width="50%" style="text-align: right;">Nilai</th>
            </tr>
            <tr>
                <td>Current Ratio</td>
                <td class="val">' . $k_cr . '</td>
            </tr>
            <tr>
                <td>Cash Conversion Cycle (CCC)</td>
                <td class="val">' . $k_ccc . '</td>
            </tr>
            <tr>
                <td>Days Inventory Outstanding (DIO)</td>
                <td class="val">' . $k_dio . '</td>
            </tr>
            <tr>
                <td>Days Sales Outstanding (DSO)</td>
                <td class="val">' . $k_dso . '</td>
            </tr>
            <tr>
                <td>Days Payable Outstanding (DPO)</td>
                <td class="val">' . $k_dpo . '</td>
            </tr>
        </table>
        <br><br>

        <h2>3. PERFORMA PENJUALAN & TARGET</h2>
        <table class="tbl">
            <tr>
                <th width="50%">Indikator</th>
                <th width="50%" style="text-align: right;">Nilai</th>
            </tr>
            <tr>
                <td>Target Penjualan Bulanan</td>
                <td class="val">' . $s_tgt . '</td>
            </tr>
            <tr>
                <td>Ketercapaian Target</td>
                <td class="val">' . $s_pct . '</td>
            </tr>
            <tr>
                <td>Total Piutang (AR)</td>
                <td class="val">' . $s_ar . '</td>
            </tr>
            <tr>
                <td>Total Hutang Pembelian (AP)</td>
                <td class="val">' . $s_ap . '</td>
            </tr>
        </table>
        <br><br>
        ';

        // Peringatan Gudang
        if (count($ls) > 0 || count($ds) > 0) {
            $html .= '<h2>4. PERINGATAN GUDANG & STOK</h2>';
            if (count($ds) > 0) {
                $html .= '<strong>Dead Stock (> 90 Hari):</strong><br>';
                $html .= '<table class="tbl">';
                $html .= '<tr><th width="40%">Produk</th><th width="30%">Sisa Stok</th><th width="30%" style="text-align:right;">Nilai Modal</th></tr>';
                foreach(array_slice($ds, 0, 10) as $d) {
                    $html .= '<tr>';
                    $html .= '<td>' . ($d['product_name'] ?? '-') . '</td>';
                    $html .= '<td>' . ($d['stock'] ?? 0) . '</td>';
                    $html .= '<td class="val">' . $fmt($d['held_value'] ?? 0) . '</td>';
                    $html .= '</tr>';
                }
                $html .= '</table><br>';
            }
            if (count($ls) > 0) {
                $html .= '<strong>Stok Rendah / Kritis:</strong><br>';
                $html .= '<table class="tbl">';
                $html .= '<tr><th width="70%">Produk</th><th width="30%">Sisa Stok</th></tr>';
                foreach(array_slice($ls, 0, 10) as $l) {
                    $html .= '<tr>';
                    $html .= '<td>' . ($l['product_name'] ?? '-') . '</td>';
                    $html .= '<td>' . ($l['current_stock'] ?? 0) . '</td>';
                    $html .= '</tr>';
                }
                $html .= '</table><br>';
            }
        }

        $pdf->writeHTML($html, true, false, false, false, '');
        return $pdf;
    }

    /**
     * Generate Stock Card PDF using TCPDF (Monochrome ERP Styling)
     */
    public function generateStockCardPdf($selectedProduct, $stockCardData, $openingStock, $endingStock, $openingValue, $endingValue, $startDate, $endDate, $branchName = 'Semua Gudang / Konsolidasi')
    {
        $pdf = $this->createPdf('L', 'Laporan Kartu Stok'); // Ubah ke Landscape agar muat kolom valuasi
        $pdf->AddPage();

        $subtitle = 'Periode: ' . ($startDate ? Carbon::parse($startDate)->format('d/m/Y') : 'Awal') . ' s/d ' . ($endDate ? Carbon::parse($endDate)->format('d/m/Y') : 'Akhir');
        $this->drawHeader($pdf, 'LAPORAN KARTU STOK (STOCK CARD) & VALUASI', $subtitle, $branchName);

        // Product Summary Information Card (Monochrome Light Gray Box)
        $html = '<table cellpadding="5" cellspacing="0" style="background-color: #f8fafc; border: 1px solid #e2e8f0; font-size: 8.5pt;">';
        $html .= '<tr>';
        $html .= '<td width="15%" style="color: #475569; font-weight: bold;">PRODUK</td><td width="35%" style="color: #0f172a; font-weight: bold;">' . htmlspecialchars($selectedProduct->product_name) . '</td>';
        $html .= '<td width="15%" style="color: #475569; font-weight: bold;">KODE PRODUK</td><td width="35%" style="color: #0f172a; font-weight: bold;">' . htmlspecialchars($selectedProduct->product_code ?? '-') . '</td>';
        $html .= '</tr>';
        $html .= '<tr>';
        $html .= '<td width="15%" style="color: #475569; font-weight: bold;">SATUAN</td><td width="35%" style="color: #0f172a;">' . htmlspecialchars($selectedProduct->unit->name ?? 'Pcs') . '</td>';
        $html .= '<td width="15%" style="color: #475569; font-weight: bold;">SALDO AWAL</td><td width="35%" style="color: #0f172a; font-weight: bold;">Qty: ' . number_format($openingStock, 0, ',', '.') . ' | Nilai: Rp ' . number_format($openingValue, 0, ',', '.') . '</td>';
        $html .= '</tr>';
        $html .= '</table><br><br>';

        // Table Header with Clean Dark Gray Bar (#1e293b)
        $html .= '<table cellpadding="5" cellspacing="0" style="font-size: 8pt; border-collapse: collapse;">';
        $html .= '<thead>';
        $html .= '<tr style="background-color: #1e293b; color: #ffffff; font-weight: bold; text-align: center;">';
        $html .= '<th width="10%" style="border: 1px solid #1e293b;">Tanggal</th>';
        $html .= '<th width="15%" style="border: 1px solid #1e293b;">Referensi & Tipe</th>';
        $html .= '<th width="15%" style="border: 1px solid #1e293b;">Keterangan Transaksi</th>';
        $html .= '<th width="7%" style="border: 1px solid #1e293b;">Masuk</th>';
        $html .= '<th width="7%" style="border: 1px solid #1e293b;">Keluar</th>';
        $html .= '<th width="8%" style="border: 1px solid #1e293b;">Saldo Qty</th>';
        $html .= '<th width="12%" style="border: 1px solid #1e293b;">Unit Cost</th>';
        $html .= '<th width="12%" style="border: 1px solid #1e293b;">Total Value</th>';
        $html .= '<th width="14%" style="border: 1px solid #1e293b;">Saldo Value</th>';
        $html .= '</tr>';
        $html .= '</thead>';
        $html .= '<tbody>';

        // Saldo Awal Row (Monochrome Off-White)
        $html .= '<tr style="background-color: #f1f5f9; color: #0f172a; font-weight: bold;">';
        $html .= '<td colspan="5" align="right" style="border: 1px solid #e2e8f0; font-size: 7.5pt;">SALDO AWAL PERIODE</td>';
        $html .= '<td align="right" style="border: 1px solid #e2e8f0;">' . number_format($openingStock, 0, ',', '.') . '</td>';
        $html .= '<td colspan="2" style="border: 1px solid #e2e8f0;"></td>';
        $html .= '<td align="right" style="border: 1px solid #e2e8f0;">Rp ' . number_format($openingValue, 0, ',', '.') . '</td>';
        $html .= '</tr>';

        $totalIn = 0;
        $totalOut = 0;
        $totalInValue = 0;
        $totalOutValue = 0;
        $idx = 0;

        foreach ($stockCardData as $row) {
            $in = (float) $row->in;
            $out = (float) $row->out;
            $balance = (float) $row->balance;
            $unitCost = (float) ($row->unit_cost ?? 0);
            $txValue = (float) ($row->tx_value ?? 0);
            $balanceValue = (float) ($row->balance_value ?? 0);

            $totalIn += $in;
            $totalOut += $out;
            if ($in > 0) $totalInValue += $txValue;
            if ($out > 0) $totalOutValue += $txValue;

            $dateFormatted = Carbon::parse($row->date)->format('d/m/Y');
            $rowBg = ($idx % 2 === 0) ? '#ffffff' : '#f8fafc';
            $idx++;

            $html .= '<tr style="background-color: ' . $rowBg . ';">';
            $html .= '<td align="center" style="border: 1px solid #e2e8f0; color: #334155;">' . $dateFormatted . '</td>';
            $html .= '<td style="border: 1px solid #e2e8f0; font-weight: bold; color: #0f172a;">' . htmlspecialchars($row->reference ?? '-') . '<br><span style="font-size: 6.5pt; font-weight: normal; color: #64748b;">' . strtoupper(htmlspecialchars($row->type ?? '')) . '</span></td>';
            $html .= '<td style="border: 1px solid #e2e8f0; color: #334155;">' . htmlspecialchars($row->description ?? '-') . '</td>';
            $html .= '<td align="center" style="border: 1px solid #e2e8f0; color: #15803d; font-weight: bold;">' . ($in > 0 ? '+' . number_format($in, 0, ',', '.') : '-') . '</td>';
            $html .= '<td align="center" style="border: 1px solid #e2e8f0; color: #b91c1c; font-weight: bold;">' . ($out > 0 ? '-' . number_format($out, 0, ',', '.') : '-') . '</td>';
            $html .= '<td align="right" style="border: 1px solid #e2e8f0; font-weight: bold; color: #0f172a;">' . number_format($balance, 0, ',', '.') . '</td>';
            $html .= '<td align="right" style="border: 1px solid #e2e8f0; color: #334155;">' . number_format($unitCost, 0, ',', '.') . '</td>';
            $html .= '<td align="right" style="border: 1px solid #e2e8f0; ' . ($in > 0 ? 'color:#15803d;' : ($out > 0 ? 'color:#b91c1c;' : '')) . '">' . ($in > 0 ? '+' : ($out > 0 ? '-' : '')) . number_format($txValue, 0, ',', '.') . '</td>';
            $html .= '<td align="right" style="border: 1px solid #e2e8f0; font-weight: bold; color: #0f172a;">' . number_format($balanceValue, 0, ',', '.') . '</td>';
            $html .= '</tr>';
        }

        // Total Mutasi Row
        $html .= '<tr style="background-color: #f1f5f9; font-weight: bold;">';
        $html .= '<td colspan="3" align="right" style="border: 1px solid #cbd5e1; color: #0f172a;">TOTAL MUTASI</td>';
        $html .= '<td align="center" style="border: 1px solid #cbd5e1; color: #15803d;">+' . number_format($totalIn, 0, ',', '.') . '</td>';
        $html .= '<td align="center" style="border: 1px solid #cbd5e1; color: #b91c1c;">-' . number_format($totalOut, 0, ',', '.') . '</td>';
        $html .= '<td align="right" style="border: 1px solid #cbd5e1; color: #0f172a;">-</td>';
        $html .= '<td align="right" style="border: 1px solid #cbd5e1; color: #0f172a;">-</td>';
        $html .= '<td align="right" style="border: 1px solid #cbd5e1; color: #0f172a;"></td>'; // can also sum value
        $html .= '<td align="right" style="border: 1px solid #cbd5e1; color: #0f172a;">-</td>';
        $html .= '</tr>';

        // Saldo Akhir Row
        $html .= '<tr style="background-color: #334155; color: #ffffff; font-weight: bold;">';
        $html .= '<td colspan="5" align="right" style="border: 1px solid #334155; font-size: 8.5pt;">SALDO AKHIR PERIODE</td>';
        $html .= '<td align="right" style="border: 1px solid #334155; font-size: 9.5pt; color: #ffffff;">' . number_format($endingStock, 0, ',', '.') . '</td>';
        $html .= '<td colspan="2" style="border: 1px solid #334155;"></td>';
        $html .= '<td align="right" style="border: 1px solid #334155; font-size: 9.5pt; color: #ffffff;">Rp ' . number_format($endingValue, 0, ',', '.') . '</td>';
        $html .= '</tr>';

        $html .= '</tbody>';
        $html .= '</table>';

        $pdf->writeHTML($html, true, false, false, false, '');

        return $pdf;
    }
}
