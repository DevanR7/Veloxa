<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use App\Models\Unit;
use App\Models\Supplier;
use App\Models\Category;
use App\Models\Brand;
use App\Traits\LogsActivity;

class Product extends Model
{
    use HasFactory, SoftDeletes, LogsActivity;
    protected $primaryKey = 'product_id';

    protected $fillable = [
        'product_code',
        'product_name',
        'category_id',
        'brand_id', 
        'supplier_id',
        'unit_id',
        'description',
        'image_path',
        'is_active',
        'reorder_point'
    ];

    protected $casts = [
        'deleted_at' => 'datetime',
        'is_active' => 'boolean',
        'reorder_point' => 'decimal:2',
    ];

    public function category(): BelongsTo
    {   
        return $this->belongsTo(Category::class, 'category_id', 'category_id');
    }

    public function brand(): BelongsTo
    {
        return $this->belongsTo(Brand::class, 'brand_id', 'brand_id');
    }

    public function supplier(): BelongsTo
    {
        return $this->belongsTo(Supplier::class, 'supplier_id', 'supplier_id');
    }

    /**
     * Semua supplier yang terdaftar untuk produk ini (many-to-many via product_suppliers).
     */
    public function suppliers(): BelongsToMany
    {
        return $this->belongsToMany(Supplier::class, 'product_suppliers', 'product_id', 'supplier_id')
                    ->withPivot([
                        'id', 'is_primary', 'is_taxable', 'is_active',
                        'supplier_product_code', 'supplier_product_name',
                        'purchase_price', 'minimum_order_qty', 'lead_time_days', 'notes',
                    ])
                    ->withTimestamps()
                    ->orderByPivot('is_primary', 'desc');
    }

    /**
     * Akses langsung ke record ProductSupplier (untuk CRUD detail).
     */
    public function supplierLinks(): HasMany
    {
        return $this->hasMany(ProductSupplier::class, 'product_id', 'product_id');
    }

    public function unit(): BelongsTo
    {
        return $this->belongsTo(Unit::class, 'unit_id', 'unit_id');
    }

    public function stockOpnameItems()
    {
        return $this->hasMany(StockOpnameItem::class, 'product_id', 'product_id');
    }

    public function invoiceItems()
    {
        return $this->hasMany(InvoiceItem::class, 'product_id', 'product_id');
    }

    public function stocks()
    {
        return $this->hasMany(ProductStock::class, 'product_id');
    }

    public function getCurrentStockRecord()
    {
        if (\Illuminate\Support\Facades\Auth::guard('web')->check()) {
            $user = \Illuminate\Support\Facades\Auth::guard('web')->user();
            if ($user->isGlobal()) {
                return $this->stocks()->first(); 
            }
            $branch = $user->branch;
            $sourceBranchId = $branch->inventory_source_branch_id ?? $branch->id;
            return $this->stocks()->where('branch_id', $sourceBranchId)->first();
        }

        if (\Illuminate\Support\Facades\Auth::guard('client')->check()) {
            $hqBranch = \App\Models\Branch::where('is_hq', true)->first();
            if ($hqBranch) {
                return $this->stocks()->where('branch_id', $hqBranch->id)->first();
            }
            return $this->stocks()->first();
        }

        return $this->stocks()->first();
    }

    public function getStockQuantityAttribute()
    {
        $stock = $this->getCurrentStockRecord();
        return $stock ? $stock->stock_quantity : 0;
    }

    public function getSellingPriceAttribute()
    {
        $stock = $this->getCurrentStockRecord();
        return $stock ? $stock->selling_price : 0;
    }

    public function getPurchasePriceAttribute()
    {
        $stock = $this->getCurrentStockRecord();
        return $stock ? $stock->purchase_price : 0;
    }

    public function getAverageCostAttribute()
    {
        $stock = $this->getCurrentStockRecord();
        return $stock ? $stock->average_cost : 0;
    }
}
