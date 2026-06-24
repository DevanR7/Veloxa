<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\DB;
use App\Models\PurchaseOrder;
use App\Models\Supplier;
use App\Models\User;
use App\Models\PurchaseReturnItem;
use App\Traits\LogsActivity;
use App\Traits\Tenantable;

class PurchaseReturn extends Model
{
    use HasFactory, LogsActivity, Tenantable, \App\Traits\HasDocumentNumbering;
    protected $primaryKey = 'return_id';

    protected $fillable = [
        'branch_id',
        'return_number',
        'supplier_id',
        'purchase_order_id',
        'user_id',
        'return_date',
        'return_handling_type',
        'notes',
        'total_amount',
        'status',
    ];

    protected $casts = [
        'return_date' => 'date',
    ];

    public static function generateReturnNumber($date = null): string
    {
        $date = $date ? \Carbon\Carbon::parse($date) : now();
        $year = $date->format('Y');
        $month = $date->format('m');

        // --- MULTI-BRANCH LOGIC ---
        $user = \Illuminate\Support\Facades\Auth::user();
        $branchCode = ($user && $user->branch) ? strtoupper($user->branch->code) : 'HQ';
        $branchId = $user ? $user->branch_id : null;

        $prefix = "PR";
        
        return self::generateGaplessNumber(
            $date,
            $prefix,
            'purchase_returns',
            'return_number',
            function($sequence) use ($prefix, $branchCode, $year, $month) {
                $sequencePadded = str_pad($sequence, 4, '0', STR_PAD_LEFT);
                return "{$prefix}/{$branchCode}/{$year}/{$month}/{$sequencePadded}";
            },
            $branchId,
            'PR'
        );
    }

    public function purchaseOrder(): BelongsTo
    {
        return $this->belongsTo(PurchaseOrder::class, 'purchase_order_id', 'po_id');
    }

    public function supplier(): BelongsTo
    {
        return $this->belongsTo(Supplier::class, 'supplier_id', 'supplier_id');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id', 'user_id');
    }

    public function items(): HasMany
    {
        return $this->hasMany(PurchaseReturnItem::class, 'return_id', 'return_id');
    }

    public function branch(): BelongsTo
    {
        return $this->belongsTo(Branch::class, 'branch_id');
    }
}
