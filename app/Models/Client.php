<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use App\Traits\LogsActivity;

class Client extends Model
{
    use HasFactory, SoftDeletes, LogsActivity;

    protected $primaryKey = 'client_id';

    protected $fillable = [
        'client_name',
        'email',
        'nik',
        'npwp',
        'person_in_charge',
        'address',
        'province_name',
        'city_name',
        'district_name',
        'subdistrict_id',
        'postal_code',
        'phone_numbers',
        'is_approved',
        'is_active',
        'has_credit_limit',
        'credit_limit',
        'show_deposit_balance',
        'allow_deposit_usage',
        'branch_id',
        'employee_id_sales',
    ];

    protected $casts = [
        'is_approved' => 'boolean',
        'is_active' => 'boolean',
        'has_credit_limit' => 'boolean',
        'show_deposit_balance' => 'boolean',
        'allow_deposit_usage' => 'boolean',
        'credit_limit' => 'float',
        'phone_numbers' => 'array',
    ];

    protected $appends = [
        'balance',
        'pending_balance',
        'avatar_url',
        'is_locked',
    ];

    /**
     * Relasi: Perusahaan bisa diakses oleh banyak user login (ClientUser).
     */
    public function users(): BelongsToMany
    {
        return $this->belongsToMany(ClientUser::class, 'client_user_access', 'client_id', 'client_user_id')
            ->withPivot('is_default')
            ->withTimestamps();
    }

    public function invoices(): HasMany
    {
        return $this->hasMany(Invoice::class, 'client_id', 'client_id');
    }

    public function orders(): HasMany
    {
        return $this->hasMany(ClientOrder::class, 'client_id', 'client_id');
    }

    public function branch()
    {
        return $this->belongsTo(Branch::class, 'branch_id');
    }

    public function salesperson()
    {
        return $this->belongsTo(Employee::class, 'employee_id_sales');
    }

    public function clientOrders(): HasMany
    {
        return $this->hasMany(ClientOrder::class, 'client_id', 'client_id')->where('order_source', 'client');
    }

    public function announcements(): BelongsToMany
    {
        return $this->belongsToMany(Announcement::class, 'announcement_client', 'client_id', 'announcement_id');
    }

    public function ledgers(): HasMany
    {
        return $this->hasMany(ClientLedger::class, 'client_id', 'client_id');
    }

    public function getBalanceAttribute(): float
    {
        return $this->ledgers()->where('status', 'available')->sum('amount');
    }

    public function getPendingBalanceAttribute(): float
    {
        return $this->ledgers()
                    ->where('status', 'pending')
                    ->where('type', 'credit')
                    ->sum('amount');
    }

    /**
     * Avatar URL: Menggunakan ui-avatars berdasarkan nama perusahaan.
     * Logo perusahaan bisa ditambahkan di masa depan.
     */
    public function getAvatarUrlAttribute()
    {
        $name = urlencode($this->client_name);
        return "https://ui-avatars.com/api/?name={$name}&color=7F9CF5&background=EBF4FF";
    }

    /**
     * Menghitung total piutang berjalan klien (Unpaid + Partially Paid)
     */
    public function getCurrentPiutang(): float
    {
        // Gunakan agregasi di level database untuk melibas N+1 Query
        $invoices = $this->invoices()
            ->whereIn('status', ['unpaid', 'partially_paid'])
            ->withSum(['payments as total_paid' => fn($q) => $q->where('status', 'completed')], 'amount')
            ->withSum('deductingReturns as total_returned', 'total_amount')
            ->withSum(['adjustments as total_adj_debit' => fn($q) => $q->where('is_calculation_adjustment', true)->where('type', 'debit_note')->where('reason', 'NOT LIKE', 'System: Pindah overpayment%')], 'amount')
            ->withSum(['adjustments as total_adj_credit' => fn($q) => $q->where('is_calculation_adjustment', true)->where('type', 'credit_note')->where('reason', 'NOT LIKE', 'System: Pindah overpayment%')], 'amount')
            ->get();

        $totalPiutang = 0;
        
        foreach ($invoices as $inv) {
            $paid = $inv->total_paid ?? 0;
            $returned = $inv->total_returned ?? 0;
            $totalAdj = ($inv->total_adj_debit ?? 0) - ($inv->total_adj_credit ?? 0);

            $sisa = max(0, round(($inv->total_amount + $totalAdj) - $paid - $returned, 2));
            $totalPiutang += $sisa;
        }
        
        return $totalPiutang;
    }

    /**
     * Menghitung total pesanan yang belum ditagih (Open Deliveries)
     */
    public function getOpenDeliveries(): float
    {
        return (float) $this->orders()
            ->whereIn('status', ['pending', 'approved', 'processing', 'completed', 'pending_review'])
            ->whereNull('invoice_id')
            ->sum('total_amount');
    }

    /**
     * Menghitung total eksposur kredit (Piutang + Pesanan Belum Ditagih)
     */
    public function getCreditExposure(): float
    {
        return $this->getCurrentPiutang() + $this->getOpenDeliveries();
    }

    /**
     * Helper to determine if client is locked (if all its associated users are locked).
     */
    public function getIsLockedAttribute(): bool
    {
        if (!$this->relationLoaded('users')) {
            return false; // Safest default to avoid N+1 if not eagerly loaded in some contexts, but usually we eager load it.
        }
        
        $users = $this->users;
        if ($users->isEmpty()) {
            return false;
        }
        
        return $users->every(fn($user) => $user->is_locked);
    }
}
