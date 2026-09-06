<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use App\Traits\LogsActivity;
use App\Traits\HasDocumentNumbering;

class Project extends Model
{
    use HasFactory, SoftDeletes, LogsActivity, HasDocumentNumbering;

    protected $primaryKey = 'project_id';

    protected $fillable = [
        'project_number',
        'name',
        'description',
        'branch_id',
        'client_id',
        'manager_id',
        'start_date',
        'end_date',
        'estimated_budget',
        'estimated_revenue',
        'status',
    ];

    protected $casts = [
        'start_date' => 'date',
        'end_date' => 'date',
        'estimated_budget' => 'decimal:2',
        'estimated_revenue' => 'decimal:2',
    ];

    public function branch()
    {
        return $this->belongsTo(Branch::class, 'branch_id');
    }

    public function client()
    {
        return $this->belongsTo(Client::class, 'client_id', 'client_id');
    }

    public function manager()
    {
        return $this->belongsTo(Employee::class, 'manager_id');
    }

    public function invoices()
    {
        return $this->hasMany(Invoice::class, 'project_id', 'project_id');
    }

    public function expenses()
    {
        return $this->hasMany(Expense::class, 'project_id', 'project_id');
    }

    public function purchaseOrders()
    {
        return $this->hasMany(PurchaseOrder::class, 'project_id', 'project_id');
    }

    public function materialUsages()
    {
        return $this->hasMany(ProjectMaterialUsage::class, 'project_id', 'project_id');
    }

    public static function generateNumber($date = null, $branchId = null): string
    {
        $d = $date ? \Carbon\Carbon::parse($date) : now();
        $user = \Illuminate\Support\Facades\Auth::user();
        
        if (!$branchId && $user && $user->branch_id) {
            $branchId = $user->branch_id;
        }

        $prefix = strtoupper(\App\Models\Setting::getValue('prefix_prj', 'PRJ'));

        return self::generateStandardNumber(
            $d,
            $prefix,
            'projects',
            'project_number',
            'projects',
            $branchId
        );
    }
}
