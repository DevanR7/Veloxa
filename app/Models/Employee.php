<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\Storage;
use App\Traits\LogsActivity;
use Carbon\Carbon;

class Employee extends Model
{
    use HasFactory, SoftDeletes, LogsActivity;

    protected $fillable = [
        'user_id',
        'employee_code',
        'agent_code',
        'nik',
        'first_name',
        'last_name',
        'email',
        'phone',
        'gender',
        'birth_place',
        'birth_date',
        'address',
        'hire_date',
        'department_id',
        'job_title_id',
        'branch_id',
        'status',
        'employment_status',
        'resignation_date',
        'bank_name',
        'bank_account_number',
        'npwp',
        'photo_path',
    ];

    protected $casts = [
        'birth_date' => 'date',
        'hire_date' => 'date',
        'resignation_date' => 'date',
    ];

    protected $appends = [
        'photo_url',
        'full_name',
    ];

    public function getFullNameAttribute()
    {
        return trim(($this->first_name ?? '') . ' ' . ($this->last_name ?? ''));
    }

    /**
     * Foto karyawan dengan fallback chain:
     * 1. Foto sendiri (photo_path)
     * 2. Avatar User (jika terhubung)
     * 3. Generated avatar dari nama
     */
    public function getPhotoUrlAttribute()
    {
        // 1. Own photo
        if ($this->photo_path && \App\Support\PrivateStorage::exists($this->photo_path)) {
            return \App\Support\PrivateStorage::url($this->photo_path);
        }

        // 2. User avatar fallback
        if ($this->user && $this->user->avatar_url) {
            return $this->user->avatar_url;
        }

        // 3. Generated avatar
        $name = urlencode(trim($this->first_name . ' ' . $this->last_name));
        return "https://ui-avatars.com/api/?name={$name}&color=7F9CF5&background=EBF4FF";
    }

    public function user()
    {
        return $this->belongsTo(User::class, 'user_id', 'user_id');
    }

    public function department()
    {
        return $this->belongsTo(Department::class);
    }

    public function jobTitle()
    {
        return $this->belongsTo(JobTitle::class);
    }

    public function branch()
    {
        return $this->belongsTo(Branch::class); // Assuming Branch model exists
    }

    /**
     * Mengambil daftar Karyawan aktif (dulu di User::getAvailableSales)
     * Isolasi Cabang diterapkan secara otomatis
     */
    public static function getAvailableSales()
    {
        $query = self::where('status', 'active')->orderBy('first_name', 'asc');
        
        if (\Illuminate\Support\Facades\Auth::check()) {
            $user = \Illuminate\Support\Facades\Auth::user();
            // Jika bukan orang pusat, hanya tampilkan karyawan dari cabangnya saja
            if (!$user->isGlobal()) {   
                $query->where('branch_id', $user->branch_id);
            }
        }
        
        return $query->get();
    }

    public function presenceLogs()
    {
        return $this->hasMany(PresenceLog::class);
    }

    public function payrolls()
    {
        return $this->hasMany(Payroll::class, 'employee_id', 'id');
    }

    public function payrollComponents()
    {
        return $this->hasMany(EmployeePayrollComponent::class, 'employee_id', 'id');
    }

    public function invoices()
    {
        return $this->hasMany(Invoice::class, 'pic_employee_id');
    }

    public function purchaseOrders()
    {
        return $this->hasMany(PurchaseOrder::class, 'pic_employee_id');
    }

    public function clientOrders()
    {
        return $this->hasMany(Order::class, 'pic_employee_id');
    }

    /**
     * Relasi ke semua kontrak karyawan.
     */
    public function contracts()
    {
        return $this->hasMany(EmployeeContract::class, 'employee_id');
    }

    /**
     * Cek apakah karyawan memiliki kontrak aktif saat ini.
     */
    public function hasActiveContract(): bool
    {
        return $this->getActiveContract() !== null;
    }

    /**
     * Ambil kontrak aktif saat ini (yang berlaku hari ini).
     */
    public function getActiveContract(): ?EmployeeContract
    {
        $today = Carbon::now();

        return EmployeeContract::where('employee_id', $this->id)
            ->where('status', 'active')
            ->where('start_date', '<=', $today)
            ->where(function ($query) use ($today) {
                $query->where('end_date', '>=', $today)
                      ->orWhereNull('end_date');
            })
            ->orderBy('start_date', 'desc')
            ->first();
    }

    public function reimbursements()
    {
        return $this->hasMany(Reimbursement::class, 'employee_id');
    }

    public function leaveBalances()
    {
        return $this->hasMany(LeaveBalance::class, 'employee_id');
    }

    public function leaveRequests()
    {
        return $this->hasMany(LeaveRequest::class, 'employee_id');
    }
}
