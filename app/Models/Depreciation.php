<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use App\Traits\Tenantable; // Tambahkan Trait ini

class Depreciation extends Model
{
    use HasFactory, Tenantable; // Aktifkan Tenantable agar Jurnal Penyusutan otomatis ter-filter cabang

    protected $primaryKey = 'depreciation_id';

    protected $fillable = [
        'branch_id', // Tambahkan ke Fillable
        'fixed_asset_id',
        'depreciation_date',
        'amount',
        'journal_group_id',
    ];

    protected $casts = [
        'depreciation_date' => 'date',
        'amount' => 'float',
    ];

    public function branch(): BelongsTo
    {
        return $this->belongsTo(Branch::class, 'branch_id');
    }

    public function fixedAsset(): BelongsTo
    {
        return $this->belongsTo(FixedAsset::class, 'fixed_asset_id', 'asset_id');
    }
}
