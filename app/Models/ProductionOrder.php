<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use App\Traits\HasDocumentNumbering;

class ProductionOrder extends Model
{
    use HasFactory, SoftDeletes, HasDocumentNumbering;

    protected $guarded = ['id'];

    protected $casts = [
        'start_date' => 'date',
        'completion_date' => 'date',
    ];

    public function billOfMaterial()
    {
        return $this->belongsTo(BillOfMaterial::class, 'bill_of_material_id');
    }

    public function product()
    {
        return $this->belongsTo(Product::class, 'product_id', 'product_id');
    }

    public function branch()
    {
        return $this->belongsTo(Branch::class, 'branch_id');
    }

    public function items()
    {
        return $this->hasMany(ProductionOrderItem::class);
    }

    public function createdBy()
    {
        return $this->belongsTo(User::class, 'created_by', 'user_id');
    }

    public function approvedBy()
    {
        return $this->belongsTo(User::class, 'approved_by', 'user_id');
    }

    public function approvals()
    {
        return $this->morphMany(Approval::class, 'approvable')->orderBy('created_at', 'desc');
    }

    public static function generateNumber($date = null, $branchId = null): string
    {
        $d = $date ? \Carbon\Carbon::parse($date) : now();
        $user = \Illuminate\Support\Facades\Auth::user();
        
        if (!$branchId && $user && $user->branch_id) {
            $branchId = $user->branch_id;
        }

        $prefix = strtoupper(\App\Models\Setting::getValue('prefix_mpo', 'MPO'));

        return self::generateStandardNumber(
            $d,
            $prefix,
            'production_orders',
            'po_number',
            'production_orders',
            $branchId
        );
    }
}
