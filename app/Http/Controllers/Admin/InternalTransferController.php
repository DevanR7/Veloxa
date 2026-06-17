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
use Illuminate\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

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


    public function index(Request $request): View
    {
        $query = InternalTransfer::with(['fromAccount', 'toAccount', 'user'])->latest('transfer_date')->latest('transfer_id');

        if ($request->filled('search')) {
            $query->where('transfer_number', 'like', '%' . $request->search . '%')
                  ->orWhere('notes', 'like', '%' . $request->search . '%');
        }

        $transfers = $query->paginate(15)->appends($request->query());

        return view('admin.internal_transfers.index', compact('transfers'));
    }

    public function create(): View
    {
        $bankAccounts = CompanyBankAccount::getAvailableBanks();
        return view('admin.internal_transfers.create', compact('bankAccounts'));
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'transfer_date' => 'required|date',
            'amount' => 'required|numeric|min:1',
            'from_bank_account_id' => 'required|exists:company_bank_accounts,company_bank_account_id',
            'to_bank_account_id' => 'required|exists:company_bank_accounts,company_bank_account_id|different:from_bank_account_id',
            'reference_number' => 'nullable|string|max:150',
            'notes' => 'nullable|string|max:1000',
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

            $transfer = InternalTransfer::create([
                'transfer_number' => InternalTransfer::generateNumber(),
                'from_bank_account_id' => $fromBank->company_bank_account_id,
                'to_bank_account_id' => $toBank->company_bank_account_id,
                'amount' => $validated['amount'],
                'transfer_date' => $validated['transfer_date'],
                'reference_number' => $validated['reference_number'],
                'notes' => $validated['notes'],
                'user_id' => Auth::id(),
            ]);

            // POSTING JURNAL AKUNTANSI
            $journalGroupId = "MUTASI-" . $transfer->transfer_id;
            $description = "Mutasi Kas/Bank: " . $fromBank->bank_name . " -> " . $toBank->bank_name;

            // Debit: Bank Tujuan (Bertambah)
            $debitEntries = [
                [$toBank->chart_of_account_id, $transfer->amount, "Terima Mutasi dari " . $fromBank->bank_name]
            ];
            
            // Kredit: Bank Asal (Berkurang)
            $creditEntries = [
                [$fromBank->chart_of_account_id, $transfer->amount, "Kirim Mutasi ke " . $toBank->bank_name]
            ];

            $this->accountingService->postJournal(
                $journalGroupId,
                $transfer->transfer_date,
                $description,
                $debitEntries,
                $creditEntries,
                $transfer,
                Auth::id()
            );

            DB::commit();
            return redirect()->route('admin.internal-transfers.index')->with('success', 'Mutasi kas/bank berhasil dicatat.');

        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Internal Transfer Error: ' . $e->getMessage());
            return back()->with('error', 'Gagal menyimpan mutasi: ' . $e->getMessage())->withInput();
        }
    }

    public function destroy(InternalTransfer $internalTransfer): RedirectResponse
    {
        $journalGroupId = "MUTASI-" . $internalTransfer->transfer_id;
        
        if ($error = $this->checkTransactionLock($internalTransfer->transfer_date, $journalGroupId)) {
            return back()->with('error', "Gagal Hapus: " . $error);
        }

        DB::beginTransaction();
        try {
            // FIX: Gunakan fungsi helper reverseAndClearJournal untuk menangani Jurnal Pembalik otomatis
            $description = "Reversal Mutasi Kas/Bank #" . $internalTransfer->transfer_number;
            $this->reverseAndClearJournal($journalGroupId, $description, $internalTransfer);

            $internalTransfer->delete();

            DB::commit();
            return redirect()->route('admin.internal-transfers.index')->with('success', 'Mutasi dibatalkan dan jurnal direversal.');

        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Delete Transfer Error: ' . $e->getMessage());
            return back()->with('error', 'Gagal menghapus mutasi: ' . $e->getMessage());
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
