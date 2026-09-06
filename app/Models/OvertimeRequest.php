<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use App\Traits\HasDocumentNumbering;

class OvertimeRequest extends Model
{
    use HasFactory, SoftDeletes, HasDocumentNumbering;

    protected $primaryKey = 'overtime_request_id';
    protected $guarded = ['overtime_request_id'];

    protected $casts = [
        'overtime_date' => 'date',
        'start_time' => 'string',
        'end_time' => 'string',
        'total_hours' => 'float',
        'approved_at' => 'datetime',
        'overtime_rate' => 'float',
        'total_amount' => 'float',
        'is_paid' => 'boolean',
    ];

    public function employee()
    {
        return $this->belongsTo(Employee::class, 'employee_id', 'id');
    }

    public function approver()
    {
        return $this->belongsTo(User::class, 'approved_by', 'user_id');
    }

    public static function generateNumber($date = null, $branchId = null): string
    {
        $d = $date ? \Carbon\Carbon::parse($date) : now();
        $user = \Illuminate\Support\Facades\Auth::user();
        
        if (!$branchId && $user && $user->branch_id) {
            $branchId = $user->branch_id;
        }

        $prefix = strtoupper(\App\Models\Setting::getValue('prefix_otr', 'OTR'));

        return self::generateStandardNumber(
            $d,
            $prefix,
            'overtime_requests',
            'request_number',
            'overtime_requests',
            $branchId
        );
    }
}
