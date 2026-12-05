<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Http\RedirectResponse;
use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\Routing\Controllers\Middleware;
use App\Models\Payroll;
use App\Models\Employee;
use App\Models\CompanyBankAccount;
use App\Models\Setting;
use App\Services\PayrollService;
use Inertia\Inertia;
use Inertia\Response;
use Carbon\Carbon;
use Exception;
use TCPDF;

class PayrollController extends Controller implements HasMiddleware
{
    protected PayrollService $payrollService;

    public function __construct(PayrollService $payrollService)
    {
        $this->payrollService = $payrollService;
    }

    public static function middleware(): array
    {
        return [
            new Middleware('can:view-payroll', only: ['index', 'show', 'exportPdf']),
            new Middleware('can:generate-payroll', only: ['generate', 'recalculate', 'destroy']),
            new Middleware('can:approve-payroll', only: ['approve', 'batchApprove']),
            new Middleware('can:pay-payroll', only: ['pay', 'batchPay']),
            new Middleware('can:void-payroll', only: ['void']),
        ];
    }

    public function index(Request $request): Response
    {
        $period = $request->query('period', date('Y-m'));
        $tab = $request->query('tab', 'all');

        // Scoped query per periode terpilih
        $basePeriodQuery = Payroll::where('period', $period);

        // Statistik Counter Tab untuk periode terpilih
        $allCount = (clone $basePeriodQuery)->count();
        $pendingCount = (clone $basePeriodQuery)->whereIn('status', ['calculated', 'pending_approval', 'draft'])->count();
        $approvedCount = (clone $basePeriodQuery)->where('status', 'approved')->count();
        $paidCount = (clone $basePeriodQuery)->where('status', 'paid')->count();
        $voidCount = (clone $basePeriodQuery)->whereIn('status', ['void', 'rejected'])->count();

        // Ringkasan Finansial KPI Periode (Gross, Potongan, THP)
        $summaryData = (clone $basePeriodQuery)->where('status', '!=', 'void')
            ->selectRaw('COUNT(payroll_id) as total_emp, SUM(total_earnings) as sum_gross, SUM(total_deductions) as sum_deductions, SUM(take_home_pay) as sum_thp')
            ->first();

        $query = Payroll::query()
            ->with(['employee.department', 'employee.jobTitle', 'bankAccount'])
            ->where('period', $period);

        // Filter Tab Status
        if ($tab === 'pending') {
            $query->whereIn('status', ['calculated', 'pending_approval', 'draft']);
        } elseif ($tab === 'approved') {
            $query->where('status', 'approved');
        } elseif ($tab === 'paid') {
            $query->where('status', 'paid');
        } elseif ($tab === 'void') {
            $query->whereIn('status', ['void', 'rejected']);
        }

        // Filter Pencarian
        if ($request->filled('search')) {
            $search = trim($request->search);
            $query->where(function ($q) use ($search) {
                $q->where('payroll_number', 'like', "%{$search}%")
                  ->orWhereHas('employee', function ($qe) use ($search) {
                      $qe->where('first_name', 'like', "%{$search}%")
                         ->orWhere('last_name', 'like', "%{$search}%")
                         ->orWhere('employee_code', 'like', "%{$search}%")
                         ->orWhere('nik', 'like', "%{$search}%");
                  });
            });
        }

        $payrolls = $query->latest('payroll_id')
            ->paginate($request->input('per_page', 20))
            ->withQueryString();

        // Daftar pegawai aktif untuk pilihan modal Generate
        $employees = Employee::where('status', 'active')
            ->select('id', 'first_name', 'last_name', 'employee_code')
            ->orderBy('first_name')
            ->get();

        // Daftar rekening kas/bank aktif untuk dialog batch payment
        $bankAccounts = CompanyBankAccount::where('is_active', true)
            ->with('chartOfAccount')
            ->orderBy('account_name')
            ->get();

        return Inertia::render('Payroll/Index', [
            'payrolls' => $payrolls,
            'period' => $period,
            'employees' => $employees,
            'bankAccounts' => $bankAccounts,
            'filters' => [
                'period' => $period,
                'tab' => $tab,
                'search' => $request->input('search', '')
            ],
            'counts' => [
                'all' => $allCount,
                'pending' => $pendingCount,
                'approved' => $approvedCount,
                'paid' => $paidCount,
                'void' => $voidCount,
            ],
            'summary' => [
                'total_employees' => $summaryData?->total_emp ?? 0,
                'total_gross' => (float)($summaryData?->sum_gross ?? 0),
                'total_deductions' => (float)($summaryData?->sum_deductions ?? 0),
                'total_thp' => (float)($summaryData?->sum_thp ?? 0),
            ]
        ]);
    }

