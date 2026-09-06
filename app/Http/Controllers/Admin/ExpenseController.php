<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Expense;
use App\Models\ChartOfAccount;
use App\Models\CostCenter;
use App\Models\Employee;
use App\Services\AccountingService;
use Illuminate\Http\Request;
use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\Routing\Controllers\Middleware;
use Illuminate\Support\Facades\Auth;
use Illuminate\Http\RedirectResponse;
use App\Traits\ValidatesAccountingPeriod;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Inertia\Inertia;
use Inertia\Response;

class ExpenseController extends Controller implements HasMiddleware
{   
    use ValidatesAccountingPeriod;
    protected $accountingService;

    public static function middleware(): array
    {
        return [
            new Middleware('can:view-expenses', only: ['index', 'show', 'exportPdf']),
            new Middleware('can:create-expenses', only: ['create', 'store', 'requestApproval']),
            new Middleware('can:edit-expenses', only: ['edit', 'update', 'confirm', 'rejectApproval']),
            new Middleware('can:delete-expenses', only: ['destroy', 'cancel', 'forceDestroy']),
        ];
    }

    public function __construct(AccountingService $accountingService)
    {
        $this->accountingService = $accountingService;
    }

    public function index(Request $request): Response
    {
        $user = Auth::user();
        $query = Expense::with(['claimant', 'approver', 'expenseAccount', 'cashBankAccount', 'costCenter']); 

        if (!$user->isGlobal()) {
            $query->where('branch_id', $user->branch_id);
        }

        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function($q) use ($search) {
                $q->where('description', 'like', "%{$search}%")
                  ->orWhere('category', 'like', "%{$search}%")
                  ->orWhere('expense_number', 'like', "%{$search}%")
                  ->orWhere('reference_number', 'like', "%{$search}%");
            });
        }
        
        // --- PERBAIKAN: MENDUKUNG SWITCHAR TAB ALL (LIHAT SEMUA) ---
        $tab = $request->input('tab', 'active');
        if ($tab === 'draft') {
            $query->whereIn('status', ['draft', 'pending_approval']);
        } elseif ($tab === 'cancelled') {
            $query->where('status', 'cancelled');
        } elseif ($tab === 'all') {
            // Jika memilih 'all', biarkan tanpa filter status dokumen
        } else {
            $query->where('status', 'completed');
        }

        if ($request->filled('start_date')) $query->whereDate('expense_date', '>=', $request->start_date);
        if ($request->filled('end_date')) $query->whereDate('expense_date', '<=', $request->end_date);

        $expenses = $query->latest('expense_date')->latest('expense_id')->paginate(request('per_page', 15))->withQueryString();
        
        // Statistik Grid Cards
        $statTotalAmount = Expense::where('status', 'completed')->when(!$user->isGlobal(), fn($q) => $q->where('branch_id', $user->branch_id))->sum('amount');
        $statPendingAmount = Expense::where('status', 'pending_approval')->when(!$user->isGlobal(), fn($q) => $q->where('branch_id', $user->branch_id))->sum('amount');
        $statPendingCount = Expense::where('status', 'pending_approval')->when(!$user->isGlobal(), fn($q) => $q->where('branch_id', $user->branch_id))->count();
        $statVoidCount = Expense::where('status', 'cancelled')->when(!$user->isGlobal(), fn($q) => $q->where('branch_id', $user->branch_id))->count();

        return Inertia::render('Expenses/Index', [
            'expenses' => $expenses,
            'stats' => [
                'totalAmount' => (float) $statTotalAmount,
                'pendingAmount' => (float) $statPendingAmount,
                'pendingCount' => (int) $statPendingCount,
                'voidCount' => (int) $statVoidCount,
            ],
            'filters' => $request->only(['search', 'start_date', 'end_date', 'tab'])
        ]);
    }

    public function create(): Response
    {
        $expenseAccounts = ChartOfAccount::where('account_type', 'Beban')->where('is_active', true)->orderBy('account_number')->get();
        $cashAccounts = ChartOfAccount::where('account_type', 'Aset')->where('is_active', true)->orderBy('account_number')->get()
            ->filter(fn($account) => str_contains(strtolower($account->account_name), 'kas') || str_contains(strtolower($account->account_name), 'bank'))->values();
        $costCenters = CostCenter::where('is_active', true)->orderBy('name')->get();
        $employees = Employee::where('status', 'active')->orderBy('first_name')->get();
        $projects = \App\Models\Project::where('status', 'active')->orderBy('name')->get(['project_id', 'project_number', 'name']);

        return Inertia::render('Expenses/Create', [
            'expenseAccounts' => $expenseAccounts,
            'cashAccounts' => $cashAccounts,
            'costCenters' => $costCenters,
            'employees' => $employees,
            'projects' => $projects,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'expense_date' => 'required|date',
            'amount' => 'required|numeric|min:1',
            'description' => 'required|string|max:1000',
            'chart_of_account_id' => 'required|exists:chart_of_accounts,account_id',
            'cash_bank_account_id' => 'required|exists:chart_of_accounts,account_id',
            'cost_center_id' => 'nullable|exists:cost_centers,id',
            'reference_number' => 'nullable|string|max:255',
            'employee_id' => 'nullable|exists:employees,id',
            'project_id' => 'nullable|exists:projects,project_id',
            'attachment' => 'nullable|file|mimes:jpeg,png,jpg,webp,pdf|max:5120', 
        ]);

        if ($this->isDateClosed($validated['expense_date'])) {
             return back()->with('error', 'Gagal: Tanggal pengeluaran masuk periode tutup buku.')->withInput();
        }

        $expenseAccount = ChartOfAccount::find($validated['chart_of_account_id']);
        
        DB::beginTransaction();
        try {
            $attachmentPath = null;
            if ($request->hasFile('attachment')) {
                $attachmentPath = $request->file('attachment')->store('expenses', 'public');
            }

            // Cek Bypass Jurnal
            $action = $request->input('submit_action', 'draft');
            $isBypass = (Auth::user()->isGlobal() || Auth::user()->can('edit-expenses')) && $action === 'posting';
            
            // Menutup Celah: Jika bypass, catat pembuatnya sebagai orang yang menyetujui.
            $status = $isBypass ? 'completed' : 'draft';
            $approvedBy = $isBypass ? Auth::id() : null;
            $approvedAt = $isBypass ? now() : null;

            // IMPLEMENTASI LATE NUMBERING: Draft pakai awalan sementara
            if ($status === 'draft') {
                $expenseNumber = 'DRAFT-EXP-' . time() . '-' . rand(100, 999);
            } else {
                $expenseNumber = Expense::generateNumber($validated['expense_date']);
            }

            $expense = Expense::create([
                'branch_id' => Auth::user()->branch_id,
                'expense_number' => $expenseNumber,
                'expense_date' => $validated['expense_date'],
                'amount' => $validated['amount'],
                'description' => $validated['description'],
                'reference_number' => $validated['reference_number'] ?? null,
                'employee_id' => $validated['employee_id'] ?? (Auth::user()->employee ? Auth::user()->employee->id : null),
                'project_id' => $validated['project_id'] ?? null,
                'approved_by' => $approvedBy,
                'approved_at' => $approvedAt,
                'chart_of_account_id' => $validated['chart_of_account_id'],
                'cash_bank_account_id' => $validated['cash_bank_account_id'],
                'cost_center_id' => $validated['cost_center_id'] ?? null,
                'attachment_path' => $attachmentPath,
                'category' => $expenseAccount->account_name, 
                'status' => $status
            ]);

            // Eksekusi Jurnal jika Bypass
            if ($isBypass) {
                $journalGroupId = "EXP-" . $expense->expense_id;
                $description = "Beban/Pengeluaran Kas #" . $expenseNumber;

                $debitEntries = [[$validated['chart_of_account_id'], $validated['amount'], $validated['description']]];
                $creditEntries = [[$validated['cash_bank_account_id'], $validated['amount'], "Pembayaran " . $validated['description']]];

                $this->accountingService->postJournal(
                    $journalGroupId, $validated['expense_date'], $description,
                    $debitEntries, $creditEntries, $expense, Auth::id()
                );
            }

            DB::commit();
            $msg = $isBypass ? 'Pengeluaran berhasil disetujui secara langsung dan Jurnal diposting.' : 'Draf pengeluaran berhasil dibuat. Silakan periksa kembali sebelum diposting.';
            return redirect()->route('admin.expenses.show', $expense->expense_id)->with('success', $msg);

        } catch (\Exception $e) {
            DB::rollBack();
            return back()->with('error', 'Gagal menyimpan: ' . $e->getMessage())->withInput();
        }
    }

    public function requestApproval(Expense $expense): RedirectResponse
    {
        if ($expense->status !== 'draft') return back()->with('error', 'Hanya dokumen Draft yang bisa diajukan.');
        
        // IMPLEMENTASI LATE NUMBERING
        if (str_starts_with($expense->expense_number, 'DRAFT-')) {
            $expense->expense_number = Expense::generateNumber($expense->expense_date);
        }

        $expense->update([
            'status' => 'pending_approval',
            'expense_number' => $expense->expense_number
        ]);
        return back()->with('success', 'Dokumen diajukan untuk disetujui Manajer/Atasan.');
    }

    public function rejectApproval(Request $request, Expense $expense): RedirectResponse
    {
        if ($expense->status !== 'pending_approval') return back()->with('error', 'Hanya dokumen Menunggu Persetujuan yang bisa ditolak.');
        $request->validate(['reject_notes' => 'required|string|max:500']);
        
        $expense->update([
            'status' => 'draft',
            'description' => $expense->description . "\n[Ditolak: " . $request->reject_notes . "]"
        ]);
        return back()->with('success', 'Pengeluaran ditolak dan dikembalikan menjadi Draft.');
    }

    public function confirm(Expense $expense): RedirectResponse
    {
        if (!in_array($expense->status, ['draft', 'pending_approval'])) {
            return back()->with('error', 'Hanya dokumen Draft atau Pending yang bisa diposting.');
        }

        if ($this->isDateClosed($expense->expense_date)) {
             return back()->with('error', 'Gagal: Tanggal pengeluaran masuk periode tutup buku.');
        }

        DB::beginTransaction();
        try {
            // IMPLEMENTASI LATE NUMBERING (jika dikonfirmasi langsung dari draft tanpa lewat pending)
            if (str_starts_with($expense->expense_number, 'DRAFT-')) {
                $expense->expense_number = Expense::generateNumber($expense->expense_date);
            }

            // Menutup Celah: Mencatat jejak siapa yang menyetujui
            $expense->update([
                'status' => 'completed',
                'approved_by' => Auth::id(),
                'approved_at' => now(),
                'expense_number' => $expense->expense_number
            ]);

            $journalGroupId = "EXP-" . $expense->expense_id;
            $description = "Beban/Pengeluaran Kas #" . $expense->expense_number;

            $debitEntries = [[$expense->chart_of_account_id, $expense->amount, $expense->description]];
            $creditEntries = [[$expense->cash_bank_account_id, $expense->amount, "Pembayaran " . $expense->description]];

            $this->accountingService->postJournal(
                $journalGroupId, $expense->expense_date, $description,
                $debitEntries, $creditEntries, $expense, Auth::id()
            );

            DB::commit();
            return back()->with('success', 'Pengeluaran disetujui, Kas terpotong, dan Jurnal diposting.');
        } catch (\Exception $e) {
            DB::rollBack();
            return back()->with('error', 'Gagal memposting: ' . $e->getMessage());
        }
    }

    public function show(Expense $expense): Response
    {
        $expense->load(['expenseAccount', 'cashBankAccount', 'costCenter', 'claimant', 'approver']);
        if ($expense->status === 'cancelled') $expense->load('cancellationLog.user');

        return Inertia::render('Expenses/Show', ['expense' => $expense]);
    }

    public function edit(Expense $expense): Response|RedirectResponse
    {
        if (!in_array($expense->status, ['draft', 'pending_approval'])) {
            return back()->with('error', 'Pengeluaran yang sudah diposting atau dibatalkan tidak dapat diedit langsung. Silakan Batalkan (Void) dan buat baru.');
        }

        $expenseAccounts = ChartOfAccount::where('account_type', 'Beban')->where('is_active', true)->orderBy('account_number')->get();
        $cashAccounts = ChartOfAccount::where('account_type', 'Aset')->where('is_active', true)->orderBy('account_number')->get()
            ->filter(fn($account) => str_contains(strtolower($account->account_name), 'kas') || str_contains(strtolower($account->account_name), 'bank'))->values();
        $costCenters = CostCenter::where('is_active', true)->orderBy('name')->get();
        $employees = Employee::where('status', 'active')->orderBy('first_name')->get();
        $projects = \App\Models\Project::where('status', 'active')->orderBy('name')->get(['project_id', 'project_number', 'name']);

        return Inertia::render('Expenses/Edit', [
            'expense' => $expense,
            'expenseAccounts' => $expenseAccounts,
            'cashAccounts' => $cashAccounts,
            'costCenters' => $costCenters,
            'employees' => $employees,
            'projects' => $projects,
        ]);
    }

    public function update(Request $request, Expense $expense): RedirectResponse
    {   
        if (!in_array($expense->status, ['draft', 'pending_approval'])) return back()->with('error', 'Tidak bisa diupdate.');

        $validated = $request->validate([
            'expense_date' => 'required|date',
            'amount' => 'required|numeric|min:1',
            'description' => 'required|string|max:1000',
            'chart_of_account_id' => 'required|exists:chart_of_accounts,account_id',
            'cash_bank_account_id' => 'required|exists:chart_of_accounts,account_id',
            'cost_center_id' => 'nullable|exists:cost_centers,id',
            'reference_number' => 'nullable|string|max:255',
            'employee_id' => 'nullable|exists:employees,id',
            'project_id' => 'nullable|exists:projects,project_id',
            'attachment' => 'nullable|file|mimes:jpeg,png,jpg,pdf|max:5120', 
        ]);

        $expenseAccount = ChartOfAccount::find($validated['chart_of_account_id']);

        DB::beginTransaction();
        try {
            if ($request->hasFile('attachment')) {
                if ($expense->attachment_path) Storage::disk('public')->delete($expense->attachment_path);
                $expense->attachment_path = $request->file('attachment')->store('expenses', 'public');
            }

            $newStatus = $expense->status === 'pending_approval' ? 'draft' : $expense->status;

            $expense->update([
                'expense_date' => $validated['expense_date'],
                'amount' => $validated['amount'],
                'description' => $validated['description'],
                'reference_number' => $validated['reference_number'] ?? null,
                'chart_of_account_id' => $validated['chart_of_account_id'],
                'cash_bank_account_id' => $validated['cash_bank_account_id'],
                'cost_center_id' => $validated['cost_center_id'] ?? null,
                'employee_id' => $validated['employee_id'] ?? $expense->employee_id ?? (Auth::user()->employee ? Auth::user()->employee->id : null),
                'project_id' => $validated['project_id'] ?? null,
                'category' => $expenseAccount->account_name, 
                'status' => $newStatus
            ]);

            DB::commit();
            return redirect()->route('admin.expenses.show', $expense->expense_id)->with('success', 'Draf pengeluaran berhasil diperbarui.');
        
        } catch (\Exception $e) {
            DB::rollBack();
            return back()->with('error', 'Gagal mengupdate data: ' . $e->getMessage())->withInput();
        }
    }

    public function cancel(Request $request, Expense $expense): RedirectResponse
    {
        if ($expense->status === 'cancelled') return back()->with('error', 'Sudah dibatalkan sebelumnya.');
        $request->validate(['cancel_reason' => 'required|string|max:1000']);
        
        $journalGroupId = "EXP-" . $expense->expense_id;
        if ($error = $this->checkTransactionLock($expense->expense_date, $journalGroupId)) {
            return back()->with('error', "Gagal Batal: " . $error);
        }

        DB::beginTransaction();
        try {
            if ($expense->status === 'completed') {
                $reversalGroupId = "EXP-REVERSAL-" . $expense->expense_id;
                $description = "Reversal Beban #" . $expense->expense_number;

                $debitEntries = [[$expense->cash_bank_account_id, $expense->amount, "Reversal Kas Masuk"]];
                $creditEntries = [[$expense->chart_of_account_id, $expense->amount, "Reversal Pembebanan Biaya"]];
                
                $this->accountingService->postJournal($reversalGroupId, now(), $description, $debitEntries, $creditEntries, $expense, Auth::id());
            }

            Expense::cancelDocument($expense, 'expense_number', $request->cancel_reason);
            $expense->update(['status' => 'cancelled']);
            
            DB::commit();
            return redirect()->route('admin.expenses.index')->with('success', 'Pengeluaran dibatalkan. Nomor dokumen telah dibebaskan.');
        } catch (\Exception $e) {
            DB::rollBack();
            return back()->with('error', 'Gagal membatalkan: ' . $e->getMessage());
        }
    }

    public function destroy(Expense $expense) {
        return back()->with('error', 'Gunakan aksi Batalkan Dokumen (Void) untuk membatalkan pengeluaran.');
    }

    public function forceDestroy(Expense $expense): RedirectResponse
    {   
        if (!in_array($expense->status, ['cancelled', 'draft'])) {
            return back()->with('error', 'Hanya data yang sudah Dibatalkan (Void) atau Draft yang bisa dihapus permanen.');
        }

        DB::beginTransaction();
        try {
            if ($expense->attachment_path) Storage::disk('public')->delete($expense->attachment_path);
            
            Expense::forceDestroyDocument($expense, 'expense_number');
            
            // Menutup Celah: Membersihkan Jurnal Yatim
            \App\Models\GeneralLedger::where('journal_group_id', "EXP-" . $expense->expense_id)->delete();
            \App\Models\GeneralLedger::where('journal_group_id', "EXP-REVERSAL-" . $expense->expense_id)->delete();

            $expense->delete();
            DB::commit();
            return redirect()->route('admin.expenses.index')->with('success', 'Data pengeluaran dihapus permanen dari Database.');
        } catch (\Exception $e) {
            DB::rollBack();
            return back()->with('error', 'Gagal menghapus permanen: ' . $e->getMessage());
        }
    }

    public function exportPdf(Expense $expense)
    {
        $expense->load(['expenseAccount', 'cashBankAccount', 'costCenter', 'claimant', 'approver']);

        $pdf = new \TCPDF('L', 'mm', 'A5', true, 'UTF-8', false);
        
        $pdf->SetCreator('Veloxa ERP');
        $pdf->SetAuthor(Auth::user()->full_name ?? 'System');
        $pdf->SetTitle('Bukti Kas Keluar - ' . $expense->expense_number);
        $pdf->SetMargins(15, 15, 15);
        $pdf->setPrintHeader(false); 
        $pdf->setPrintFooter(false); 
        $pdf->SetAutoPageBreak(TRUE, 15);
        $pdf->AddPage();

        if ($expense->status === 'cancelled') {
            $pdf->SetFont('helvetica', 'B', 70);
            $pdf->SetTextColor(255, 200, 200);
            $pdf->StartTransform();
            $pdf->Rotate(30, 100, 100);
            $pdf->Text(50, 50, 'VOIDED');
            $pdf->StopTransform();
            $pdf->SetTextColor(0, 0, 0); 
        }

        $pdf->SetFont('helvetica', 'B', 16);
        $pdf->Cell(0, 8, 'BUKTI KAS KELUAR', 0, 1, 'C');
        $pdf->SetFont('helvetica', '', 10);
        $pdf->SetTextColor(100, 100, 100);
        $pdf->Cell(0, 5, 'Payment Voucher', 0, 1, 'C');
        $pdf->SetTextColor(0, 0, 0);
        $pdf->Ln(8);

        $pdf->SetFont('helvetica', 'B', 10);
        $pdf->Cell(35, 6, 'No. Voucher', 0, 0);
        $pdf->Cell(5, 6, ':', 0, 0);
        $pdf->SetFont('helvetica', '', 10);
        $pdf->Cell(80, 6, $expense->expense_number, 0, 0);

        $pdf->SetFont('helvetica', 'B', 10);
        $pdf->Cell(35, 6, 'Tanggal Bayar', 0, 0);
        $pdf->Cell(5, 6, ':', 0, 0);
        $pdf->SetFont('helvetica', '', 10);
        $pdf->Cell(0, 6, \Carbon\Carbon::parse($expense->expense_date)->translatedFormat('d F Y'), 0, 1);
        $pdf->Ln(4);

        $pdf->Line(15, $pdf->GetY(), 195, $pdf->GetY());
        $pdf->Ln(4);

        $pdf->SetFont('helvetica', 'B', 10);
        $pdf->Cell(45, 8, 'Dibayarkan Dari', 0, 0);
        $pdf->Cell(5, 8, ':', 0, 0);
        $pdf->SetFont('helvetica', '', 10);
        $pdf->Cell(0, 8, ($expense->cashBankAccount->account_name ?? '-') . ' [' . ($expense->cashBankAccount->account_number ?? '-') . ']', 0, 1);

        $pdf->SetFont('helvetica', 'B', 10);
        $pdf->Cell(45, 8, 'Kode Pos Biaya', 0, 0);
        $pdf->Cell(5, 8, ':', 0, 0);
        $pdf->SetFont('helvetica', '', 10);
        $coaText = ($expense->expenseAccount->account_number ?? '') . ' - ' . $expense->category;
        if ($expense->costCenter) {
            $coaText .= ' (CC: ' . $expense->costCenter->name . ')';
        }
        $pdf->Cell(0, 8, $coaText, 0, 1);

        $pdf->SetFont('helvetica', 'B', 10);
        $pdf->Cell(45, 8, 'Untuk Keperluan', 0, 0);
        $pdf->Cell(5, 8, ':', 0, 0);
        $pdf->SetFont('helvetica', '', 10);
        $pdf->MultiCell(0, 8, $expense->description, 0, 'L', false, 1, '', '', true, 0, false, true, 0, 'T');

        if ($expense->reference_number) {
            $pdf->SetFont('helvetica', 'I', 9);
            $pdf->SetTextColor(100, 100, 100);
            $pdf->Cell(50, 6, '', 0, 0);
            $pdf->Cell(0, 6, 'Ref Nota: ' . $expense->reference_number, 0, 1);
            $pdf->SetTextColor(0, 0, 0);
        }
        $pdf->Ln(2);

        $pdf->SetFont('helvetica', 'B', 11);
        $pdf->Cell(45, 10, 'Uang Sejumlah', 0, 0);
        $pdf->Cell(5, 10, ':', 0, 0);
        $pdf->SetFont('helvetica', 'B', 14);
        $pdf->SetTextColor(220, 38, 38); 
        $pdf->Cell(0, 10, 'Rp ' . number_format($expense->amount, 0, ',', '.'), 0, 1);
        $pdf->SetTextColor(0, 0, 0);

        $pdf->Ln(2);
        $pdf->Line(15, $pdf->GetY(), 195, $pdf->GetY());
        $pdf->Ln(6);

        $pdf->SetFont('helvetica', 'B', 9);
        $pdf->Cell(60, 6, 'Dibuat Oleh', 0, 0, 'C');
        $pdf->Cell(60, 6, 'Disetujui Oleh', 0, 0, 'C'); // Diubah dari 'Diperiksa Oleh'
        $pdf->Cell(60, 6, 'Penerima Dana', 0, 1, 'C');
        
        $pdf->Ln(15); 
        
        $pdf->SetFont('helvetica', '', 9);
        $pdf->Cell(60, 6, $expense->claimant->first_name ?? 'System', 0, 0, 'C');
        
        // Menutup Celah: Tanda tangan PDF sekarang dinamis (Bukan lagi hardcode "Manajer Keuangan")
        $approverName = $expense->approver ? $expense->approver->full_name : '....................................';
        $pdf->Cell(60, 6, $approverName, 0, 0, 'C');
        
        $pdf->Cell(60, 6, '(....................................)', 0, 1, 'C');

        $pdf->Output("BKK_{$expense->expense_number}.pdf", 'I');
        exit;
    }
}