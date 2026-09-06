<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;

use App\Models\Payroll;
use App\Models\Employee;
use App\Models\CompanyBankAccount;
use App\Services\PayrollService;
use Inertia\Inertia;
use Carbon\Carbon;
use Illuminate\Support\Facades\Gate;

class PayrollController extends Controller
{
    protected $payrollService;

    public function __construct(PayrollService $payrollService)
    {
        $this->payrollService = $payrollService;
    }

    public function index(Request $request)
    {
        Gate::authorize('view-payroll');
        $period = $request->query('period', date('Y-m'));

        $payrolls = Payroll::with('employee')
            ->where('period', $period)
            ->latest()
            ->paginate(request('per_page', 20))
            ->withQueryString();

        return Inertia::render('Payroll/Index', [
            'payrolls' => $payrolls,
            'period' => $period
        ]);
    }

    public function generate(Request $request)
    {
        Gate::authorize('generate-payroll');
        $request->validate([
            'period' => 'required|date_format:Y-m',
            'employee_ids' => 'nullable|array'
        ]);

        try {
            $this->payrollService->generatePayroll($request->period, $request->employee_ids ?? []);
            return back()->with('success', __('Payroll berhasil digenerate.'));
        } catch (\Exception $e) {
            return back()->with('error', __('Gagal: ') . $e->getMessage());
        }
    }

    public function show(Payroll $payroll)
    {
        Gate::authorize('view-payroll');
        $payroll->load(['employee.department', 'employee.jobTitle', 'details.component']);
        $bankAccounts = CompanyBankAccount::where('is_active', true)->get();

        return Inertia::render('Payroll/Show', [
            'payroll' => $payroll,
            'bankAccounts' => $bankAccounts
        ]);
    }

    public function approve(Payroll $payroll)
    {
        Gate::authorize('approve-payroll');
        try {
            $this->payrollService->approvePayroll($payroll);
            return back()->with('success', __('Payroll berhasil disetujui dan Jurnal Gaji telah diposting.'));
        } catch (\Exception $e) {
            return back()->with('error', __('Gagal: ') . $e->getMessage());
        }
    }

    public function pay(Request $request, Payroll $payroll)
    {
        Gate::authorize('pay-payroll');
        $request->validate([
            'bank_account_id' => 'required|exists:company_bank_accounts,company_bank_account_id'
        ]);

        try {
            $this->payrollService->payPayroll($payroll, $request->bank_account_id);
            return back()->with('success', __('Payroll berhasil dibayar dan Jurnal Pembayaran telah diposting.'));
        } catch (\Exception $e) {
            return back()->with('error', __('Gagal: ') . $e->getMessage());
        }
    }

    public function void(Payroll $payroll)
    {
        Gate::authorize('void-payroll');
        try {
            $this->payrollService->voidPayroll($payroll);
            return back()->with('success', __('Payroll berhasil di-void (Reversal Jurnal dilakukan).'));
        } catch (\Exception $e) {
            return back()->with('error', __('Gagal: ') . $e->getMessage());
        }
    }
}
