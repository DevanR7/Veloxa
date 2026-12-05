<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Branch extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'name',
        'code',
        'is_hq',
        'inventory_source_branch_id',
        'address',
        'phone',
        'province_name',
        'city_name',
        'district_name',
        'subdistrict_id',
        'postal_code',
        'contact_person',
    ];

    protected $casts = [
        'is_hq' => 'boolean',
    ];

    /**
     * Relasi ke cabang induk tempat mengambil stok (jika ini cabang kecil/kiosk)
     */
    public function inventorySource()
    {
        return $this->belongsTo(Branch::class, 'inventory_source_branch_id');
    }

    /**
     * Relasi ke user yang berada di cabang ini
     */
    public function users()
    {
        return $this->hasMany(User::class, 'branch_id');
    }
}
