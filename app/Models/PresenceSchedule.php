<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class PresenceSchedule extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'name',
        'day_of_week',
        'start_time',
        'end_time',
        'is_auto_close',
        'is_active',
    ];

    protected $casts = [
        'is_auto_close' => 'boolean',
        'is_active' => 'boolean',
        'day_of_week' => 'integer'
    ];

    public function sessions()
    {
        return $this->hasMany(PresenceSession::class);
    }
}
