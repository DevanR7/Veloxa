<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class JobTitle extends Model
{
    use HasFactory;

    protected $fillable = ['name', 'is_active'];

    public function employees()
    {
        return $this->hasMany(Employee::class);
    }
}
