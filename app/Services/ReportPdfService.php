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

        // Table Header
        $pdf->SetFont('helvetica', 'B', 9);
        $pdf->SetFillColor(240, 240, 240);
        
        // Col Widths
        $w = [25, 25, 25, 45, 75, 35, 35]; 
        
        $pdf->Cell($w[0], 8, 'Tanggal', 1, 0, 'C', true);
        $pdf->Cell($w[1], 8, 'ID Jurnal', 1, 0, 'C', true);
        $pdf->Cell($w[2], 8, 'Ref / Doc', 1, 0, 'C', true);
        $pdf->Cell($w[3], 8, 'Akun', 1, 0, 'C', true);
        $pdf->Cell($w[4], 8, 'Keterangan', 1, 0, 'C', true);
        $pdf->Cell($w[5], 8, 'Debit', 1, 0, 'C', true);
        $pdf->Cell($w[6], 8, 'Kredit', 1, 1, 'C', true);

        // Table Body
        $pdf->SetFont('helvetica', '', 9);
        $fill = false;
        
        $totalDebit = 0;
        $totalCredit = 0;

        foreach ($journalEntries as $entry) {
            $date = Carbon::parse($entry->entry_date)->format('Y-m-d');
            $ref = $entry->reference_id ? 'REF-' . $entry->reference_id : '-';
            $acc = $entry->account ? $entry->account->account_number : '-';
            $desc = substr($entry->description, 0, 45); // truncate desc if too long
            $debit = number_format($entry->debit, 0, ',', '.');
            $credit = number_format($entry->credit, 0, ',', '.');
            
            $totalDebit += $entry->debit;
            $totalCredit += $entry->credit;

            // Use MultiCell for description if we wanted, but Cell with truncation is faster and cleaner for massive GL
            $pdf->Cell($w[0], 6, $date, 'LRT', 0, 'C', $fill);
            $pdf->Cell($w[1], 6, $entry->journal_group_id ?? '-', 'LRT', 0, 'C', $fill);
            $pdf->Cell($w[2], 6, $ref, 'LRT', 0, 'C', $fill);
            $pdf->Cell($w[3], 6, $acc, 'LRT', 0, 'L', $fill);
            $pdf->Cell($w[4], 6, $desc, 'LRT', 0, 'L', $fill);
            $pdf->Cell($w[5], 6, $debit, 'LRT', 0, 'R', $fill);
            $pdf->Cell($w[6], 6, $credit, 'LRT', 1, 'R', $fill);
            
            $fill = !$fill;
        }

        // Table Footer
        $pdf->SetFont('helvetica', 'B', 9);
        $pdf->Cell($w[0]+$w[1]+$w[2]+$w[3]+$w[4], 8, 'TOTAL', 1, 0, 'R', true);
        $pdf->Cell($w[5], 8, number_format($totalDebit, 0, ',', '.'), 1, 0, 'R', true);
        $pdf->Cell($w[6], 8, number_format($totalCredit, 0, ',', '.'), 1, 1, 'R', true);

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

        // Table Header AR
        $pdf->SetFont('helvetica', 'B', 9);
        $pdf->SetFillColor(240, 240, 240);
        $w = [30, 60, 40, 30, 30, 40, 35];
        
        $pdf->Cell($w[0], 8, 'No. Invoice', 1, 0, 'C', true);
        $pdf->Cell($w[1], 8, 'Klien', 1, 0, 'C', true);
        $pdf->Cell($w[2], 8, 'Cabang', 1, 0, 'C', true);
        $pdf->Cell($w[3], 8, 'Tgl Transaksi', 1, 0, 'C', true);
        $pdf->Cell($w[4], 8, 'Jatuh Tempo', 1, 0, 'C', true);
        $pdf->Cell($w[5], 8, 'Keterlambatan (Hari)', 1, 0, 'C', true);
        $pdf->Cell($w[6], 8, 'Sisa Tagihan', 1, 1, 'C', true);

        // Table Body AR
        $pdf->SetFont('helvetica', '', 9);
        if (empty($arAging['details'])) {
            $pdf->Cell(array_sum($w), 8, 'Tidak ada piutang jatuh tempo.', 1, 1, 'C');
        } else {
            foreach ($arAging['details'] as $item) {
                $pdf->Cell($w[0], 6, $item['number'], 1, 0, 'L');
                $pdf->Cell($w[1], 6, substr($item['party'], 0, 30), 1, 0, 'L');
                $pdf->Cell($w[2], 6, substr($item['branch_name'], 0, 20), 1, 0, 'C');
                $pdf->Cell($w[3], 6, $item['date'], 1, 0, 'C');
                $pdf->Cell($w[4], 6, $item['due_date'], 1, 0, 'C');
                $pdf->Cell($w[5], 6, $item['days_overdue'] <= 0 ? 'Belum Jatuh Tempo' : $item['days_overdue'] . ' Hari', 1, 0, 'C');
                $pdf->Cell($w[6], 6, number_format($item['amount'], 0, ',', '.'), 1, 1, 'R');
            }
        }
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

        // Table Header AP
        $pdf->SetFont('helvetica', 'B', 9);
        $pdf->Cell($w[0], 8, 'No. PO/Dokumen', 1, 0, 'C', true);
        $pdf->Cell($w[1], 8, 'Supplier', 1, 0, 'C', true);
        $pdf->Cell($w[2], 8, 'Cabang', 1, 0, 'C', true);
        $pdf->Cell($w[3], 8, 'Tgl Transaksi', 1, 0, 'C', true);
        $pdf->Cell($w[4], 8, 'Jatuh Tempo', 1, 0, 'C', true);
        $pdf->Cell($w[5], 8, 'Keterlambatan (Hari)', 1, 0, 'C', true);
        $pdf->Cell($w[6], 8, 'Sisa Tagihan', 1, 1, 'C', true);

        // Table Body AP
        $pdf->SetFont('helvetica', '', 9);
        if (empty($apAging['details'])) {
            $pdf->Cell(array_sum($w), 8, 'Tidak ada hutang jatuh tempo.', 1, 1, 'C');
        } else {
            foreach ($apAging['details'] as $item) {
                $pdf->Cell($w[0], 6, $item['number'], 1, 0, 'L');
                $pdf->Cell($w[1], 6, substr($item['party'], 0, 30), 1, 0, 'L');
                $pdf->Cell($w[2], 6, substr($item['branch_name'], 0, 20), 1, 0, 'C');
                $pdf->Cell($w[3], 6, $item['date'], 1, 0, 'C');
                $pdf->Cell($w[4], 6, $item['due_date'], 1, 0, 'C');
                $pdf->Cell($w[5], 6, $item['days_overdue'] <= 0 ? 'Belum Jatuh Tempo' : $item['days_overdue'] . ' Hari', 1, 0, 'C');
                $pdf->Cell($w[6], 6, number_format($item['amount'], 0, ',', '.'), 1, 1, 'R');
            }
        }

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

        $pdf->SetFont('helvetica', '', 10);
        $wDesc = 130;
        $wAmt = 50;

        // PENDAPATAN
        $pdf->SetFont('helvetica', 'B', 10);
        $pdf->Cell(0, 7, 'Pendapatan', 'B', 1, 'L');
        $pdf->SetFont('helvetica', '', 10);
        foreach ($data['labaRugi_pendapatan'] as $acc) {
            $pdf->Cell(10, 6, '', 0, 0); // indent
            $pdf->Cell($wDesc - 10, 6, $acc->account_number . ' - ' . $acc->account_name, 0, 0, 'L');
            $pdf->Cell($wAmt, 6, number_format($acc->total_credit - $acc->total_debit, 0, ',', '.'), 0, 1, 'R');
        }
        $pdf->SetFont('helvetica', 'B', 10);
        $pdf->Cell($wDesc, 7, 'Total Pendapatan', 'T', 0, 'R');
        $pdf->Cell($wAmt, 7, number_format($data['totalPendapatan'], 0, ',', '.'), 'T', 1, 'R');
        $pdf->Ln(4);

        // HPP
        $pdf->SetFont('helvetica', 'B', 10);
        $pdf->Cell(0, 7, 'Harga Pokok Penjualan (HPP)', 'B', 1, 'L');
        $pdf->SetFont('helvetica', '', 10);
        foreach ($data['labaRugi_hpp'] as $acc) {
            $pdf->Cell(10, 6, '', 0, 0); 
            $pdf->Cell($wDesc - 10, 6, $acc->account_number . ' - ' . $acc->account_name, 0, 0, 'L');
            $pdf->Cell($wAmt, 6, number_format($acc->total_debit - $acc->total_credit, 0, ',', '.'), 0, 1, 'R');
        }
        $pdf->SetFont('helvetica', 'B', 10);
        $pdf->Cell($wDesc, 7, 'Total HPP', 'T', 0, 'R');
        $pdf->Cell($wAmt, 7, '(' . number_format($data['totalHPP'], 0, ',', '.') . ')', 'T', 1, 'R');
        $pdf->Ln(2);

        // LABA KOTOR
        $pdf->SetFillColor(240, 240, 240);
        $pdf->Cell($wDesc, 8, 'LABA KOTOR', 1, 0, 'L', true);
        $pdf->Cell($wAmt, 8, number_format($data['labaKotor'], 0, ',', '.'), 1, 1, 'R', true);
        $pdf->Ln(4);

        // BEBAN
        $pdf->SetFont('helvetica', 'B', 10);
        $pdf->Cell(0, 7, 'Beban Operasional', 'B', 1, 'L');
        $pdf->SetFont('helvetica', '', 10);
        foreach ($data['labaRugi_beban'] as $acc) {
            $pdf->Cell(10, 6, '', 0, 0); 
            $pdf->Cell($wDesc - 10, 6, $acc->account_number . ' - ' . $acc->account_name, 0, 0, 'L');
            $pdf->Cell($wAmt, 6, number_format($acc->total_debit - $acc->total_credit, 0, ',', '.'), 0, 1, 'R');
        }
        $pdf->SetFont('helvetica', 'B', 10);
        $pdf->Cell($wDesc, 7, 'Total Beban Operasional', 'T', 0, 'R');
        $pdf->Cell($wAmt, 7, '(' . number_format($data['totalBeban'], 0, ',', '.') . ')', 'T', 1, 'R');
        $pdf->Ln(4);

        // LABA BERSIH
        $pdf->SetFillColor(220, 230, 255);
        $pdf->Cell($wDesc, 10, 'LABA BERSIH (NET INCOME)', 1, 0, 'L', true);
        $pdf->Cell($wAmt, 10, number_format($data['labaBersih'], 0, ',', '.'), 1, 1, 'R', true);
    }

    private function printNeraca($pdf, $data, $branchName)
    {
        $pdf->AddPage();
        $subtitle = 'Per Tanggal: ' . $data['endDate'];
        $this->drawHeader($pdf, 'Laporan Neraca', $subtitle, $branchName);

        $wDesc = 130;
        $wAmt = 50;

        // ASET
        $pdf->SetFont('helvetica', 'B', 11);
        $pdf->Cell(0, 8, 'ASET', 'B', 1, 'L');
        $pdf->SetFont('helvetica', '', 10);
        foreach ($data['neraca_aset'] as $acc) {
            $pdf->Cell(5, 6, '', 0, 0); 
            $pdf->Cell($wDesc - 5, 6, $acc->account_number . ' - ' . $acc->account_name, 0, 0, 'L');
            $pdf->Cell($wAmt, 6, number_format($acc->balance, 0, ',', '.'), 0, 1, 'R');
        }
        $pdf->SetFont('helvetica', 'B', 10);
        $pdf->Cell($wDesc, 7, 'TOTAL ASET', 'T', 0, 'R');
        $pdf->Cell($wAmt, 7, number_format($data['totalAset'], 0, ',', '.'), 'T', 1, 'R');
        $pdf->Ln(6);

        // LIABILITAS
        $pdf->SetFont('helvetica', 'B', 11);
        $pdf->Cell(0, 8, 'LIABILITAS & EKUITAS', 'B', 1, 'L');
        
        $pdf->SetFont('helvetica', 'B', 10);
        $pdf->Cell(0, 6, 'Liabilitas', 0, 1, 'L');
        $pdf->SetFont('helvetica', '', 10);
        foreach ($data['neraca_liabilitas'] as $acc) {
            $pdf->Cell(5, 6, '', 0, 0); 
            $pdf->Cell($wDesc - 5, 6, $acc->account_number . ' - ' . $acc->account_name, 0, 0, 'L');
            $pdf->Cell($wAmt, 6, number_format($acc->balance, 0, ',', '.'), 0, 1, 'R');
        }
        $pdf->SetFont('helvetica', 'B', 10);
        $pdf->Cell($wDesc, 6, 'Total Liabilitas', 'T', 0, 'R');
        $pdf->Cell($wAmt, 6, number_format($data['totalLiabilitas'], 0, ',', '.'), 'T', 1, 'R');
        $pdf->Ln(2);

        // EKUITAS
        $pdf->SetFont('helvetica', 'B', 10);
        $pdf->Cell(0, 6, 'Ekuitas', 0, 1, 'L');
        $pdf->SetFont('helvetica', '', 10);
        foreach ($data['neraca_ekuitas_non_pl'] as $acc) {
            $pdf->Cell(5, 6, '', 0, 0); 
            $pdf->Cell($wDesc - 5, 6, $acc->account_number . ' - ' . $acc->account_name, 0, 0, 'L');
            $pdf->Cell($wAmt, 6, number_format($acc->balance, 0, ',', '.'), 0, 1, 'R');
        }
        // Laba rugi tahun berjalan
        $pdf->Cell(5, 6, '', 0, 0); 
        $pdf->Cell($wDesc - 5, 6, 'Laba Rugi Tahun Berjalan', 0, 0, 'L');
        $pdf->Cell($wAmt, 6, number_format($data['ekuitas_labaRugiAkumulasi'], 0, ',', '.'), 0, 1, 'R');
        
        $pdf->SetFont('helvetica', 'B', 10);
        $pdf->Cell($wDesc, 6, 'Total Ekuitas', 'T', 0, 'R');
        $pdf->Cell($wAmt, 6, number_format($data['totalEkuitas'], 0, ',', '.'), 'T', 1, 'R');
        $pdf->Ln(4);

        $pdf->SetFillColor(240, 240, 240);
        $pdf->Cell($wDesc, 8, 'TOTAL LIABILITAS & EKUITAS', 1, 0, 'L', true);
        $pdf->Cell($wAmt, 8, number_format($data['totalLiabilitasDanEkuitas'], 0, ',', '.'), 1, 1, 'R', true);
    }

    private function printArusKas($pdf, $data, $branchName)
    {
        $pdf->AddPage();
        $subtitle = 'Periode: ' . $data['startDate'] . ' s/d ' . $data['endDate'];
        $this->drawHeader($pdf, 'Laporan Arus Kas', $subtitle, $branchName);

        $wDesc = 130;
        $wAmt = 50;

        // OPERASI
        $pdf->SetFont('helvetica', 'B', 10);
        $pdf->Cell(0, 7, 'Arus Kas dari Aktivitas Operasi', 'B', 1, 'L');
        $pdf->SetFont('helvetica', '', 10);
        
        $this->printCashRow($pdf, $wDesc, $wAmt, 'Laba Bersih', $data['cf_operating_net_income']);
        $this->printCashRow($pdf, $wDesc, $wAmt, 'Penyusutan Aset Tetap', $data['cf_operating_depreciation']);
        $this->printCashRow($pdf, $wDesc, $wAmt, 'Perubahan Piutang Usaha', $data['cf_change_ar']);
        $this->printCashRow($pdf, $wDesc, $wAmt, 'Perubahan Persediaan', $data['cf_change_inventory']);
        $this->printCashRow($pdf, $wDesc, $wAmt, 'Perubahan Hutang Usaha', $data['cf_change_ap']);
        $this->printCashRow($pdf, $wDesc, $wAmt, 'Perubahan Deposit Klien', $data['cf_change_client_deposit']);
        $this->printCashRow($pdf, $wDesc, $wAmt, 'Perubahan Deposit Supplier', $data['cf_change_supplier_deposit']);
        
        $pdf->SetFont('helvetica', 'B', 10);
        $pdf->Cell($wDesc, 7, 'Total Kas dari Operasi', 'T', 0, 'R');
        $pdf->Cell($wAmt, 7, number_format($data['total_cash_from_operations'], 0, ',', '.'), 'T', 1, 'R');
        $pdf->Ln(4);

        // INVESTASI
        $pdf->SetFont('helvetica', 'B', 10);
        $pdf->Cell(0, 7, 'Arus Kas dari Aktivitas Investasi', 'B', 1, 'L');
        $pdf->SetFont('helvetica', '', 10);
        $this->printCashRow($pdf, $wDesc, $wAmt, 'Pembelian Aset Tetap', -$data['cf_investing_purchase_asset']);
        
        $pdf->SetFont('helvetica', 'B', 10);
        $pdf->Cell($wDesc, 7, 'Total Kas dari Investasi', 'T', 0, 'R');
        $pdf->Cell($wAmt, 7, number_format($data['total_cash_from_investing'], 0, ',', '.'), 'T', 1, 'R');
        $pdf->Ln(4);

        // PENDANAAN
        $pdf->SetFont('helvetica', 'B', 10);
        $pdf->Cell(0, 7, 'Arus Kas dari Aktivitas Pendanaan', 'B', 1, 'L');
        $pdf->SetFont('helvetica', '', 10);
        $this->printCashRow($pdf, $wDesc, $wAmt, 'Setoran Modal', $data['cf_financing_capital_in']);
        $this->printCashRow($pdf, $wDesc, $wAmt, 'Penarikan Modal (Prive)', -$data['cf_financing_drawing']);
        $this->printCashRow($pdf, $wDesc, $wAmt, 'Pencairan Pinjaman', $data['cf_financing_loan_in']);
        $this->printCashRow($pdf, $wDesc, $wAmt, 'Pembayaran Pokok Pinjaman', -$data['cf_financing_loan_pay']);
        
        $pdf->SetFont('helvetica', 'B', 10);
        $pdf->Cell($wDesc, 7, 'Total Kas dari Pendanaan', 'T', 0, 'R');
        $pdf->Cell($wAmt, 7, number_format($data['total_cash_from_financing'], 0, ',', '.'), 'T', 1, 'R');
        $pdf->Ln(8);

        // SUMMARY
        $pdf->SetFont('helvetica', 'B', 10);
        $pdf->Cell($wDesc, 6, 'Kenaikan (Penurunan) Kas Bersih', 0, 0, 'L');
        $pdf->Cell($wAmt, 6, number_format($data['net_increase_cash'], 0, ',', '.'), 0, 1, 'R');
        
        $pdf->SetFont('helvetica', '', 10);
        $pdf->Cell($wDesc, 6, 'Saldo Kas Awal', 0, 0, 'L');
        $pdf->Cell($wAmt, 6, number_format($data['cash_beginning'], 0, ',', '.'), 0, 1, 'R');
        
        $pdf->SetFont('helvetica', 'B', 11);
        $pdf->SetFillColor(240, 240, 240);
        $pdf->Cell($wDesc, 8, 'SALDO KAS AKHIR', 1, 0, 'L', true);
        $pdf->Cell($wAmt, 8, number_format($data['cash_ending'], 0, ',', '.'), 1, 1, 'R', true);
    }

    private function printCashRow($pdf, $wDesc, $wAmt, $label, $amount)
    {
        $pdf->Cell(5, 6, '', 0, 0);
        $pdf->Cell($wDesc - 5, 6, $label, 0, 0, 'L');
        $pdf->Cell($wAmt, 6, number_format($amount, 0, ',', '.'), 0, 1, 'R');
    }
}
