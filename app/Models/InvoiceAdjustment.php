<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphOne;
use App\Models\Invoice;
use App\Models\User;
use App\Models\ClientLedger;
use App\Traits\LogsActivity;
use App\Traits\HasDocumentNumbering;

class InvoiceAdjustment extends Model
{
    use HasFactory, SoftDeletes, LogsActivity, HasDocumentNumbering;
    protected $primaryKey = 'adjustment_id';

    protected $fillable = [
        'invoice_id',
        'user_id',
        'adjustment_date',
        'type',
        'currency_code',
        'amount',
        'exchange_rate',
        'is_calculation_adjustment',
        'reason',
        'details',
    ];

    protected $casts = [
        'adjustment_date' => 'date',
        'amount' => 'decimal:2',
        'exchange_rate' => 'decimal:6',
        'is_calculation_adjustment' => 'boolean',
        'details' => 'array',
    ];

    public function invoice(): BelongsTo
    {
        return $this->belongsTo(Invoice::class, 'invoice_id', 'invoice_id');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id', 'user_id');
    }

    public function ledgerEntry(): MorphOne
    {
        return $this->morphOne(ClientLedger::class, 'reference');
    }

    public static function generateNumber($date = null, $branchId = null): string
    {
        $d = $date ? \Carbon\Carbon::parse($date) : now();
        $user = \Illuminate\Support\Facades\Auth::user();
        
        if (!$branchId && $user && $user->branch_id) {
            $branchId = $user->branch_id;
        }

        $prefix = strtoupper(\App\Models\Setting::getValue('prefix_iadj', 'IADJ'));

        return self::generateStandardNumber(
            $d,
            $prefix,
            'invoice_adjustments',
            'adjustment_number',
            'invoice_adjustments',
            $branchId
        );
    }
}
