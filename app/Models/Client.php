<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Notifications\Notifiable;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Laravel\Sanctum\HasApiTokens;
use Illuminate\Database\Eloquent\SoftDeletes;
use App\Models\ClientOrder;
use App\Notifications\ClientResetPasswordNotification;
use Illuminate\Contracts\Auth\CanResetPassword;
use Illuminate\Auth\Passwords\CanResetPassword as CanResetPasswordTrait;
use App\Traits\LogsActivity;

class Client extends Authenticatable implements CanResetPassword
{
    use HasApiTokens, HasFactory, Notifiable, SoftDeletes, CanResetPasswordTrait, LogsActivity;
    protected $primaryKey = 'client_id';

    protected $fillable = [
        'client_name',
        'email',
        'password',
        'person_in_charge',
        'address',
        'phone_numbers',
        'is_approved',
        'is_locked',
        'google_id', 
        'avatar_path',
        'has_credit_limit',
        'credit_limit',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected $casts = [
        'email_verified_at' => 'datetime',
        'password' => 'hashed',
        'is_approved' => 'boolean',
        'has_credit_limit' => 'boolean',
        'credit_limit' => 'float',
        'phone_numbers' => 'array',
    ];

    protected $appends = [
        'balance',
        'pending_balance',
        'avatar_url',
    ];

    public function sendPasswordResetNotification($token)
    {
        $this->notify(new ClientResetPasswordNotification($token));
    }

    public function invoices(): HasMany
    {
        return $this->hasMany(Invoice::class, 'client_id', 'client_id');
    }

    public function orders(): HasMany 
    {
        return $this->hasMany(ClientOrder::class, 'client_id', 'client_id');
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

    public function getAvatarUrlAttribute()
    {
        if ($this->avatar_path && \Illuminate\Support\Facades\Storage::disk('public')->exists($this->avatar_path)) {
            return asset('storage/' . $this->avatar_path);
        }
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
}
