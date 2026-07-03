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
        'salesperson_employee_id',    
        'invoice_id',       
        'order_date',
        'total_amount',
        'status',
        'order_source',
        'notes',          
    ];

    protected $casts = [
        'order_date' => 'date',
        'total_amount' => 'float',
    ];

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
    public static function generateOrderNumber($salesUserId = null, $orderDate = null): string
    {
        $date = $orderDate ? \Carbon\Carbon::parse($orderDate) : now();
        $year = $date->format('Y');
        $month = $date->format('m');
        
        $prefixSO = strtoupper(Setting::getValue('prefix_so', 'SO'));
        $hqAlias = strtoupper(Setting::getValue('hq_code_alias', 'HQ'));
        
        $prefix = $salesUserId ? $prefixSO : "CO"; 
        
        $user = \Illuminate\Support\Facades\Auth::user();
        $branchId = $user ? $user->branch_id : null;
        $branchCode = ($user && $user->branch) ? strtoupper($user->branch->code) : $hqAlias;

        $salesCode = '';
        if ($salesUserId) {
            $sales = Employee::find($salesUserId);
            if ($sales && $sales->sales_code) { // assuming sales_code or similar holds salesperson code, we can read from employee or use employee_code
                $salesCode = '/' . strtoupper($sales->sales_code ?? $sales->employee_code);
            }
        }

        return self::generateGaplessNumber(
            date: $date,
            prefix: $prefix,
            tableName: 'orders',
            columnName: 'order_number',
            formatClosure: function ($sequence) use ($prefix, $branchCode, $year, $month, $salesCode) {
                $sequencePadded = str_pad($sequence, 4, '0', STR_PAD_LEFT);
                return "{$prefix}/{$branchCode}/{$year}/{$month}/{$sequencePadded}{$salesCode}";
            },
            branchId: $branchId,
            counterGroup: 'orders'
        );
    }

    public function client(): BelongsTo
    {
        return $this->belongsTo(Client::class, 'client_id', 'client_id');
    }

    public function salesperson(): BelongsTo
    {
        return $this->belongsTo(Employee::class, 'salesperson_employee_id');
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
}
