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
        'slug',
        'category_id',
        'brand_id', 
        'supplier_id',
        'unit_id',
        'description',
        'image_path',
        'is_active',
        'is_published_web',
        'is_featured',
        'rating_avg',
        'rating_count',
        'reorder_point',
        'weight_gram',
        'length_cm',
        'width_cm',
        'height_cm',
    ];

    protected $casts = [
        'deleted_at' => 'datetime',
        'is_active' => 'boolean',
        'is_published_web' => 'boolean',
        'is_featured' => 'boolean',
        'rating_avg' => 'float',
        'rating_count' => 'integer',
        'reorder_point' => 'decimal:2',
        'weight_gram' => 'integer',
        'length_cm' => 'float',
        'width_cm' => 'float',
        'height_cm' => 'float',
    ];

    protected static function booted(): void
    {
        static::saved(function () {
            \Illuminate\Support\Facades\Cache::forget('active_products_list_simple');
            \Illuminate\Support\Facades\Cache::forget('active_products_with_trashed_list_simple');
        });
        static::deleted(function () {
            \Illuminate\Support\Facades\Cache::forget('active_products_list_simple');
            \Illuminate\Support\Facades\Cache::forget('active_products_with_trashed_list_simple');
        });
    }

    public function images(): HasMany
    {
        return $this->hasMany(ProductImage::class, 'product_id', 'product_id')->orderBy('sort_order')->orderBy('id');
    }

    public function primaryImage()
    {
        return $this->hasOne(ProductImage::class, 'product_id', 'product_id')->where('is_primary', true);
    }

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
            $client = \App\Models\Client::find(session('active_client_id'));
            
            // Klien harus memiliki branch_id, jika tidak ada, kembalikan null (stok kosong)
            if (!$client || !$client->branch_id) {
                return null; 
            }

            $branch = $client->branch;
            $sourceBranchId = $branch ? ($branch->inventory_source_branch_id ?? $branch->id) : $client->branch_id;

            return $this->stocks()->where('branch_id', $sourceBranchId)->first();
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

    public function reviews()
    {
        return $this->hasMany(ProductReview::class, 'product_id', 'product_id');
    }

    public function scopeFilter($query, array $filters)
    {
        $status = $filters['status'] ?? 'active';
        if ($status === 'trash') {
            $query->onlyTrashed();
        } elseif ($status === 'inactive') {
            $query->where('products.is_active', false);
        } else {
            $query->where('products.is_active', true);
        }

        if (!empty($filters['search'])) {
            $search = $filters['search'];
            $query->where(function ($q) use ($search) {
                $q->where('products.product_name', 'like', "%{$search}%")
                  ->orWhere('products.product_code', 'like', "%{$search}%");
            });
        }

        if (!empty($filters['category_id'])) {
            $query->where('products.category_id', $filters['category_id']);
        }

        if (!empty($filters['brand_id'])) {
            $query->where('products.brand_id', $filters['brand_id']);
        }

        if (!empty($filters['unit_id'])) {
            $query->where('products.unit_id', $filters['unit_id']);
        }

        if (!empty($filters['supplier_id'])) {
            $supplierId = $filters['supplier_id'];
            $query->where(function ($q) use ($supplierId) {
                $q->where('products.supplier_id', $supplierId)
                  ->orWhereHas('suppliers', function ($s) use ($supplierId) {
                      $s->where('suppliers.supplier_id', $supplierId);
                  });
            });
        }

        if (!empty($filters['stock_status'])) {
            $query->stockStatus($filters['stock_status']);
        }

        $sort = $filters['sort'] ?? 'name_asc';
        $query->applySorting($sort);

        return $query;
    }

    public function scopeStockStatus($query, $stockStatus)
    {
        switch ($stockStatus) {
            case 'in_stock':
                return $query->whereHas('stocks', fn($s) => $s->where('stock_quantity', '>', 0));
            case 'low_stock':
                return $query->whereHas('stocks', fn($s) => $s->whereColumn('stock_quantity', '<=', 'products.reorder_point')->where('stock_quantity', '>', 0));
            case 'out_of_stock':
                return $query->whereHas('stocks', fn($s) => $s->where('stock_quantity', '<=', 0));
            default:
                return $query;
        }
    }

    public function scopeApplySorting($query, $sort)
    {
        switch ($sort) {
            case 'name_desc':
            case 'Z-A':
                return $query->orderBy('products.product_name', 'desc');
            case 'code_asc':
                return $query->orderBy('products.product_code', 'asc');
            case 'code_desc':
                return $query->orderBy('products.product_code', 'desc');
            case 'price_asc':
                return $query->select('products.*')
                    ->leftJoin('product_stocks', 'products.product_id', '=', 'product_stocks.product_id')
                    ->orderBy('product_stocks.selling_price', 'asc');
            case 'price_desc':
                return $query->select('products.*')
                    ->leftJoin('product_stocks', 'products.product_id', '=', 'product_stocks.product_id')
                    ->orderBy('product_stocks.selling_price', 'desc');
            case 'stock_asc':
                return $query->select('products.*')
                    ->leftJoin('product_stocks', 'products.product_id', '=', 'product_stocks.product_id')
                    ->orderBy('product_stocks.stock_quantity', 'asc');
            case 'stock_desc':
                return $query->select('products.*')
                    ->leftJoin('product_stocks', 'products.product_id', '=', 'product_stocks.product_id')
                    ->orderBy('product_stocks.stock_quantity', 'desc');
            case 'terbaru':
            case 'created_desc':
                return $query->orderBy('products.product_id', 'desc');
            case 'terlama':
            case 'created_asc':
                return $query->orderBy('products.product_id', 'asc');
            case 'name_asc':
            case 'A-Z':
            default:
                return $query->orderBy('products.product_name', 'asc');
        }
    }
}

