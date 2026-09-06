<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class DeliveryOrderCounter extends Model
{
    protected $fillable = ['branch_id', 'year', 'month', 'last_sequence'];
}