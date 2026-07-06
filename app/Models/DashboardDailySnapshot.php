<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class DashboardDailySnapshot extends Model
{
    use HasFactory;

    protected $fillable = [
        'snapshot_date',
        'branch_id',
        'revenue',
        'expense',
        'cogs',
        'ar_outstanding',
        'ap_outstanding',
        'cash_balance',
        'stock_value',
    ];

    protected $casts = [
        'snapshot_date' => 'date',
        'revenue' => 'decimal:2',
        'expense' => 'decimal:2',
        'cogs' => 'decimal:2',
        'ar_outstanding' => 'decimal:2',
        'ap_outstanding' => 'decimal:2',
        'cash_balance' => 'decimal:2',
        'stock_value' => 'decimal:2',
    ];

    public function branch()
    {
        return $this->belongsTo(Branch::class, 'branch_id', 'branch_id');
    }
}
