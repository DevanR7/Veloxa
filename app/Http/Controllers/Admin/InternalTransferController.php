<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\InternalTransfer;
use App\Models\CompanyBankAccount;
use App\Services\AccountingService;
use App\Traits\ValidatesAccountingPeriod;
use Illuminate\Http\Request;
use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\Routing\Controllers\Middleware;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

class InternalTransferController extends Controller implements HasMiddleware
{
    public static function middleware(): array
    {
        return [
            new Middleware('can:view-internal-transfers', only: ['index']),
            new Middleware('can:create-internal-transfers', only: ['create', 'store']),
            new Middleware('can:delete-internal-transfers', only: ['destroy']),
        ];
    }

    use ValidatesAccountingPeriod;

    protected $accountingService;

    public function __construct(AccountingService $accountingService)
    {
        $this->accountingService = $accountingService;
    }


    public function index(Request $request): Response
    {
        $query = InternalTransfer::with(['fromAccount', 'toAccount', 'user'])->latest('transfer_date')->latest('transfer_id');

        if ($request->filled('search')) {
            $query->where('transfer_number', 'like', '%' . $request->search . '%')
                  ->orWhere('notes', 'like', '%' . $request->search . '%');
        }

        $currentTab = $request->input('status', 'completed');
        if ($currentTab !== 'all') {
            $query->where('status', $currentTab);
        }

        $transfers = $query->paginate(request('per_page', 15))->appends($request->query());

        return Inertia::render('InternalTransfers/Index', [
            'transfers' => $transfers,
            'filters' => $request->only('search', 'status'),
            'currentTab' => $currentTab
        ]);
    }

    public function create(): Response
    {
        $bankAccounts = CompanyBankAccount::getAvailableBanks();
        
        $expenseAccounts = \App\Models\ChartOfAccount::where('account_type', 'Beban')->where('is_active', true)->get()->map(function($acc) {
            return [
                'value' => $acc->account_id,
                'label' => "[$acc->account_number] $acc->account_name"
            ];
        });
        
        return Inertia::render('InternalTransfers/Create', [
            'bankAccounts' => collect($bankAccounts)->values(),
            'expenseAccounts' => collect($expenseAccounts)->values()
        ]);
    }

