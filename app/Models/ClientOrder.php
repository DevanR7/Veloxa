<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\DB;
use App\Models\User;
use App\Models\Client;
use App\Models\ClientOrderItem;
use App\Models\OrderChangeRequest;
use App\Models\Invoice;
use App\Traits\LogsActivity;
use App\Traits\Tenantable;
use App\Models\Setting; 

class ClientOrder extends Model
{
    use HasFactory, SoftDeletes, LogsActivity, Tenantable, \App\Traits\HasDocumentNumbering;
    
    protected $table = 'orders';
    protected $primaryKey = 'order_id';

    protected $fillable = [
        'branch_id', 
        'client_id',        
        'order_number',     
        'employee_id_sales',    
        'serving_employee_id',
        'primary_commission_percentage',
        'serving_commission_percentage',
        'invoice_id',       
        'order_date',
        'due_date',
        'subtotal',
        'discount_percentage',
        'discount_amount',
        'apply_disc_fee',
        'disc_fee_percent',
        'disc_fee_amount',
        'apply_rounding_discount',
        'rounding_discount_amount',
        'use_custom_dpp_factor',
        'custom_dpp_factor',
        'taxable_amount',
        'dpp',
        'ppn',
        'total_amount',
        'status',
        'order_source',
        'notes',          
        'system_notes',
        'original_items_snapshot',
        'shipping_provider_id',
        'shipping_cost',
        'shipping_courier_code',
        'shipping_courier_service',
    ];

    protected $casts = [
        'order_date' => 'date',
        'due_date' => 'date',
        'total_amount' => 'float',
        'original_items_snapshot' => 'array',
        'primary_commission_percentage' => 'float',
        'serving_commission_percentage' => 'float',
        'shipping_cost' => 'float',
    ];

    public function servingSalesperson(): BelongsTo
    {
        return $this->belongsTo(Employee::class, 'serving_employee_id');
    }

    public function appendSystemLog(string $logMessage): void
    {
        $existing = trim($this->system_notes ?? '');
        $entry = str_starts_with($logMessage, '[Sistem:') ? $logMessage : "[Sistem: {$logMessage}]";
        $this->system_notes = $existing !== '' ? $existing . "\n" . $entry : $entry;
    }

    protected static function booted()
    {
        static::updating(function ($order) {
            if ($order->isDirty('status') && $order->status === 'rejected') {
                if (!str_contains($order->order_number, '-VOID')) {
                    $order->order_number = $order->order_number . '-VOID-' . $order->order_id;
                }
            }
        });
    }

    // =========================================================================
    // FIX BUG: GENERATOR NOMOR SO DINAMIS (ANTI DUPLICATE ENTRY 1062)
    // =========================================================================
    public static function generateOrderNumber(
        $salesUserId = null, 
        $orderDate = null, 
        $orderSource = 'sales', 
        $branchId = null, 
        $clientId = null
    ): string {
        $date = $orderDate ? \Carbon\Carbon::parse($orderDate) : now();
        $year = $date->format('Y');
        $month = $date->format('m');
        
        $prefixSO = strtoupper(Setting::getValue('prefix_so', 'SO'));
        $hqAlias = strtoupper(Setting::getValue('hq_code_alias', 'HQ'));
        
        $prefix = ($orderSource === 'client') ? 'CO-WEB' : $prefixSO;
        
        $targetBranch = null;

        // 1. Prioritaskan branchId jika langsung di-pass
        if ($branchId) {
            $targetBranch = Branch::find($branchId);
        }

        // 2. Jika clientId di-pass
        if (!$targetBranch && $clientId) {
            $client = Client::with('branch')->find($clientId);
            if ($client && $client->branch) {
                $targetBranch = $client->branch;
                $branchId = $client->branch_id;
            }
        }

        // 3. Jika orderSource = 'client' (portal online client)
        if (!$targetBranch && $orderSource === 'client') {
            $sessionClientId = session('active_client_id');
            if ($sessionClientId) {
                $client = Client::with('branch')->find($sessionClientId);
                if ($client && $client->branch) {
                    $targetBranch = $client->branch;
                    $branchId = $client->branch_id;
                }
            }
        }

        // 4. Jika salesUserId di-pass
        $salesCode = '';
        if ($salesUserId) {
            $sales = Employee::with('branch')->find($salesUserId);
            if ($sales) {
                if ($sales->sales_code ?? $sales->agent_code) {
                    $salesCode = '/' . strtoupper($sales->sales_code ?? $sales->agent_code);
                }
                if (!$targetBranch && $sales->branch) {
                    $targetBranch = $sales->branch;
                    $branchId = $sales->branch_id;
                }
            }
        }

        // 5. Cek Auth user (Admin / Staff yang sedang login di portal internal)
        if (!$targetBranch) {
            $user = \Illuminate\Support\Facades\Auth::user();
            if ($user && $user->branch) {
                $targetBranch = $user->branch;
                $branchId = $user->branch_id;
            }
        }

        $branchCode = $targetBranch ? strtoupper($targetBranch->code) : $hqAlias;

        return self::generateStandardNumber(
            $date,
            $prefixSO,
            'orders',
            'order_number',
            'orders',
            $branchId,
            $prefix,
            null,
            $salesCode ? ltrim($salesCode, '/') : null
        );
    }

    public function client(): BelongsTo
    {
        return $this->belongsTo(Client::class, 'client_id', 'client_id');
    }

    public function picEmployee(): BelongsTo
    {
        return $this->belongsTo(Employee::class, 'employee_id_sales');
    }

    public function salesperson(): BelongsTo
    {
        return $this->belongsTo(Employee::class, 'employee_id_sales');
    }

    public function items(): HasMany
    {
        return $this->hasMany(ClientOrderItem::class, 'order_id', 'order_id');
    }

    public function changeRequests(): HasMany
    {
        return $this->hasMany(OrderChangeRequest::class, 'order_id', 'order_id')->latest('request_id');
    }

    public function invoice(): BelongsTo
    {
         return $this->belongsTo(Invoice::class, 'invoice_id', 'invoice_id');
    }
    
    public function branch(): BelongsTo
    {
        return $this->belongsTo(Branch::class, 'branch_id');
    }

    public function shippingProvider(): BelongsTo
    {
        return $this->belongsTo(ShippingProvider::class, 'shipping_provider_id');
    }

    public function cancellationLog(): \Illuminate\Database\Eloquent\Relations\MorphOne
    {
        return $this->morphOne(\App\Models\DocumentCancellationLog::class, 'document');
    }

    public function quotation(): \Illuminate\Database\Eloquent\Relations\HasOne
    {
        return $this->hasOne(SalesQuotation::class, 'order_id', 'order_id');
    }
}
