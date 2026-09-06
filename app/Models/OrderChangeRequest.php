<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use App\Models\ClientOrder;
use App\Models\Client;
use App\Models\User;
use App\Models\OrderChangeRequestItem;
use App\Traits\HasDocumentNumbering;
use App\Traits\Tenantable;
use App\Traits\LogsActivity;

class OrderChangeRequest extends Model
{
    use HasFactory, HasDocumentNumbering, Tenantable, LogsActivity;
    protected $primaryKey = 'request_id';

    protected $fillable = [
        'branch_id',
        'request_number',
        'order_id',
        'client_id',
        'request_type',
        'status',
        'client_notes',
        'admin_notes',
        'admin_reconciled_data',
        'reconciled_subtotal',
        'reconciled_discount_percentage',
        'reconciled_discount_amount',
        'reconciled_total',
        'reconciled_at',
        'negotiation_round',
        'processed_by_user_id',
        'processed_at',
    ];

    protected $casts = [
        'processed_at' => 'datetime',
        'reconciled_at' => 'datetime',
        'admin_reconciled_data' => 'array',
        'reconciled_subtotal' => 'decimal:2',
        'reconciled_discount_percentage' => 'decimal:2',
        'reconciled_discount_amount' => 'decimal:2',
        'reconciled_total' => 'decimal:2',
    ];

    public function order(): BelongsTo
    {
        return $this->belongsTo(ClientOrder::class, 'order_id', 'order_id');
    }

    public function clientOrder(): BelongsTo
    {
        return $this->belongsTo(ClientOrder::class, 'order_id', 'order_id');
    }

    public function client(): BelongsTo
    {
        return $this->belongsTo(Client::class, 'client_id', 'client_id');
    }

    public function processor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'processed_by_user_id', 'user_id');
    }

    public function items(): HasMany
    {
        return $this->hasMany(OrderChangeRequestItem::class, 'order_change_request_id', 'request_id');
    }

    public static function generateRequestNumber($date = null, $branchId = null): string
    {
        $d = $date ? \Carbon\Carbon::parse($date) : now();
        $user = \Illuminate\Support\Facades\Auth::user();
        
        if (!$branchId && $user && $user->branch_id) {
            $branchId = $user->branch_id;
        }
        
        $prefix = strtoupper(\App\Models\Setting::getValue('prefix_ocr', 'OCR'));
        
        return self::generateStandardNumber(
            $d,
            $prefix,
            'order_change_requests',
            'request_number',
            'order_change_requests',
            $branchId
        );
    }
}
