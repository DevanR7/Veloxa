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

   public static function generateNumber($date = null)
    {
        $date = $date ? \Carbon\Carbon::parse($date) : now();
        $year = $date->format('Y');
        $month = $date->format('m');
        $user = \Illuminate\Support\Facades\Auth::user();
        $branchCode = ($user && $user->branch) ? strtoupper($user->branch->code) : 'HQ';
        $branchId = $user ? $user->branch_id : null;

        $prefix = "SO";
        return self::generateGaplessNumber(
            $date,
            $prefix,
            'stock_opnames',
            'opname_number',
            function($sequence) use ($prefix, $branchCode, $year, $month) {
                $sequencePadded = str_pad($sequence, 4, '0', STR_PAD_LEFT);
                return "{$prefix}/{$branchCode}/{$year}/{$month}/{$sequencePadded}";
            },
            $branchId,
            'SO'
        );
    }

    public function branch()
    {
        return $this->belongsTo(Branch::class, 'branch_id');
    }
}
