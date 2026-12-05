<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use App\Traits\LogsActivity;

class PayrollComponent extends Model
{
    use HasFactory, SoftDeletes, LogsActivity;

    protected $primaryKey = 'component_id';

    protected $fillable = [
        'name', 'type', 'amount_type', 'default_amount', 
        'formula', 'prorate_method', 'effective_date', 
        'is_taxable', 'account_id', 'is_active'
    ];

    protected $casts = [
        'is_taxable' => 'boolean',
        'is_active' => 'boolean',
        'effective_date' => 'date',
        'default_amount' => 'decimal:2'
    ];

    public function account(): BelongsTo
    {
        return $this->belongsTo(ChartOfAccount::class, 'account_id', 'account_id');
    }

    public function employeePayrollComponents(): HasMany
    {
        return $this->hasMany(EmployeePayrollComponent::class, 'payroll_component_id', 'component_id');
    }

    public function payrollDetails(): HasMany
    {
        return $this->hasMany(PayrollDetail::class, 'payroll_component_id', 'component_id');
    }

    /**
     * Hitung total penggunaan komponen dalam riwayat transaksi payroll dan alokasi karyawan
     */
    public function getUsageCount(): int
    {
        return $this->payrollDetails()->count() + $this->employeePayrollComponents()->count();
    }

    /**
     * Periksa apakah komponen aman untuk dihapus permanen
     */
    public function canBeForceDeleted(): bool
    {
        return !$this->payrollDetails()->exists() && !$this->employeePayrollComponents()->exists();
    }
}
