<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use App\Traits\LogsActivity;

class EfakturRange extends Model
{
    use HasFactory, SoftDeletes, LogsActivity;

    protected $primaryKey = 'efaktur_range_id';

    protected $fillable = [
        'prefix',
        'start_number',
        'end_number',
        'current_number',
        'is_active',
        'issue_date',
        'created_by',
        'updated_by',
    ];

    protected $casts = [
        'is_active' => 'boolean',
        'issue_date' => 'date',
    ];

    public function creator()
    {
        return $this->belongsTo(User::class, 'created_by', 'user_id');
    }
}