    public function generate(Request $request): RedirectResponse
    {
        $request->validate([
            'period' => 'required|date_format:Y-m',
            'employee_ids' => 'nullable|array'
        ]);

        try {
            $this->payrollService->generatePayroll($request->period, $request->employee_ids ?? []);
            return back()->with('success', "Payroll periode {$request->period} berhasil dikalkulasi.");
        } catch (Exception $e) {
            return back()->with('error', 'Gagal generate payroll: ' . $e->getMessage());
        }
    }

    public function show(Payroll $payroll): Response
    {
        $payroll->load([
            'employee.department', 
            'employee.jobTitle', 
            'details.component',
            'bankAccount',
            'cancellationLog.cancelledBy'
        ]);

        $bankAccounts = CompanyBankAccount::where('is_active', true)
            ->with('chartOfAccount')
            ->orderBy('account_name')
            ->get();

        return Inertia::render('Payroll/Show', [
            'payroll' => $payroll,
            'bankAccounts' => $bankAccounts
        ]);
    }

    public function recalculate(Payroll $payroll): RedirectResponse
    {
        try {
            $this->payrollService->recalculatePayroll($payroll);
            return back()->with('success', "Payroll {$payroll->payroll_number} berhasil dikalkulasi ulang.");
        } catch (Exception $e) {
            return back()->with('error', 'Gagal menghitung ulang payroll: ' . $e->getMessage());
        }
    }

    public function approve(Payroll $payroll): RedirectResponse
    {
        try {
            $this->payrollService->approvePayroll($payroll);
            return back()->with('success', "Payroll {$payroll->payroll_number} berhasil disetujui dan Jurnal Accrual Gaji telah diposting ke Buku Besar.");
        } catch (Exception $e) {
            return back()->with('error', 'Gagal menyetujui payroll: ' . $e->getMessage());
        }
    }

    public function batchApprove(Request $request): RedirectResponse
    {
        $request->validate([
            'payroll_ids' => 'required|array|min:1',
            'payroll_ids.*' => 'exists:payrolls,payroll_id'
        ]);

        try {
            $result = $this->payrollService->batchApprove($request->payroll_ids);
            $msg = "{$result['approved_count']} payroll berhasil disetujui dan diposting ke Buku Besar.";
            if (!empty($result['errors'])) {
                $msg .= " Namun ada " . count($result['errors']) . " dokumen yang gagal disetujui.";
                return back()->with('warning', $msg);
            }
            return back()->with('success', $msg);
        } catch (Exception $e) {
            return back()->with('error', 'Gagal batch approve payroll: ' . $e->getMessage());
        }
    }

    public function pay(Request $request, Payroll $payroll): RedirectResponse
    {
        $request->validate([
            'bank_account_id' => 'required|exists:company_bank_accounts,company_bank_account_id'
        ]);

        try {
            $this->payrollService->payPayroll($payroll, $request->bank_account_id);
            return back()->with('success', "Payroll {$payroll->payroll_number} berhasil dibayar dan Jurnal Pengeluaran Kas/Bank telah diposting.");
        } catch (Exception $e) {
            return back()->with('error', 'Gagal memproses pembayaran payroll: ' . $e->getMessage());
        }
    }

    public function batchPay(Request $request): RedirectResponse
    {
        $request->validate([
            'payroll_ids' => 'required|array|min:1',
            'payroll_ids.*' => 'exists:payrolls,payroll_id',
            'bank_account_id' => 'required|exists:company_bank_accounts,company_bank_account_id'
        ]);

        try {
            $result = $this->payrollService->batchPay($request->payroll_ids, $request->bank_account_id);
            $msg = "{$result['paid_count']} payroll berhasil dibayarkan dan jurnal pengeluaran kas telah dicatat.";
            if (!empty($result['errors'])) {
                $msg .= " Namun ada " . count($result['errors']) . " pembayaran yang gagal diproses.";
                return back()->with('warning', $msg);
            }
            return back()->with('success', $msg);
        } catch (Exception $e) {
            return back()->with('error', 'Gagal batch payment payroll: ' . $e->getMessage());
        }
    }

