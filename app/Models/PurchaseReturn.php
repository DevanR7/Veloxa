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
    use HasFactory, LogsActivity, Tenantable;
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
    ];

    protected $casts = [
        'return_date' => 'date',
    ];

    public static function generateReturnNumber(): string
    {
        $year = now()->format('Y');
        $month = now()->format('m');

        // --- MULTI-BRANCH LOGIC ---
        $user = \Illuminate\Support\Facades\Auth::user();
        $branchId = $user ? $user->branch_id : null;
        $branchCode = ($user && $user->branch) ? strtoupper($user->branch->code) : 'HQ';

        return DB::transaction(function() use ($year, $month, $branchId, $branchCode) {
            
            // Baca langsung dari tabel aslinya
            $lastRecord = DB::table('purchase_returns')
                ->where('branch_id', $branchId)
                ->whereYear('return_date', $year)
                ->whereMonth('return_date', $month)
                ->orderBy('return_id', 'desc')
                ->lockForUpdate()
                ->first();

            $nextSequence = 1;
            
            if ($lastRecord && $lastRecord->return_number) {
                // Contoh: PR/HQ/2026/03/0001
                $parts = explode('/', $lastRecord->return_number);
                $lastSeq = (int) end($parts); 
                $nextSequence = $lastSeq + 1;
            }

            $sequencePadded = str_pad($nextSequence, 4, '0', STR_PAD_LEFT);
            
            return "PR/{$branchCode}/{$year}/{$month}/{$sequencePadded}";
        });
    }

    public function purchaseOrder(): BelongsTo
    {
        return $this->belongsTo(PurchaseClientOrder::class, 'purchase_order_id', 'po_id');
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