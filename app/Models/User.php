<?php

namespace App\Models;

use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Spatie\Permission\Traits\HasRoles;
use App\Models\Invoice;
use App\Models\PurchaseOrder;
use App\Traits\LogsActivity;

class User extends Authenticatable implements MustVerifyEmail
{
    use HasApiTokens, HasFactory, Notifiable, HasRoles, SoftDeletes, LogsActivity;
    
    protected $primaryKey = 'user_id'; 

    protected $fillable = [
        'full_name',
        'username',
        'email',
        'password',
        'sales_code',
        'google_id',
        'is_approved',
        'is_locked',
        'nik',
        'address',
        'phone_number',
        'avatar_path',
        'branch_id',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected $casts = [
        'email_verified_at' => 'datetime',
        'password' => 'hashed',
        'is_locked' => 'boolean',
        'is_approved' => 'boolean',
    ];

    protected $appends = [
        'avatar_url',
    ];

    public function invoices(): HasMany
    {
        return $this->hasMany(Invoice::class, 'user_id_sales', 'user_id');
    }

    public function purchaseOrders(): HasMany
    {
        return $this->hasMany(PurchaseOrder::class, 'user_id_admin', 'user_id');
    }

    public function getAvatarUrlAttribute()
    {
        if ($this->avatar_path && \Illuminate\Support\Facades\Storage::disk('public')->exists($this->avatar_path)) {
            return asset('storage/' . $this->avatar_path);
        }
        
        $name = urlencode($this->full_name);
        return "https://ui-avatars.com/api/?name={$name}&color=7F9CF5&background=EBF4FF";
    }

    // Relasi ke cabang
    public function branch()
    {
        return $this->belongsTo(Branch::class, 'branch_id');
    }

    public function employee(): \Illuminate\Database\Eloquent\Relations\HasOne
    {
        return $this->hasOne(Employee::class, 'user_id', 'user_id');
    }

    // Helper untuk mengecek apakah ini User Pusat (HQ)
    public function isGlobal(): bool
    {
        return $this->branch_id === null;
    }

    /**
     * HELPER FASE 1: Mengambil daftar Referal/Salesman
     * Kuncian Role dilepas, tapi Isolasi Cabang dipertahankan!
     */
    public static function getAvailableSales()
    {
        // Ambil SEMUA user yang sudah disetujui (Karena semua karyawan punya sales_code)
        $query = self::where('is_approved', true)->orderBy('full_name', 'asc');
        
        if (\Illuminate\Support\Facades\Auth::check()) {
            $user = \Illuminate\Support\Facades\Auth::user();
            // Jika bukan orang pusat, hanya tampilkan karyawan dari cabangnya saja
            if (!$user->isGlobal()) {   
                $query->where('branch_id', $user->branch_id);
            }
        }
        
        return $query->get();
    }

    /**
     * Override fungsi bawaan untuk email reset password
     */
    public function sendPasswordResetNotification($token): void
    {
        $this->notify(new \App\Notifications\AdminResetPasswordNotification($token));
    }
}
