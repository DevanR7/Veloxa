<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use App\Traits\LogsActivity;
use App\Traits\Tenantable;

class StockOpname extends Model
{
    use HasFactory, LogsActivity, Tenantable, \App\Traits\HasDocumentNumbering;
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

    public static function generateNumber($date = null, $branchId = null): string
    {
        $d = $date ? \Carbon\Carbon::parse($date) : now();
        $user = \Illuminate\Support\Facades\Auth::user();
        
        if (!$branchId && $user && $user->branch_id) {
            $branchId = $user->branch_id;
        }

        $prefix = strtoupper(\App\Models\Setting::getValue('prefix_sop', 'SOP'));

        return self::generateStandardNumber(
            $d,
            $prefix,
            'stock_opnames',
            'opname_number',
            'stock_opnames',
            $branchId
        );
    }

    public static function generateDraftNumber(): string
    {
        return 'DRAFT-SOP-' . now()->timestamp . '-' . mt_rand(1000, 9999);
    }

    public function cancellationLog(): \Illuminate\Database\Eloquent\Relations\MorphOne
    {
        return $this->morphOne(\App\Models\DocumentCancellationLog::class, 'document');
    }

    public function branch()
    {
        return $this->belongsTo(Branch::class, 'branch_id');
    }
}
