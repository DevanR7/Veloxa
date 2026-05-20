<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use App\Traits\LogsActivity;
use App\Traits\Tenantable;

class StockOpname extends Model
{
    use HasFactory, LogsActivity, Tenantable;
    protected $primaryKey = 'opname_id';
    protected $fillable = [
        'branch_id', 
        'opname_number', 'opname_date', 'notes', 'user_id', 'status', 'total_adjustment_value'];
    protected $casts = ['opname_date' => 'date', 'total_adjustment_value' => 'float'];

    public function items() 
    {
        return $this->hasMany(StockOpnameItem::class, 'opname_id', 'opname_id');
    }
    
    public function user() 
    {
        return $this->belongsTo(User::class, 'user_id', 'user_id');
    }

   public static function generateNumber()
    {
        $ym = now()->format('Ym');
        
        $user = \Illuminate\Support\Facades\Auth::user();
        $branchId = $user ? $user->branch_id : null;
        $branchCode = ($user && $user->branch) ? strtoupper($user->branch->code) : 'HQ';

        return DB::transaction(function() use ($ym, $branchId, $branchCode) {
        
            $last = DB::table('stock_opnames')
                ->when($branchId, function ($query) use ($branchId) {
                    return $query->where('branch_id', $branchId);
                })
                ->where('opname_number', 'like', "SO-{$branchCode}-{$ym}-%")
                ->orderBy('opname_id', 'desc')
                ->lockForUpdate()
                ->first();

            $seq = $last ? intval(substr($last->opname_number, -3)) + 1 : 1;

            return "SO-{$branchCode}-{$ym}-" . str_pad($seq, 3, '0', STR_PAD_LEFT);
        });
    }

    public function branch(): BelongsTo
    {
        return $this->belongsTo(Branch::class, 'branch_id');
    }
}