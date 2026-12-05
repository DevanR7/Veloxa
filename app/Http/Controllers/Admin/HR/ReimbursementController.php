<?php

namespace App\Http\Controllers\Admin\HR;

use App\Http\Controllers\Controller;
use App\Models\Reimbursement;
use App\Models\Employee;
use App\Models\ChartOfAccount;
use App\Models\CompanyBankAccount;
use App\Services\ReimbursementService;
use Illuminate\Http\Request;
use Illuminate\Http\RedirectResponse;
use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\Routing\Controllers\Middleware;
use Inertia\Inertia;
use Inertia\Response;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use Carbon\Carbon;

class ReimbursementController extends Controller implements HasMiddleware
{
    protected ReimbursementService $reimbursementService;

    public function __construct(ReimbursementService $reimbursementService)
    {
        $this->reimbursementService = $reimbursementService;
    }

    public static function middleware(): array
    {
        return [
            new Middleware('can:view-reimbursements', only: ['index', 'show']),
            new Middleware('can:create-reimbursements', only: ['create', 'store']),
            new Middleware('can:edit-reimbursements', only: ['edit', 'update', 'submit', 'revertToDraft']),
            new Middleware('can:delete-reimbursements', only: ['destroy']),
            new Middleware('can:approve-reimbursements', only: ['approve']),
            new Middleware('can:reject-reimbursements', only: ['reject']),
            new Middleware('can:pay-reimbursements', only: ['pay']),
            new Middleware('can:void-reimbursements', only: ['void']),
        ];
    }

    public function index(Request $request): Response
    {
        $tab = $request->query('tab', 'all');
        $search = $request->query('search', '');
        $month = $request->query('month', date('Y-m'));
        $expenseAccountId = $request->query('expense_account_id', '');

        // Base query with optional month scoping
        $baseQuery = Reimbursement::query();
        if (!empty($month)) {
            $baseQuery->whereRaw("DATE_FORMAT(date, '%Y-%m') = ?", [$month]);
        }

        // Tab counts
        $tabCounts = [
            'all' => (clone $baseQuery)->count(),
            'draft' => (clone $baseQuery)->where('status', 'draft')->count(),
            'pending' => (clone $baseQuery)->whereIn('status', ['submitted', 'pending_approval'])->count(),
            'approved' => (clone $baseQuery)->where('status', 'approved')->count(),
            'paid' => (clone $baseQuery)->where('status', 'paid')->count(),
            'rejected' => (clone $baseQuery)->where('status', 'rejected')->count(),
            'void' => (clone $baseQuery)->where('status', 'void')->count(),
        ];

        // 4 KPI Summary Cards
        $kpis = [
            'total_claims' => [
                'count' => (clone $baseQuery)->count(),
                'amount' => (float) (clone $baseQuery)->sum('amount'),
            ],
            'pending_approval' => [
                'count' => (clone $baseQuery)->whereIn('status', ['submitted', 'pending_approval'])->count(),
                'amount' => (float) (clone $baseQuery)->whereIn('status', ['submitted', 'pending_approval'])->sum('amount'),
            ],
            'approved_ready' => [
                'count' => (clone $baseQuery)->where('status', 'approved')->count(),
                'amount' => (float) (clone $baseQuery)->where('status', 'approved')->sum('amount'),
            ],
            'paid' => [
                'count' => (clone $baseQuery)->where('status', 'paid')->count(),
                'amount' => (float) (clone $baseQuery)->where('status', 'paid')->sum('amount'),
            ],
        ];

        // Filtered listing query
        $query = (clone $baseQuery)->with(['employee', 'expenseAccount', 'bankAccount', 'approvals.approver']);

        // Tab filtering
        if ($tab === 'draft') {
            $query->where('status', 'draft');
        } elseif ($tab === 'pending') {
            $query->whereIn('status', ['submitted', 'pending_approval']);
        } elseif ($tab === 'approved') {
            $query->where('status', 'approved');
        } elseif ($tab === 'paid') {
            $query->where('status', 'paid');
        } elseif ($tab === 'rejected') {
            $query->where('status', 'rejected');
        } elseif ($tab === 'void') {
            $query->where('status', 'void');
        }

        // Search filtering
        if (!empty($search)) {
            $query->where(function ($q) use ($search) {
                $q->where('reimbursement_number', 'like', "%{$search}%")
                  ->orWhere('description', 'like', "%{$search}%")
                  ->orWhereHas('employee', function ($eq) use ($search) {
                      $eq->where('first_name', 'like', "%{$search}%")
                         ->orWhere('last_name', 'like', "%{$search}%")
                         ->orWhere('employee_code', 'like', "%{$search}%");
                  });
            });
        }

        // Expense account filter
        if (!empty($expenseAccountId)) {
            $query->where('expense_account_id', $expenseAccountId);
        }

        $reimbursements = $query->orderBy('date', 'desc')
            ->orderBy('reimbursement_id', 'desc')
            ->paginate($request->query('per_page', 15))
            ->withQueryString();

        $expenseAccounts = ChartOfAccount::where('is_active', true)
            ->where(fn($q) => $q->where('account_type', 'expense')->orWhere('account_number', 'like', '6%'))
            ->orderBy('account_number')
            ->get(['account_id', 'account_number', 'account_name']);

        return Inertia::render('HR/Reimbursements/Index', [
            'reimbursements' => $reimbursements,
            'filters' => [
                'tab' => $tab,
                'search' => $search,
                'month' => $month,
                'expense_account_id' => $expenseAccountId,
            ],
            'tabCounts' => $tabCounts,
            'kpis' => $kpis,
            'expenseAccounts' => $expenseAccounts,
        ]);
    }

