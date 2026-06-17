<?php

namespace App\Traits;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Auth;

trait Tenantable
{
    protected static function bootTenantable()
    {
        // 1. Filter Otomatis saat membaca data (SELECT)
        static::addGlobalScope('branch', function (Builder $builder) {
            if (Auth::check()) {
                $user = Auth::user();
                // Jika user memiliki branch_id (Bukan Orang Pusat / HQ)
                if ($user->branch_id !== null) {
                    // Gunakan getTable() agar tidak bentrok (ambiguous) saat ada operasi JOIN
                    $builder->where((new static)->getTable() . '.branch_id', $user->branch_id);
                }
            }
        });

        // 2. Isi Otomatis saat membuat data (INSERT)
        static::creating(function ($model) {
            if (Auth::check() && empty($model->branch_id)) {
                $user = Auth::user();
                if ($user->branch_id !== null) {
                    $model->branch_id = $user->branch_id;
                }
            }
        });
    }

    // Tambahkan relasi ke cabang untuk semua model yang menggunakan Trait ini
    public function branch()
    {
        return $this->belongsTo(\App\Models\Branch::class, 'branch_id');
    }
}
