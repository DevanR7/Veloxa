<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use App\Traits\LogsActivity;

class Supplier extends Model
{
    use SoftDeletes, HasFactory, LogsActivity;
    
    protected $primaryKey = 'supplier_id';

    protected $fillable = [
        'supplier_name',     
        'supplier_code',
        'person_in_charge', 
        'phone_numbers',
        'address',
        'npwp',
        'bank_name',
        'account_number',
    ];

    protected $casts = [
        'phone_numbers' => 'array',
    ];

    protected $appends = [
        'balance',
        'pending_balance',
        'wa_link',
        'name',
    ];

    // --- RELASI (TETAP) ---

    /**
     * Produk-produk yang supplier ini adalah pemasok utamanya (via FK supplier_id di tabel products).
     */
    public function products(): HasMany
    {
        return $this->hasMany(Product::class, 'supplier_id', 'supplier_id');
    }

    /**
     * Semua produk yang terdaftar di katalog supplier ini (many-to-many via product_suppliers).
     */
    public function catalogProducts(): BelongsToMany
    {
        return $this->belongsToMany(Product::class, 'product_suppliers', 'supplier_id', 'product_id')
                    ->withPivot([
                        'id', 'is_primary', 'is_taxable', 'is_active',
                        'supplier_product_code', 'supplier_product_name',
                        'purchase_price', 'minimum_order_qty', 'lead_time_days', 'notes',
                    ])
                    ->withTimestamps()
                    ->orderByPivot('is_primary', 'desc');
    }

    public function purchaseOrders(): HasMany
    {
        return $this->hasMany(PurchaseOrder::class, 'supplier_id', 'supplier_id');
    }

    public function bulkPurchasePayments(): HasMany
    {
        return $this->hasMany(BulkPurchasePayment::class, 'supplier_id', 'supplier_id');
    }

    public function ledgers(): HasMany
    {
        return $this->hasMany(SupplierLedger::class, 'supplier_id', 'supplier_id');
    }


    public function getBalanceAttribute(): float
    {
        // Pastikan logic ini sesuai dengan data ledger Anda
        return $this->ledgers()->where('status', 'available')->sum('amount');
    }

    public function getPendingBalanceAttribute(): float
    {
        return $this->ledgers()
                    ->where('status', 'pending')
                    ->where('type', 'credit')
                    ->sum('amount');
    }

    public function getWaLinkAttribute()
    {
        if (empty($this->phone_numbers) || empty($this->phone_numbers[0])) return null;
        // Ubah 08xx jadi 628xx dan hapus karakter non-angka
        $number = preg_replace('/^0/', '62', preg_replace('/[^0-9]/', '', $this->phone_numbers[0]));
        return "https://wa.me/{$number}";
    }

    public function getNameAttribute()
    {
        return $this->supplier_name;
    }
}
