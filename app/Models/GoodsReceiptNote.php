<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use App\Traits\LogsActivity;
use App\Traits\Tenantable;
use App\Traits\HasDocumentNumbering;
use Illuminate\Support\Facades\Auth;

class GoodsReceiptNote extends Model
{
    use HasFactory, SoftDeletes, LogsActivity, Tenantable, HasDocumentNumbering;

    protected $primaryKey = 'grn_id';

    protected $fillable = [
        'branch_id', 'supplier_id', 'purchase_order_id', 'grn_number', 
        'receipt_date', 'reference_number', 'status', 'notes', 
        'received_by', 'created_by'
    ];

    protected $casts = [
        'receipt_date' => 'date',
    ];

    protected $appends = [
        'is_cancelled'
    ];

    public function getIsCancelledAttribute(): bool
    {
        return str_contains($this->grn_number, '-CANC');
    }

    public function branch(): BelongsTo
    {
        return $this->belongsTo(Branch::class, 'branch_id');
    }

    public function supplier(): BelongsTo
    {
        return $this->belongsTo(Supplier::class, 'supplier_id');
    }

    public function purchaseOrder(): BelongsTo
    {
        return $this->belongsTo(PurchaseOrder::class, 'purchase_order_id', 'po_id');
    }

    public function items(): HasMany
    {
        return $this->hasMany(GoodsReceiptNoteItem::class, 'grn_id');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by', 'user_id');
    }

    public static function generateGrnNumber($date = null, $branchId = null): string
    {
        $d = $date ? \Carbon\Carbon::parse($date) : now();
        $year = $d->format('Y');
        $month = $d->format('m');
        
        
        
        $targetBranch = null;
        if ($branchId) {
            $targetBranch = \App\Models\Branch::find($branchId);
        }
        if (!$targetBranch) {
            $user = Auth::user();
            if ($user && $user->branch) {
                $targetBranch = $user->branch;
                $branchId = $user->branch_id;
            }
        }
        
        

        $prefix = \App\Models\Setting::getValue('prefix_grn', 'GRN');

        return self::generateStandardNumber(
            $d,
            'GRN',
            'goods_receipt_notes',
            'grn_number',
            'goods_receipt_notes',
            $branchId,
            $prefix
        );
    }
}