    public function create(): Response
    {
        $employees = Employee::where('status', 'active')
            ->with(['department', 'jobTitle'])
            ->orderBy('first_name')
            ->get();

        $expenseAccounts = ChartOfAccount::where('is_active', true)
            ->where(fn($q) => $q->where('account_type', 'expense')->orWhere('account_number', 'like', '6%'))
            ->orderBy('account_number')
            ->get(['account_id', 'account_number', 'account_name']);

        return Inertia::render('HR/Reimbursements/Create', [
            'employees' => $employees,
            'expenseAccounts' => $expenseAccounts,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'employee_id' => 'required|exists:employees,id',
            'date' => 'required|date',
            'description' => 'required|string|max:1000',
            'amount' => 'required|numeric|min:1',
            'expense_account_id' => 'required|exists:chart_of_accounts,account_id',
            'attachments.*' => 'nullable|file|mimes:pdf,jpg,jpeg,png,webp|max:10240',
        ]);

        $validated['status'] = 'draft';

        $reimbursement = Reimbursement::create($validated);

        if ($request->hasFile('attachments')) {
            foreach ($request->file('attachments') as $file) {
                $path = $file->store('reimbursements', \App\Support\PrivateStorage::DISK);
                $reimbursement->attachments()->create([
                    'file_path' => $path,
                    'file_name' => $file->getClientOriginalName(),
                    'mime_type' => $file->getMimeType(),
                ]);
            }
        }

        return redirect()->route('admin.reimbursements.show', $reimbursement->reimbursement_id)
            ->with('success', 'Draf klaim reimbursement ' . $reimbursement->reimbursement_number . ' berhasil disimpan.');
    }

    public function show($id): Response
    {
        $reimbursement = Reimbursement::with([
            'employee.department',
            'employee.jobTitle',
            'expenseAccount',
            'bankAccount.chartOfAccount',
            'attachments',
            'approvals.approver',
        ])->findOrFail($id);

        $bankAccounts = CompanyBankAccount::with('chartOfAccount')->where('is_active', true)->get();

        return Inertia::render('HR/Reimbursements/Show', [
            'reimbursement' => $reimbursement,
            'bankAccounts' => $bankAccounts,
            'currentUserId' => Auth::id(),
        ]);
    }

    public function edit($id)
    {
        $reimbursement = Reimbursement::with(['employee.department', 'employee.jobTitle', 'attachments', 'expenseAccount'])->findOrFail($id);

        if (!in_array($reimbursement->status, ['draft', 'rejected'])) {
            return redirect()->route('admin.reimbursements.show', $reimbursement->reimbursement_id)
                ->with('error', 'Hanya draf atau klaim yang ditolak yang dapat diedit.');
        }

        $employees = Employee::where('status', 'active')
            ->with(['department', 'jobTitle'])
            ->orderBy('first_name')
            ->get();

        $expenseAccounts = ChartOfAccount::where('is_active', true)
            ->where(fn($q) => $q->where('account_type', 'expense')->orWhere('account_number', 'like', '6%'))
            ->orderBy('account_number')
            ->get(['account_id', 'account_number', 'account_name']);

        return Inertia::render('HR/Reimbursements/Edit', [
            'reimbursement' => $reimbursement,
            'employees' => $employees,
            'expenseAccounts' => $expenseAccounts,
        ]);
    }

