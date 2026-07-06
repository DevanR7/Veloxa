<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;

use Illuminate\Database\Eloquent\SoftDeletes;

class Employee extends Model
{
    use HasFactory, SoftDeletes;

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
    ];

    protected $casts = [
        'birth_date' => 'date',
        'hire_date' => 'date',
        'resignation_date' => 'date',
    ];

    public function user()
    {
        return $this->belongsTo(User::class);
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
}