    public function void(Request $request, Payroll $payroll): RedirectResponse
    {
        $reason = $request->input('reason');

        try {
            $this->payrollService->voidPayroll($payroll, $reason);
            return back()->with('success', "Payroll {$payroll->payroll_number} berhasil dibatalkan (Reversal Jurnal Akuntansi telah dibuat).");
        } catch (Exception $e) {
            return back()->with('error', 'Gagal membatalkan payroll: ' . $e->getMessage());
        }
    }

    public function destroy(Payroll $payroll): RedirectResponse
    {
        if (!in_array($payroll->status, ['draft', 'calculated'])) {
            return back()->with('error', 'Hanya payroll berstatus draf / terkalkulasi yang dapat dihapus. Untuk payroll resmi, gunakan fitur Void.');
        }

        $period = $payroll->period;
        $docNumber = $payroll->payroll_number;

        try {
            $payroll->details()->delete();
            $payroll->forceDelete();
            return redirect()->route('admin.payroll.index', ['period' => $period])
                ->with('success', "Payroll draf {$docNumber} berhasil dihapus.");
        } catch (Exception $e) {
            return back()->with('error', 'Gagal menghapus draf payroll: ' . $e->getMessage());
        }
    }

    public function exportPdf(Payroll $payroll)
    {
        $payroll->load([
            'employee.department',
            'employee.jobTitle',
            'details.component',
            'bankAccount'
        ]);

        $companyName = Setting::getValue('company_name', 'PT Trois Dinamika Sentosa');
        $companyAddress = Setting::getValue('company_address', 'Jakarta, Indonesia');
        $companyPhone = Setting::getValue('company_phone', '');

        $pdf = new TCPDF('L', 'mm', 'A5', true, 'UTF-8', false);
        $pdf->SetCreator('Trois Dinamika Sentosa ERP');
        $pdf->SetAuthor(\Illuminate\Support\Facades\Auth::user()->full_name ?? 'System');
        $pdf->SetTitle('Slip Gaji - ' . $payroll->payroll_number);
        $pdf->SetMargins(12, 10, 12);
        $pdf->setPrintHeader(false);
        $pdf->setPrintFooter(false);
        $pdf->SetAutoPageBreak(true, 10);
        $pdf->AddPage();

        // VOID watermark if applicable
        if ($payroll->status === 'void') {
            $pdf->SetFont('helvetica', 'B', 60);
            $pdf->SetTextColor(255, 210, 210);
            $pdf->StartTransform();
            $pdf->Rotate(25, 105, 74);
            $pdf->Text(45, 60, 'VOIDED');
            $pdf->StopTransform();
            $pdf->SetTextColor(0, 0, 0);
        }

        // Header Section
        $pdf->SetFont('helvetica', 'B', 13);
        $pdf->Cell(110, 6, strtoupper($companyName), 0, 0, 'L');
        $pdf->SetFont('helvetica', 'B', 13);
        $pdf->Cell(0, 6, 'SLIP GAJI KARYAWAN', 0, 1, 'R');

        $pdf->SetFont('helvetica', '', 8);
        $pdf->SetTextColor(100, 100, 100);
        $pdf->Cell(110, 4, $companyAddress . ($companyPhone ? ' | Telp: ' . $companyPhone : ''), 0, 0, 'L');
        $pdf->SetFont('helvetica', 'B', 9);
        $pdf->SetTextColor(30, 41, 59);
        $pdf->Cell(0, 4, $payroll->payroll_number, 0, 1, 'R');

        $pdf->SetTextColor(0, 0, 0);
        $pdf->Ln(2);
        $pdf->Line(12, $pdf->GetY(), 198, $pdf->GetY());
        $pdf->Ln(3);

        // Employee Metadata Grid
        $emp = $payroll->employee;
        $periodCarbon = Carbon::createFromFormat('Y-m', $payroll->period);
        $periodLabel = $periodCarbon->translatedFormat('F Y');

        $pdf->SetFont('helvetica', 'B', 8);
        $pdf->Cell(25, 4.5, 'Nama Karyawan', 0, 0);
        $pdf->SetFont('helvetica', '', 8);
        $pdf->Cell(70, 4.5, ': ' . ($emp->full_name ?? '-'), 0, 0);

        $pdf->SetFont('helvetica', 'B', 8);
        $pdf->Cell(25, 4.5, 'Periode Gaji', 0, 0);
        $pdf->SetFont('helvetica', '', 8);
        $pdf->Cell(0, 4.5, ': ' . $periodLabel . ' (' . $payroll->start_date->format('d/m/Y') . ' - ' . $payroll->end_date->format('d/m/Y') . ')', 0, 1);

        $pdf->SetFont('helvetica', 'B', 8);
        $pdf->Cell(25, 4.5, 'NIK / ID', 0, 0);
        $pdf->SetFont('helvetica', '', 8);
        $pdf->Cell(70, 4.5, ': ' . ($emp->nik ?? '-') . ' / ' . ($emp->employee_code ?? '-'), 0, 0);

        $pdf->SetFont('helvetica', 'B', 8);
        $pdf->Cell(25, 4.5, 'Departemen', 0, 0);
        $pdf->SetFont('helvetica', '', 8);
        $pdf->Cell(0, 4.5, ': ' . ($emp->department->name ?? '-'), 0, 1);

        $pdf->SetFont('helvetica', 'B', 8);
        $pdf->Cell(25, 4.5, 'Jabatan', 0, 0);
        $pdf->SetFont('helvetica', '', 8);
        $pdf->Cell(70, 4.5, ': ' . ($emp->jobTitle->name ?? '-'), 0, 0);

        $pdf->SetFont('helvetica', 'B', 8);
        $pdf->Cell(25, 4.5, 'Rekening Transfer', 0, 0);
        $pdf->SetFont('helvetica', '', 8);
        $bankInfo = ($emp->bank_name ?? '-') . ' ' . ($emp->bank_account_number ?? '-');
        $pdf->Cell(0, 4.5, ': ' . $bankInfo, 0, 1);

        $pdf->Ln(2);

        // 2-Column Earnings & Deductions Table
        $earnings = $payroll->details->where('type', 'earning');
        $deductions = $payroll->details->where('type', 'deduction');

        $yStartTable = $pdf->GetY();

        // Table Header
        $pdf->SetFillColor(241, 245, 249);
        $pdf->SetFont('helvetica', 'B', 8);
        $pdf->Cell(62, 5.5, ' PENGHASILAN (EARNINGS)', 1, 0, 'L', true);
        $pdf->Cell(31, 5.5, 'JUMLAH (IDR) ', 1, 0, 'R', true);
        $pdf->Cell(62, 5.5, ' POTONGAN (DEDUCTIONS)', 1, 0, 'L', true);
        $pdf->Cell(31, 5.5, 'JUMLAH (IDR) ', 1, 1, 'R', true);

        $earnRows = [];
        $earnRows[] = ['name' => 'Gaji Pokok (Basic Salary)', 'amount' => (float)$payroll->basic_salary];
        foreach ($earnings as $e) {
            $earnRows[] = ['name' => $e->name, 'amount' => (float)$e->amount];
        }

        $deductRows = [];
        foreach ($deductions as $d) {
            $deductRows[] = ['name' => $d->name, 'amount' => (float)$d->amount];
        }

        $maxRows = max(count($earnRows), count($deductRows), 4);

        $pdf->SetFont('helvetica', '', 8);
        for ($i = 0; $i < $maxRows; $i++) {
            $eName = isset($earnRows[$i]) ? ' ' . $earnRows[$i]['name'] : '';
            $eAmt = isset($earnRows[$i]) ? number_format($earnRows[$i]['amount'], 0, ',', '.') . ' ' : '';

            $dName = isset($deductRows[$i]) ? ' ' . $deductRows[$i]['name'] : '';
            $dAmt = isset($deductRows[$i]) ? number_format($deductRows[$i]['amount'], 0, ',', '.') . ' ' : '';

            $pdf->Cell(62, 4.8, $eName, 'LR', 0, 'L');
            $pdf->Cell(31, 4.8, $eAmt, 'LR', 0, 'R');
            $pdf->Cell(62, 4.8, $dName, 'LR', 0, 'L');
            $pdf->Cell(31, 4.8, $dAmt, 'LR', 1, 'R');
        }

        // Subtotals Row
        $pdf->SetFont('helvetica', 'B', 8);
        $pdf->SetFillColor(248, 250, 252);
        $pdf->Cell(62, 5.5, ' TOTAL PENDAPATAN KOTOR', 1, 0, 'L', true);
        $pdf->Cell(31, 5.5, number_format((float)$payroll->total_earnings, 0, ',', '.') . ' ', 1, 0, 'R', true);
        $pdf->Cell(62, 5.5, ' TOTAL POTONGAN', 1, 0, 'L', true);
        $pdf->Cell(31, 5.5, number_format((float)$payroll->total_deductions, 0, ',', '.') . ' ', 1, 1, 'R', true);

        // Take Home Pay Summary Box
        $pdf->Ln(2);
        $pdf->SetFillColor(238, 242, 255);
        $pdf->SetDrawColor(199, 210, 254);
        $pdf->SetFont('helvetica', 'B', 9);
        $pdf->Cell(124, 7, ' GAJI BERSIH DITERIMA (TAKE HOME PAY)', 1, 0, 'L', true);
        $pdf->SetFont('helvetica', 'B', 10);
        $pdf->Cell(62, 7, 'Rp ' . number_format((float)$payroll->take_home_pay, 0, ',', '.') . ' ', 1, 1, 'R', true);
        $pdf->SetDrawColor(0, 0, 0);

        // Terbilang Note
        $pdf->SetFont('helvetica', 'I', 7.5);
        $pdf->SetTextColor(80, 80, 80);
        $pdf->Cell(0, 4.5, 'Terbilang: ' . $this->terbilangRupiah($payroll->take_home_pay), 0, 1, 'L');
        $pdf->SetTextColor(0, 0, 0);

        // Signatures (3-Column SAP/Enterprise standard voucher)
        $pdf->Ln(3);
        $ySig = $pdf->GetY();
        $pdf->SetFont('helvetica', '', 7.5);

        $pdf->SetXY(12, $ySig);
        $pdf->Cell(58, 4, 'Dibuat Oleh (HR & Payroll):', 0, 0, 'C');
        $pdf->SetXY(72, $ySig);
        $pdf->Cell(58, 4, 'Disetujui Oleh (Keuangan):', 0, 0, 'C');
        $pdf->SetXY(132, $ySig);
        $pdf->Cell(58, 4, 'Diterima Oleh (Karyawan):', 0, 1, 'C');

        $pdf->SetXY(12, $ySig + 13);
        $pdf->SetFont('helvetica', 'U', 7.5);
        $pdf->Cell(58, 4, '( Petugas Payroll )', 0, 0, 'C');

        $pdf->SetXY(72, $ySig + 13);
        $pdf->Cell(58, 4, '( Manajer Keuangan )', 0, 0, 'C');

        $pdf->SetXY(132, $ySig + 13);
        $pdf->Cell(58, 4, '( ' . ($emp->full_name ?? 'Karyawan') . ' )', 0, 1, 'C');

        $filename = 'Slip_Gaji_' . str_replace(['/', '\\'], '_', $payroll->payroll_number) . '.pdf';

        return response($pdf->Output($filename, 'S'))
            ->header('Content-Type', 'application/pdf')
            ->header('Content-Disposition', 'inline; filename="' . $filename . '"');
    }

