<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use App\Models\ChartOfAccount;
use App\Traits\LogsActivity;
use App\Traits\Tenantable;
use App\Traits\HasDocumentNumbering; // Import Trait

class Loan extends Model
{
    // Tambahkan HasDocumentNumbering
    use HasFactory, LogsActivity, Tenantable, HasDocumentNumbering; 
    
    protected $primaryKey = 'loan_id';

    protected $fillable = [
        'branch_id',
        'loan_number', // Masukkan ke fillable
        'lender_name',
        'reference_number',
        'description',
        'loan_date',
        'principal_amount',
        'remaining_balance',
        'status',
        'user_id',
        'loan_account_id',
        'cash_bank_account_id', 
    ];

    protected $casts = [
        'loan_date' => 'date',
        'principal_amount' => 'float',
        'remaining_balance' => 'float',
    ];

    public function user(): BelongsTo { return $this->belongsTo(User::class, 'user_id', 'user_id'); }
    public function payments(): HasMany { return $this->hasMany(LoanPayment::class, 'loan_id', 'loan_id')->latest('payment_date'); }
    public function loanAccount(): BelongsTo { return $this->belongsTo(ChartOfAccount::class, 'loan_account_id', 'account_id'); }
    public function cashBankAccount(): BelongsTo { return $this->belongsTo(ChartOfAccount::class, 'cash_bank_account_id', 'account_id'); }
    public function branch(): BelongsTo { return $this->belongsTo(Branch::class, 'branch_id'); }

    // Relasi ke tabel log pembatalan
    public function cancellationLog()
    {
        return $this->morphOne(\App\Models\DocumentCancellationLog::class, 'document');
    }

    // Fungsi Generate Nomor Dokumen Berdasarkan Tanggal Input
    public static function generateNumber($date = null): string
    {
        // Amankan parsing tanggal. Jika input gagal dibaca, kembalikan ke now() agar sistem tidak error.
        try {
            $parsedDate = $date ? \Carbon\Carbon::parse($date) : now();
        } catch (\Exception $e) {
            $parsedDate = now();
        }

        $year = $parsedDate->format('Y');
        $month = $parsedDate->format('m');
        
        $user = auth()->user();
        $branchCode = ($user && $user->branch) ? strtoupper($user->branch->code) : 'HQ';
        $branchId = $user ? $user->branch_id : null;

        $prefix = "LOAN";
        
        return self::generateGaplessNumber(
            $parsedDate, 
            $prefix, 
            'loans', 
            'loan_number',
            function($sequence) use ($prefix, $branchCode, $year, $month) {
                // Membentuk format: LOAN/HQ/2025/05/0001
                $sequencePadded = str_pad($sequence, 4, '0', STR_PAD_LEFT);
                return "{$prefix}/{$branchCode}/{$year}/{$month}/{$sequencePadded}";
            },
            $branchId, 
            'LOAN'
        );
    }
}