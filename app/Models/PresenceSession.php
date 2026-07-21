<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use App\Traits\Tenantable;

class PresenceSession extends Model
{
    use HasFactory, SoftDeletes, Tenantable;

    protected $fillable = [
        'branch_id',
        'presence_schedule_id',
        'name',
        'date',
        'start_time',
        'end_time',
        'is_auto_close',
        'status',
    ];

    protected $casts = [
        'is_auto_close' => 'boolean',
    ];

    public function schedule()
    {
        return $this->belongsTo(PresenceSchedule::class, 'presence_schedule_id');
    }

    public function logs()
    {
        return $this->hasMany(PresenceLog::class);
    }
}
