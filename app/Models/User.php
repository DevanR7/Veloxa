<?php

namespace App\Models;

use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Spatie\Permission\Traits\HasRoles;
use App\Models\Invoice;
use App\Models\PurchaseOrder;
use App\Traits\LogsActivity;

class User extends Authenticatable implements MustVerifyEmail
{
    use HasApiTokens, HasFactory, Notifiable, HasRoles, SoftDeletes, LogsActivity;
    
    protected $primaryKey = 'user_id'; 

    protected $fillable = [
        'full_name',
        'username',
        'email',
        'locale',
        'password',
        'google_id',
        'is_approved',
        'is_locked',
        'avatar_path',
        'branch_id',
        'last_login_at',
        'last_login_ip',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected $casts = [
        'email_verified_at' => 'datetime',
        'last_login_at' => 'datetime',
        'password' => 'hashed',
        'is_locked' => 'boolean',
        'is_approved' => 'boolean',
    ];

    protected $appends = [
        'avatar_url',
    ];

    public function getAvatarUrlAttribute()
    {
        if ($this->avatar_path && \Illuminate\Support\Facades\Storage::disk('public')->exists($this->avatar_path)) {
            return asset('storage/' . $this->avatar_path);
        }
        
        $name = urlencode($this->full_name);
        return "https://ui-avatars.com/api/?name={$name}&color=7F9CF5&background=EBF4FF";
    }

    // Relasi ke cabang
    public function branch()
    {
        return $this->belongsTo(Branch::class, 'branch_id');
    }

    public function employee(): \Illuminate\Database\Eloquent\Relations\HasOne
    {
        return $this->hasOne(Employee::class, 'user_id', 'user_id');
    }

    // Helper untuk mengecek apakah ini User Pusat (HQ)
    public function isGlobal(): bool
    {
        return $this->branch_id === null;
    }


    /**
     * Override fungsi bawaan untuk email reset password
     */
    public function sendPasswordResetNotification($token): void
    {
        $this->notify(new \App\Notifications\AdminResetPasswordNotification($token));
    }

    /**
     * Periksa apakah pengguna memiliki riwayat keterlibatan dalam data/transaksi ERP.
     */
    public function getActivityHistoryCount(): int
    {
        $userId = $this->user_id;
        $checks = [
            ['table' => 'general_ledgers', 'column' => 'user_id'],
            ['table' => 'manual_journals', 'column' => 'user_id'],
            ['table' => 'recurring_journals', 'column' => 'created_by'],
            ['table' => 'recurring_journal_logs', 'column' => 'posted_by'],
            ['table' => 'payments', 'column' => 'received_by_user_id'],
            ['table' => 'bulk_invoice_payments', 'column' => 'processed_by_user_id'],
            ['table' => 'bulk_invoice_payments', 'column' => 'approved_by_user_id'],
            ['table' => 'bulk_invoice_payments', 'column' => 'rejected_by_user_id'],
            ['table' => 'bulk_purchase_payments', 'column' => 'processed_by_user_id'],
            ['table' => 'purchase_order_payments', 'column' => 'received_by_user_id'],
            ['table' => 'expenses', 'column' => 'user_id'],
            ['table' => 'expenses', 'column' => 'approved_by'],
            ['table' => 'equity_transactions', 'column' => 'user_id'],
            ['table' => 'equity_transactions', 'column' => 'approved_by'],
            ['table' => 'loans', 'column' => 'user_id'],
            ['table' => 'loans', 'column' => 'approved_by'],
            ['table' => 'loan_payments', 'column' => 'user_id'],
            ['table' => 'bank_reconciliations', 'column' => 'user_id'],
            ['table' => 'fixed_assets', 'column' => 'user_id'],
            ['table' => 'internal_transfers', 'column' => 'user_id'],
            ['table' => 'client_ledgers', 'column' => 'user_id'],
            ['table' => 'supplier_ledgers', 'column' => 'user_id'],
            ['table' => 'sales_quotations', 'column' => 'created_by'],
            ['table' => 'sales_commissions', 'column' => 'sales_person_id'],
            ['table' => 'sales_targets', 'column' => 'created_by'],
            ['table' => 'invoice_adjustments', 'column' => 'user_id'],
            ['table' => 'invoice_returns', 'column' => 'user_id'],
            ['table' => 'order_change_requests', 'column' => 'processed_by_user_id'],
            ['table' => 'delivery_orders', 'column' => 'created_by'],
            ['table' => 'purchase_orders', 'column' => 'user_id_admin'],
            ['table' => 'purchase_order_adjustments', 'column' => 'user_id'],
            ['table' => 'purchase_returns', 'column' => 'user_id'],
            ['table' => 'goods_receipt_notes', 'column' => 'created_by'],
            ['table' => 'stock_movements', 'column' => 'created_by'],
            ['table' => 'stock_opnames', 'column' => 'user_id'],
            ['table' => 'stock_transfers', 'column' => 'created_by'],
            ['table' => 'stock_transfers', 'column' => 'approved_by'],
            ['table' => 'stock_transfers', 'column' => 'received_by'],
            ['table' => 'bill_of_materials', 'column' => 'created_by'],
            ['table' => 'bill_of_materials', 'column' => 'approved_by'],
            ['table' => 'production_orders', 'column' => 'created_by'],
            ['table' => 'production_orders', 'column' => 'approved_by'],
            ['table' => 'project_material_usages', 'column' => 'issued_by'],
            ['table' => 'approvals', 'column' => 'approver_id'],
            ['table' => 'overtime_requests', 'column' => 'approved_by'],
            ['table' => 'document_cancellation_logs', 'column' => 'cancelled_by'],
        ];

        $totalCount = 0;
        foreach ($checks as $c) {
            if (\Illuminate\Support\Facades\Schema::hasTable($c['table']) && \Illuminate\Support\Facades\Schema::hasColumn($c['table'], $c['column'])) {
                $count = \Illuminate\Support\Facades\DB::table($c['table'])->where($c['column'], $userId)->count();
                if ($count > 0) {
                    $totalCount += $count;
                    return $totalCount; // Early return for fast check
                }
            }
        }

        return $totalCount;
    }

    /**
     * Tentukan apakah akun pengguna aman untuk dihapus secara permanen.
     */
    public function canBeForceDeleted(): bool
    {
        if ($this->hasRole('administrator')) {
            return false;
        }

        return $this->getActivityHistoryCount() === 0;
    }
}
