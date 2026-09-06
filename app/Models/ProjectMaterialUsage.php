<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use App\Traits\LogsActivity;
use App\Traits\HasDocumentNumbering;

class ProjectMaterialUsage extends Model
{
    use HasFactory, SoftDeletes, LogsActivity, HasDocumentNumbering;

    protected $primaryKey = 'project_material_usage_id';

    protected $fillable = [
        'usage_number',
        'project_id',
        'branch_id',
        'issued_by',
        'usage_date',
        'notes',
        'total_cost',
        'status',
    ];

    protected $casts = [
        'usage_date' => 'date',
        'total_cost' => 'decimal:2',
    ];

    public function project()
    {
        return $this->belongsTo(Project::class, 'project_id', 'project_id');
    }

    public function branch()
    {
        return $this->belongsTo(Branch::class, 'branch_id');
    }

    public function issuer()
    {
        return $this->belongsTo(User::class, 'issued_by', 'user_id');
    }

    public function items()
    {
        return $this->hasMany(ProjectMaterialUsageItem::class, 'project_material_usage_id', 'project_material_usage_id');
    }

    public static function generateNumber($date = null, $branchId = null): string
    {
        $d = $date ? \Carbon\Carbon::parse($date) : now();
        $user = \Illuminate\Support\Facades\Auth::user();
        
        if (!$branchId && $user && $user->branch_id) {
            $branchId = $user->branch_id;
        }

        $prefix = strtoupper(\App\Models\Setting::getValue('prefix_pmu', 'PMU'));

        return self::generateStandardNumber(
            $d,
            $prefix,
            'project_material_usages',
            'usage_number',
            'project_material_usages',
            $branchId
        );
    }
}
