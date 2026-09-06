<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use App\Traits\LogsActivity;
use App\Traits\Tenantable;
use App\Traits\HasDocumentNumbering;
use Illuminate\Support\Facades\Auth;

class SalesQuotation extends Model
{
    use HasFactory, SoftDeletes, LogsActivity, Tenantable, HasDocumentNumbering;

    protected $primaryKey = 'quotation_id';

    protected $fillable = [
        'branch_id', 'client_id', 'order_id', 'quotation_number', 'quotation_date', 
        'valid_until', 'subtotal', 'discount_percentage', 'discount_amount', 
        'apply_disc_fee', 'disc_fee_percent', 'disc_fee_amount', 
        'apply_rounding_discount', 'rounding_discount_amount', 
        'use_custom_dpp_factor', 'custom_dpp_factor', 
        'taxable_amount', 'dpp', 'ppn', 'total_amount', 
        'status', 'notes', 'terms_conditions', 'client_note', 'created_by'
    ];

    protected $casts = [
        'quotation_date' => 'date',
        'valid_until' => 'date',
        'subtotal' => 'decimal:2',
        'discount_percentage' => 'decimal:2',
        'discount_amount' => 'decimal:2',
        'apply_disc_fee' => 'boolean',
        'disc_fee_percent' => 'decimal:2',
        'disc_fee_amount' => 'decimal:2',
        'apply_rounding_discount' => 'boolean',
        'rounding_discount_amount' => 'decimal:2',
        'use_custom_dpp_factor' => 'boolean',
        'custom_dpp_factor' => 'decimal:4',
        'taxable_amount' => 'decimal:2',
        'dpp' => 'decimal:2',
        'ppn' => 'decimal:2',
        'total_amount' => 'decimal:2',
    ];

    protected $appends = [
        'is_cancelled'
    ];

    public function getIsCancelledAttribute(): bool
    {
        return $this->status === 'cancelled' || str_contains($this->quotation_number, '-CANC') || str_contains($this->quotation_number, '-VOID');
    }

    public function cancellationLog()
    {
        return $this->hasOne(DocumentCancellationLog::class, 'document_id')
            ->where('document_type', self::class);
    }

    public function appendSystemLog(string $logMessage): void
    {
        // Safe no-op / log support if called
    }

    public function order(): BelongsTo
    {
        return $this->belongsTo(ClientOrder::class, 'order_id', 'order_id');
    }

    public function branch(): BelongsTo
    {
        return $this->belongsTo(Branch::class, 'branch_id');
    }

    public function client(): BelongsTo
    {
        return $this->belongsTo(Client::class, 'client_id');
    }

    public function items(): HasMany
    {
        return $this->hasMany(SalesQuotationItem::class, 'quotation_id');
    }

    public function logs(): HasMany
    {
        return $this->hasMany(SalesQuotationLog::class, 'quotation_id')->orderBy('created_at', 'asc');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by', 'user_id');
    }

    public static function generateQuotationNumber($date = null, $branchId = null): string
    {
        $d = $date ? \Carbon\Carbon::parse($date) : now();
        $year = $d->format('Y');
        $month = $d->format('m');
        
        $prefix = \App\Models\Setting::getValue('prefix_sq', 'SQ');

        return self::generateStandardNumber(
            $d,
            'SQ',
            'sales_quotations',
            'quotation_number',
            'sales_quotations',
            $branchId,
            $prefix
        );
    }
}
