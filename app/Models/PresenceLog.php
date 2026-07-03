<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class PresenceLog extends Model
{
    use HasFactory;

    protected $fillable = [
        'presence_session_id',
        'employee_id',
        'attended_at',
        'status',
        'notes',
    ];

    protected $casts = [
        'attended_at' => 'datetime',
    ];

    public function session()
    {
        return $this->belongsTo(PresenceSession::class, 'presence_session_id');
    }

    public function employee()
    {
        return $this->belongsTo(Employee::class);
    }
}
