<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use App\Models\ChartOfAccount;
use App\Models\Depreciation;
use App\Traits\LogsActivity;
use App\Traits\Tenantable; // Tambahkan Trait ini
use App\Traits\HasDocumentNumbering;

class FixedAsset extends Model
{
    use HasFactory, LogsActivity, Tenantable, HasDocumentNumbering; // Aktifkan Tenantable & DocumentNumbering

    protected $primaryKey = 'asset_id';

    protected $fillable = [
        'branch_id', // Tambahkan ke Fillable
        'asset_number',
        'asset_name',
        'description',
        'purchase_date',
        'placed_in_service_date',
        'purchase_cost',
        'status',
        'disposal_date',
        'disposal_price',
        'disposal_notes',
        'user_id',
        'fixed_asset_account_id',
        'cash_bank_account_id',
        'accumulated_depreciation_account_id',
        'depreciation_expense_account_id',
        'depreciation_method',
        'useful_life_months',
        'salvage_value',
        'current_book_value',
        'is_migrated',
        'accumulated_depreciation_at_migration',
    ];

    protected $casts = [
        'purchase_date' => 'date',
        'placed_in_service_date' => 'date',
        'purchase_cost' => 'float',
        'salvage_value' => 'float',
        'current_book_value' => 'float', 
        'useful_life_months' => 'integer', 
        'is_migrated' => 'boolean',
        'accumulated_depreciation_at_migration' => 'float',
    ];

    protected static function booted()
    {
        static::creating(function ($asset) {
            if ($asset->is_migrated) {
                $asset->current_book_value = max(0, $asset->purchase_cost - $asset->accumulated_depreciation_at_migration);
            } else {
                $asset->current_book_value = $asset->purchase_cost;
            }
        });
    }

    public function branch(): BelongsTo
    {
        return $this->belongsTo(Branch::class, 'branch_id');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id', 'user_id');
    }

    public function assetAccount(): BelongsTo
    {
        return $this->belongsTo(ChartOfAccount::class, 'fixed_asset_account_id', 'account_id');
    }

    public function cashBankAccount(): BelongsTo
    {
        return $this->belongsTo(ChartOfAccount::class, 'cash_bank_account_id', 'account_id');
    }

    public function accumulatedDepreciationAccount(): BelongsTo
    {
        return $this->belongsTo(ChartOfAccount::class, 'accumulated_depreciation_account_id', 'account_id');
    }

    public function depreciationExpenseAccount(): BelongsTo
    {
        return $this->belongsTo(ChartOfAccount::class, 'depreciation_expense_account_id', 'account_id');
    }

    public function depreciations(): HasMany
    {
        return $this->hasMany(Depreciation::class, 'fixed_asset_id', 'asset_id');
    }

    public static function generateNumber($date = null, $branchId = null): string
    {
        $d = $date ? \Carbon\Carbon::parse($date) : now();
        $user = \Illuminate\Support\Facades\Auth::user();
        
        if (!$branchId && $user && $user->branch_id) {
            $branchId = $user->branch_id;
        }

        $prefix = strtoupper(\App\Models\Setting::getValue('prefix_fa', 'FA'));

        return self::generateStandardNumber(
            $d,
            $prefix,
            'fixed_assets',
            'asset_number',
            'fixed_assets',
            $branchId
        );
    }
}
