<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Relations\HasMany;

class CostCenter extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'code',
        'name',
        'description',
        'is_active',
    ];

    protected $casts = [
        'is_active' => 'boolean',
    ];

    public function expenses(): HasMany
    {
        return $this->hasMany(Expense::class, 'cost_center_id', 'id');
    }

    /**
     * Menghitung total riwayat aktivitas transaksi operasional
     */
    public function getActivityHistoryCount(): int
    {
        $count = $this->expenses()->count();

        // Antisipasi jika modul anggaran memiliki alokasi per cost center
        if (\Illuminate\Support\Facades\Schema::hasTable('budgets') && \Illuminate\Support\Facades\Schema::hasColumn('budgets', 'cost_center_id')) {
            $count += \Illuminate\Support\Facades\DB::table('budgets')->where('cost_center_id', $this->id)->count();
        }

        return $count;
    }

    /**
     * Memeriksa apakah Cost Center aman untuk dihapus permanen
     */
    public function canBeForceDeleted(): bool
    {
        return $this->getActivityHistoryCount() === 0;
    }
}