    public function show(InternalTransfer $internalTransfer): Response
    {
        $internalTransfer->load(['fromAccount', 'toAccount', 'user', 'adminFeeAccount', 'branch']);
        // If there's a cancellation_log relationship in HasDocumentNumbering, you can load it here.
        // Assuming cancellation_log exists via morphOne or similar if implemented.
        return Inertia::render('InternalTransfers/Show', [
            'transfer' => $internalTransfer
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'transfer_date' => 'required|date',
            'amount' => 'required|numeric|min:1',
            'from_bank_account_id' => 'required|exists:company_bank_accounts,company_bank_account_id',
            'to_bank_account_id' => 'required|exists:company_bank_accounts,company_bank_account_id|different:from_bank_account_id',
            'admin_fee_amount' => 'nullable|numeric|min:0',
            'admin_fee_account_id' => 'nullable|exists:chart_of_accounts,account_id',
            'reference_number' => 'nullable|string|max:150',
            'notes' => 'nullable|string|max:1000',
            'action' => 'required|in:draft,pending,completed',
        ], [
            'to_bank_account_id.different' => 'Rekening tujuan tidak boleh sama dengan rekening asal.',
        ]);

        if ($this->isDateClosed($validated['transfer_date'])) {
            return back()->with('error', 'Gagal: Tanggal mutasi berada dalam periode tutup buku.')->withInput();
        }

        DB::beginTransaction();
        try {
            $fromBank = CompanyBankAccount::findOrFail($validated['from_bank_account_id']);
            $toBank = CompanyBankAccount::findOrFail($validated['to_bank_account_id']);

            if (!$fromBank->chart_of_account_id || !$toBank->chart_of_account_id) {
                throw new \Exception('Salah satu atau kedua rekening bank tidak memiliki relasi Akun Akuntansi (COA).');
            }

            $adminFeeAmount = $validated['admin_fee_amount'] ?? 0;
            $adminFeeAccountId = $validated['admin_fee_account_id'] ?? null;

            if ($adminFeeAmount > 0 && !$adminFeeAccountId) {
                throw new \Exception('Akun Biaya Admin Bank wajib diisi jika nominal admin fee lebih dari 0.');
            }

            $status = $validated['action'];
            
            $transferNumber = InternalTransfer::generateGaplessNumber(
                \Carbon\Carbon::parse($validated['transfer_date']),
                'TR',
                'internal_transfers',
                'transfer_number',
                function ($sequence) use ($validated) {
                    $yearMonth = \Carbon\Carbon::parse($validated['transfer_date'])->format('ym');
                    return "TR-{$yearMonth}-" . str_pad($sequence, 4, '0', STR_PAD_LEFT);
                },
                Auth::user()->branch_id
            );

            $transfer = InternalTransfer::create([
                'transfer_number' => $transferNumber,
                'from_bank_account_id' => $fromBank->company_bank_account_id,
                'to_bank_account_id' => $toBank->company_bank_account_id,
                'amount' => $validated['amount'],
                'admin_fee_amount' => $adminFeeAmount,
                'admin_fee_account_id' => $adminFeeAccountId,
                'transfer_date' => $validated['transfer_date'],
                'reference_number' => $validated['reference_number'],
                'notes' => $validated['notes'],
                'status' => $status,
                'user_id' => Auth::id(),
                'branch_id' => Auth::user()->branch_id,
            ]);

            // POSTING JURNAL AKUNTANSI
            $journalGroupId = "MUTASI-" . $transfer->transfer_id;
            $description = "Mutasi Kas/Bank: " . $fromBank->bank_name . " -> " . $toBank->bank_name;

            // Debit: Bank Tujuan (Bertambah)
            $debitEntries = [
                [$toBank->chart_of_account_id, $transfer->amount, "Terima Mutasi dari " . $fromBank->bank_name]
            ];
            
            if ($adminFeeAmount > 0 && $adminFeeAccountId) {
                $debitEntries[] = [$adminFeeAccountId, $adminFeeAmount, "Biaya Admin Transfer " . $fromBank->bank_name . " -> " . $toBank->bank_name];
            }
            
            // Kredit: Bank Asal (Berkurang)
            $totalKredit = $transfer->amount + $adminFeeAmount;
            $creditEntries = [
                [$fromBank->chart_of_account_id, $totalKredit, "Kirim Mutasi ke " . $toBank->bank_name . ($adminFeeAmount > 0 ? " + Biaya Admin" : "")]
            ];

            if ($status === 'completed') {
                $this->accountingService->postJournal(
                    $journalGroupId,
                    $transfer->transfer_date,
                    $description,
                    $debitEntries,
                    $creditEntries,
                    $transfer,
                    Auth::id()
                );
            }

            DB::commit();

            return redirect()->route('admin.internal-transfers.index')
                             ->with('success', 'Mutasi internal berhasil disimpan.');

        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Internal Transfer Error: ' . $e->getMessage());
            return back()->with('error', 'Gagal menyimpan mutasi: ' . $e->getMessage())->withInput();
        }
    }

    public function edit(InternalTransfer $internalTransfer): Response|RedirectResponse
    {
        if ($internalTransfer->status === 'completed') {
            return redirect()->route('admin.internal-transfers.index')->with('error', 'Gagal: Mutasi sudah selesai (Completed) dan jurnal tidak bisa diubah dari form. Lakukan pembatalan jika salah.');
        }

        $bankAccounts = CompanyBankAccount::getAvailableBanks();
        
        $expenseAccounts = \App\Models\ChartOfAccount::where('account_type', 'Beban')->where('is_active', true)->get()->map(function($acc) {
            return [
                'value' => $acc->account_id,
                'label' => "[$acc->account_number] $acc->account_name"
            ];
        });
        
        return Inertia::render('InternalTransfers/Edit', [
            'transfer' => $internalTransfer,
            'bankAccounts' => collect($bankAccounts)->values(),
            'expenseAccounts' => collect($expenseAccounts)->values()
        ]);
    }

