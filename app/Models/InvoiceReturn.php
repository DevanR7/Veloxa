<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\DB;
use App\Models\Invoice;
use App\Models\Client;
use App\Models\User;
use Illuminate\Database\Eloquent\SoftDeletes;
use App\Models\InvoiceReturnItem;
use App\Traits\LogsActivity;
use App\Traits\Tenantable;

class InvoiceReturn extends Model
{
    use HasFactory, LogsActivity, Tenantable, SoftDeletes, \App\Traits\HasDocumentNumbering;
    protected $primaryKey = 'return_id';

    protected $fillable = [ 
        'branch_id',
        'return_number',
        'client_id',
        'invoice_id',
        'user_id',
        'return_date',
        'return_handling_type',
        'notes',
        'reject_reason',
        'total_amount',
        'total_hpp_amount',
        'status',
    ];

    protected $casts = [
        'return_date' => 'date',
        'total_amount' => 'float',
        'total_hpp_amount' => 'float',
    ];

    public static function generateReturnNumber($date = null, $branchId = null): string
    {
        $date = $date ? \Carbon\Carbon::parse($date) : now();
        $year = $date->format('Y');
        $month = $date->format('m');

        $prefix = \App\Models\Setting::getValue('prefix_sr', 'SR');
        
        return self::generateStandardNumber(
            $date,
            $prefix,
            'invoice_returns',
            'return_number',
            'SR',
            $branchId
        );
    }

    public static function generateDraftNumber(): string
    {
        return 'DRAFT-' . now()->format('Ymd-His');
    }

    public function invoice(): BelongsTo
    {
        return $this->belongsTo(Invoice::class, 'invoice_id', 'invoice_id');
    }

    public function client(): BelongsTo
    {
        return $this->belongsTo(Client::class, 'client_id', 'client_id');
    }
    
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id', 'user_id');
    }

    public function items(): HasMany
    {
        return $this->hasMany(InvoiceReturnItem::class, 'return_id', 'return_id');
    }

    public function branch(): BelongsTo
    {
        return $this->belongsTo(Branch::class, 'branch_id');
    }

    public function cancellationLog(): \Illuminate\Database\Eloquent\Relations\MorphOne
    {
        return $this->morphOne(DocumentCancellationLog::class, 'document');
    }
}
