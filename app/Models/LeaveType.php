<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Relations\HasMany;

class LeaveType extends Model
{
    use HasFactory, SoftDeletes;

    protected $primaryKey = 'leave_type_id';

    protected $fillable = [
        'name',
        'code',
        'is_paid',
        'is_half_day_allowed',
        'accrual_type',
        'accrual_rate',
        'max_balance',
        'is_active'
    ];

    protected $casts = [
        'is_paid' => 'boolean',
        'is_half_day_allowed' => 'boolean',
        'is_active' => 'boolean',
        'accrual_rate' => 'float',
        'max_balance' => 'float',
    ];

    /**
     * Relasi ke pengajuan cuti yang menggunakan tipe cuti ini
     */
    public function leaveRequests(): HasMany
    {
        return $this->hasMany(LeaveRequest::class, 'leave_type_id', 'leave_type_id');
    }

    /**
     * Relasi ke saldo cuti karyawan yang dialokasikan
     */
    public function leaveBalances(): HasMany
    {
        return $this->hasMany(LeaveBalance::class, 'leave_type_id', 'leave_type_id');
    }

    /**
     * Menghitung total riwayat aktivitas yang melibatkan tipe cuti ini
     */
    public function getActivityHistoryCount(): int
    {
        return $this->leaveRequests()->count() + $this->leaveBalances()->where('total_used', '>', 0)->count();
    }

    /**
     * Memeriksa apakah Tipe Cuti aman untuk dihapus permanen
     */
    public function canBeForceDeleted(): bool
    {
        return $this->getActivityHistoryCount() === 0;
    }
}