    public function update(Request $request, InternalTransfer $internalTransfer): RedirectResponse
    {
        if ($internalTransfer->status === 'completed' || $internalTransfer->status === 'cancelled') {
            return back()->with('error', 'Mutasi yang sudah Selesai atau Batal tidak dapat diubah.');
        }

        $validated = $request->validate([
            'transfer_date' => 'required|date',
            'amount' => 'required|numeric|min:1',
            'from_bank_account_id' => 'required|exists:company_bank_accounts,company_bank_account_id',
            'to_bank_account_id' => 'required|exists:company_bank_accounts,company_bank_account_id|different:from_bank_account_id',
            'admin_fee_amount' => 'nullable|numeric|min:0',
            'admin_fee_account_id' => 'nullable|exists:chart_of_accounts,account_id',
            'reference_number' => 'nullable|string|max:150',
            'notes' => 'nullable|string|max:1000',
            'action' => 'required|in:draft,pending,completed',
        ], [
            'to_bank_account_id.different' => 'Rekening tujuan tidak boleh sama dengan rekening asal.',
        ]);

        if ($this->isDateClosed($validated['transfer_date'])) {
            return back()->with('error', 'Gagal: Tanggal mutasi berada dalam periode tutup buku.')->withInput();
        }

        DB::beginTransaction();
        try {
            $fromBank = CompanyBankAccount::findOrFail($validated['from_bank_account_id']);
            $toBank = CompanyBankAccount::findOrFail($validated['to_bank_account_id']);

            if (!$fromBank->chart_of_account_id || !$toBank->chart_of_account_id) {
                throw new \Exception('Salah satu atau kedua rekening bank tidak memiliki relasi Akun Akuntansi (COA).');
            }

            $adminFeeAmount = $validated['admin_fee_amount'] ?? 0;
            $adminFeeAccountId = $validated['admin_fee_account_id'] ?? null;

            if ($adminFeeAmount > 0 && !$adminFeeAccountId) {
                throw new \Exception('Akun Biaya Admin Bank wajib diisi jika nominal admin fee lebih dari 0.');
            }

            $status = $validated['action'];

            $internalTransfer->update([
                'from_bank_account_id' => $fromBank->company_bank_account_id,
                'to_bank_account_id' => $toBank->company_bank_account_id,
                'amount' => $validated['amount'],
                'admin_fee_amount' => $adminFeeAmount,
                'admin_fee_account_id' => $adminFeeAccountId,
                'transfer_date' => $validated['transfer_date'],
                'reference_number' => $validated['reference_number'],
                'notes' => $validated['notes'],
                'status' => $status,
            ]);

            $journalGroupId = "MUTASI-" . $internalTransfer->transfer_id;

            if ($status === 'completed') {
                $description = "Mutasi Kas/Bank: " . $fromBank->bank_name . " -> " . $toBank->bank_name;
                $debitEntries = [
                    [$toBank->chart_of_account_id, $internalTransfer->amount, "Terima Mutasi dari " . $fromBank->bank_name]
                ];
                
                if ($adminFeeAmount > 0 && $adminFeeAccountId) {
                    $debitEntries[] = [$adminFeeAccountId, $adminFeeAmount, "Biaya Admin Transfer " . $fromBank->bank_name . " -> " . $toBank->bank_name];
                }
                
                $totalKredit = $internalTransfer->amount + $adminFeeAmount;
                $creditEntries = [
                    [$fromBank->chart_of_account_id, $totalKredit, "Kirim Mutasi ke " . $toBank->bank_name . ($adminFeeAmount > 0 ? " + Biaya Admin" : "")]
                ];

                $this->accountingService->postJournal(
                    $journalGroupId,
                    $internalTransfer->transfer_date,
                    $description,
                    $debitEntries,
                    $creditEntries,
                    $internalTransfer,
                    Auth::id()
                );
            }

            DB::commit();
            return redirect()->route('admin.internal-transfers.index')->with('success', 'Mutasi internal berhasil diperbarui.');

        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Update Transfer Error: ' . $e->getMessage());
            return back()->with('error', 'Gagal memperbarui mutasi: ' . $e->getMessage())->withInput();
        }
    }

