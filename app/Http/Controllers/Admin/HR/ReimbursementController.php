<?php

namespace App\Http\Controllers\Admin\HR;

use App\Http\Controllers\Controller;
use App\Models\Reimbursement;
use App\Models\Employee;
use App\Models\ChartOfAccount;
use App\Models\CompanyBankAccount;
use App\Services\ReimbursementService;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use Carbon\Carbon;

class ReimbursementController extends Controller
{
    protected $reimbursementService;

    public function __construct(ReimbursementService $reimbursementService)
    {
        $this->reimbursementService = $reimbursementService;
    }

    public function index(Request $request)
    {
        $reimbursements = Reimbursement::with(['employee', 'approvals'])
            ->orderBy('created_at', 'desc')
            ->paginate(request('per_page', 15));

        return Inertia::render('HR/Reimbursements/Index', [
            'reimbursements' => $reimbursements
        ]);
    }

    public function create()
    {
        $employees = Employee::where('is_active', true)->get(['id', 'first_name', 'last_name', 'employee_code']);
        $expenseAccounts = ChartOfAccount::where('account_number', 'like', '6%')->get(['account_id', 'account_number', 'account_name']);

        return Inertia::render('HR/Reimbursements/Create', [
            'employees' => $employees,
            'expenseAccounts' => $expenseAccounts
        ]);
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'employee_id' => 'required|exists:employees,id',
            'date' => 'required|date',
            'description' => 'required|string|max:255',
            'amount' => 'required|numeric|min:1',
            'expense_account_id' => 'required|exists:chart_of_accounts,account_id',
            'attachments.*' => 'nullable|file|mimes:pdf,jpg,jpeg,png|max:5120'
        ]);

        $validated['reimbursement_number'] = Reimbursement::generateDocumentNumber('REIM', 'reimbursement_id');
        $validated['status'] = 'draft';

        $reimbursement = Reimbursement::create($validated);

        if ($request->hasFile('attachments')) {
            foreach ($request->file('attachments') as $file) {
                $path = $file->store('reimbursements', 'public');
                $reimbursement->attachments()->create([
                    'file_path' => $path,
                    'file_name' => $file->getClientOriginalName(),
                    'mime_type' => $file->getMimeType()
                ]);
            }
        }

        return redirect()->route('admin.reimbursements.show', $reimbursement->reimbursement_id)
            ->with('success', 'Draft Reimbursement berhasil dibuat.');
    }

    public function show($id)
    {
        $reimbursement = Reimbursement::with([
            'employee', 
            'expenseAccount', 
            'bankAccount', 
            'attachments', 
            'approvals.approver'
        ])->findOrFail($id);
        
        $bankAccounts = CompanyBankAccount::with('chartOfAccount')->where('is_active', true)->get();

        return Inertia::render('HR/Reimbursements/Show', [
            'reimbursement' => $reimbursement,
            'bankAccounts' => $bankAccounts,
            'currentUserId' => Auth::id()
        ]);
    }

    public function submit($id)
    {
        $reimbursement = Reimbursement::findOrFail($id);
        try {
            $this->reimbursementService->submit($reimbursement);
            return back()->with('success', 'Reimbursement berhasil diajukan untuk persetujuan.');
        } catch (\Exception $e) {
            return back()->with('error', $e->getMessage());
        }
    }

    public function approve(Request $request, $id)
    {
        $reimbursement = Reimbursement::findOrFail($id);
        try {
            $this->reimbursementService->approve($reimbursement, Auth::id(), $request->input('notes'));
            return back()->with('success', 'Persetujuan berhasil.');
        } catch (\Exception $e) {
            return back()->with('error', $e->getMessage());
        }
    }

    public function reject(Request $request, $id)
    {
        $request->validate(['reason' => 'required|string']);
        $reimbursement = Reimbursement::findOrFail($id);
        
        try {
            $this->reimbursementService->reject($reimbursement, Auth::id(), $request->reason);
            return back()->with('success', 'Reimbursement ditolak.');
        } catch (\Exception $e) {
            return back()->with('error', $e->getMessage());
        }
    }

    public function pay(Request $request, $id)
    {
        $request->validate(['bank_account_id' => 'required|exists:company_bank_accounts,company_bank_account_id']);
        $reimbursement = Reimbursement::findOrFail($id);
        
        try {
            $this->reimbursementService->pay($reimbursement, $request->bank_account_id);
            return back()->with('success', 'Reimbursement berhasil dibayar dan dijurnal.');
        } catch (\Exception $e) {
            return back()->with('error', $e->getMessage());
        }
    }

    public function void($id)
    {
        $reimbursement = Reimbursement::findOrFail($id);
        
        try {
            $this->reimbursementService->void($reimbursement);
            return back()->with('success', 'Reimbursement berhasil dibatalkan (void).');
        } catch (\Exception $e) {
            return back()->with('error', $e->getMessage());
        }
    }
}