    public function update(Request $request, $id): RedirectResponse
    {
        $reimbursement = Reimbursement::findOrFail($id);

        if (!in_array($reimbursement->status, ['draft', 'rejected'])) {
            return redirect()->route('admin.reimbursements.show', $reimbursement->reimbursement_id)
                ->with('error', 'Hanya draf atau klaim yang ditolak yang dapat diperbarui.');
        }

        $validated = $request->validate([
            'employee_id' => 'required|exists:employees,id',
            'date' => 'required|date',
            'description' => 'required|string|max:1000',
            'amount' => 'required|numeric|min:1',
            'expense_account_id' => 'required|exists:chart_of_accounts,account_id',
            'attachments.*' => 'nullable|file|mimes:pdf,jpg,jpeg,png,webp|max:10240',
            'deleted_attachment_ids' => 'nullable|array',
            'deleted_attachment_ids.*' => 'integer|exists:reimbursement_attachments,attachment_id',
        ]);

        $reimbursement->update([
            'employee_id' => $validated['employee_id'],
            'date' => $validated['date'],
            'description' => $validated['description'],
            'amount' => $validated['amount'],
            'expense_account_id' => $validated['expense_account_id'],
        ]);

        // Delete removed attachments
        if (!empty($validated['deleted_attachment_ids'])) {
            $attachmentsToDelete = $reimbursement->attachments()->whereIn('attachment_id', $validated['deleted_attachment_ids'])->get();
            foreach ($attachmentsToDelete as $att) {
                \App\Support\PrivateStorage::delete($att->file_path);
                $att->delete();
            }
        }

        // Add new attachments
        if ($request->hasFile('attachments')) {
            foreach ($request->file('attachments') as $file) {
                $path = $file->store('reimbursements', \App\Support\PrivateStorage::DISK);
                $reimbursement->attachments()->create([
                    'file_path' => $path,
                    'file_name' => $file->getClientOriginalName(),
                    'mime_type' => $file->getMimeType(),
                ]);
            }
        }

        return redirect()->route('admin.reimbursements.show', $reimbursement->reimbursement_id)
            ->with('success', 'Data reimbursement berhasil diperbarui.');
    }

    public function destroy($id): RedirectResponse
    {
        $reimbursement = Reimbursement::findOrFail($id);

        if ($reimbursement->status !== 'draft' || !str_starts_with($reimbursement->reimbursement_number, 'DRAFT-')) {
            return redirect()->route('admin.reimbursements.show', $reimbursement->reimbursement_id)
                ->with('error', 'Hanya draf klaim reimbursement sementara yang dapat dihapus. Dokumen resmi yang sudah diterbitkan nomor urutnya harus melalui prosedur pembatalan (Void) agar tidak menimbulkan celah penomoran (gap numbering).');
        }

        foreach ($reimbursement->attachments as $att) {
            \App\Support\PrivateStorage::delete($att->file_path);
            $att->delete();
        }

        $reimbursementNumber = $reimbursement->reimbursement_number;
        $reimbursement->delete();

        return redirect()->route('admin.reimbursements.index')
            ->with('success', "Draf reimbursement {$reimbursementNumber} berhasil dihapus.");
    }

    public function submit($id): RedirectResponse
    {
        $reimbursement = Reimbursement::findOrFail($id);
        try {
            $this->reimbursementService->submit($reimbursement);
            return back()->with('success', 'Klaim reimbursement berhasil diajukan untuk persetujuan.');
        } catch (\Exception $e) {
            return back()->with('error', $e->getMessage());
        }
    }

    public function revertToDraft($id): RedirectResponse
    {
        $reimbursement = Reimbursement::findOrFail($id);
        try {
            $this->reimbursementService->revertToDraft($reimbursement);
            return back()->with('success', 'Klaim reimbursement berhasil ditarik kembali ke draf.');
        } catch (\Exception $e) {
            return back()->with('error', $e->getMessage());
        }
    }

    public function approve(Request $request, $id): RedirectResponse
    {
        $reimbursement = Reimbursement::findOrFail($id);
        try {
            $this->reimbursementService->approve($reimbursement, Auth::id(), $request->input('notes'));
            return back()->with('success', 'Persetujuan reimbursement berhasil diproses.');
        } catch (\Exception $e) {
            return back()->with('error', $e->getMessage());
        }
    }

    public function reject(Request $request, $id): RedirectResponse
    {
        $request->validate(['reason' => 'required|string|max:500']);
        $reimbursement = Reimbursement::findOrFail($id);

        try {
            $this->reimbursementService->reject($reimbursement, Auth::id(), $request->reason);
            return back()->with('success', 'Klaim reimbursement telah ditolak.');
        } catch (\Exception $e) {
            return back()->with('error', $e->getMessage());
        }
    }

    public function pay(Request $request, $id): RedirectResponse
    {
        $request->validate([
            'bank_account_id' => 'required|exists:company_bank_accounts,company_bank_account_id',
        ]);
        $reimbursement = Reimbursement::findOrFail($id);

        try {
            $this->reimbursementService->pay($reimbursement, $request->bank_account_id);
            return back()->with('success', 'Pembayaran reimbursement berhasil dan jurnal kas keluar telah diposting.');
        } catch (\Exception $e) {
            return back()->with('error', $e->getMessage());
        }
    }

    public function void(Request $request, $id): RedirectResponse
    {
        $reimbursement = Reimbursement::findOrFail($id);

        try {
            $reason = $request->input('reason');
            $this->reimbursementService->void($reimbursement, $reason);
            return back()->with('success', 'Reimbursement berhasil dibatalkan (void) dan jurnal akuntansi telah dibalik.');
        } catch (\Exception $e) {
            return back()->with('error', $e->getMessage());
        }
    }
}
