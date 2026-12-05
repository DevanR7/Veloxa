<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use App\Models\Invoice;
use App\Models\PurchaseOrder;
use App\Models\ChartOfAccount;
use App\Traits\LogsActivity;

class Tax extends Model
{
    use HasFactory, SoftDeletes, LogsActivity; 

    protected $fillable = [
        'name',
        'rate',
        'tax_type',
        'is_withholding',
        'chart_of_account_id',
        'is_active',
    ];

    protected $casts = [
        'rate' => 'float',
        'is_active' => 'boolean',
        'is_withholding' => 'boolean',
    ];
    
    public function invoices(): BelongsToMany
    {
        return $this->belongsToMany(Invoice::class, 'invoice_tax', 'tax_id', 'invoice_id');
    }

    public function directInvoices(): HasMany
    {
        return $this->hasMany(Invoice::class, 'tax_id', 'id');
    }

    public function withholdingInvoices(): HasMany
    {
        return $this->hasMany(Invoice::class, 'withholding_tax_id', 'id');
    }

    public function purchaseOrders(): HasMany
    {
        return $this->hasMany(PurchaseOrder::class, 'tax_id', 'id');
    }

    public function withholdingPurchaseOrders(): HasMany
    {
        return $this->hasMany(PurchaseOrder::class, 'withholding_tax_id', 'id');
    }

    public function chartOfAccount(): BelongsTo
    {
        return $this->belongsTo(ChartOfAccount::class, 'chart_of_account_id', 'account_id');
    }

    /**
     * Menghitung total riwayat transaksi (Invoice & PO) yang menggunakan tarif pajak ini
     */
    public function getActivityHistoryCount(): int
    {
        $count = $this->invoices()->count()
            + $this->directInvoices()->count()
            + $this->withholdingInvoices()->count();

        if (\Illuminate\Support\Facades\Schema::hasTable('purchase_orders')) {
            $count += $this->purchaseOrders()->count() + $this->withholdingPurchaseOrders()->count();
        }

        return $count;
    }

    /**
     * Memeriksa apakah tarif pajak aman untuk dihapus permanen
     */
    public function canBeForceDeleted(): bool
    {
        return $this->getActivityHistoryCount() === 0;
    }
}