    protected function terbilangRupiah($number): string
    {
        $angka = abs(floor((float)$number));
        if ($angka === 0) {
            return 'Nol Rupiah';
        }

        $bilangan = ['', 'Satu', 'Dua', 'Tiga', 'Empat', 'Lima', 'Enam', 'Tujuh', 'Delapan', 'Sembilan', 'Sepuluh', 'Sebelas'];

        $f = function ($nilai) use (&$f, $bilangan) {
            if ($nilai < 12) {
                return ' ' . $bilangan[$nilai];
            } elseif ($nilai < 20) {
                return $f($nilai - 10) . ' Belas';
            } elseif ($nilai < 100) {
                return $f(floor($nilai / 10)) . ' Puluh' . $f($nilai % 10);
            } elseif ($nilai < 200) {
                return ' Seratus' . $f($nilai - 100);
            } elseif ($nilai < 1000) {
                return $f(floor($nilai / 100)) . ' Ratus' . $f($nilai % 100);
            } elseif ($nilai < 2000) {
                return ' Seribu' . $f($nilai - 1000);
            } elseif ($nilai < 1000000) {
                return $f(floor($nilai / 1000)) . ' Ribu' . $f($nilai % 1000);
            } elseif ($nilai < 1000000000) {
                return $f(floor($nilai / 1000000)) . ' Juta' . $f($nilai % 1000000);
            } elseif ($nilai < 1000000000000) {
                return $f(floor($nilai / 1000000000)) . ' Miliar' . $f($nilai % 1000000000);
            } else {
                return $f(floor($nilai / 1000000000000)) . ' Triliun' . $f($nilai % 1000000000000);
            }
        };

        return trim($f($angka)) . ' Rupiah';
    }
}