    public function destroy(Request $request, InternalTransfer $internalTransfer): RedirectResponse
    {
        if ($internalTransfer->status === 'cancelled') {
            return back()->with('error', 'Mutasi ini sudah dibatalkan.');
        }

        $request->validate([
            'cancel_reason' => 'required|string|max:1000'
        ]);

        $journalGroupId = "MUTASI-" . $internalTransfer->transfer_id;
        
        if ($error = $this->checkTransactionLock($internalTransfer->transfer_date, $journalGroupId)) {
            return back()->with('error', "Gagal Hapus: " . $error);
        }

        DB::beginTransaction();
        try {
            // FIX: Gunakan fungsi helper reverseAndClearJournal untuk menangani Jurnal Pembalik otomatis
            $description = "Reversal Mutasi Kas/Bank #" . $internalTransfer->transfer_number;
            $this->reverseAndClearJournal($journalGroupId, $description, $internalTransfer);

            InternalTransfer::cancelDocument($internalTransfer, 'transfer_number', $request->cancel_reason);
            $internalTransfer->update(['status' => 'cancelled']);

            DB::commit();
            return redirect()->route('admin.internal-transfers.index')->with('success', 'Mutasi dibatalkan (Void) dan jurnal direversal.');

        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Delete Transfer Error: ' . $e->getMessage());
            return back()->with('error', 'Gagal membatalkan mutasi: ' . $e->getMessage());
        }
    }

    public function forceDestroy(InternalTransfer $internalTransfer): RedirectResponse
    {
        Gate::authorize('delete', $internalTransfer);

        if ($internalTransfer->status !== 'cancelled') {
            return back()->with('error', 'Hanya mutasi yang sudah Dibatalkan yang bisa dihapus permanen.');
        }

        DB::beginTransaction();
        try {
            InternalTransfer::forceDestroyDocument($internalTransfer, 'transfer_number');
            $internalTransfer->delete();

            DB::commit();
            return redirect()->route('admin.internal-transfers.index')
                ->with('success', 'Mutasi dihapus sepenuhnya dari Database.');
        } catch (\Exception $e) {
            DB::rollBack();
            return back()->with('error', 'Gagal hapus permanen: ' . $e->getMessage());
        }
    }

    /**
     * Helper Function: Membuat Reversal Journal dan "Membersihkan" Ikatan Jurnal Lama
     */
    private function reverseAndClearJournal(string $journalGroupId, string $reversalDescription, $referenceModel)
    {
        $originalEntries = DB::table('general_ledgers')->where('journal_group_id', $journalGroupId)->get();
        if ($originalEntries->isEmpty()) return;

        $debitEntries = [];
        $creditEntries = [];

        foreach ($originalEntries as $entry) {
            if ($entry->debit > 0) $creditEntries[] = [$entry->chart_of_account_id, $entry->debit, "Reversal: " . $entry->description];
            if ($entry->credit > 0) $debitEntries[] = [$entry->chart_of_account_id, $entry->credit, "Reversal: " . $entry->description];
        }

        if (!empty($debitEntries) || !empty($creditEntries)) {
            $this->accountingService->postJournal(
                str_replace('MUTASI-', 'MUTASI-REV-', $journalGroupId), 
                now(), 
                $reversalDescription, 
                $debitEntries, 
                $creditEntries, 
                $referenceModel,
                Auth::id()
            );
        }  
    }
}
