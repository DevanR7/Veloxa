<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Laravel\Sanctum\HasApiTokens;
use Illuminate\Contracts\Auth\CanResetPassword;
use Illuminate\Auth\Passwords\CanResetPassword as CanResetPasswordTrait;
use App\Notifications\ClientResetPasswordNotification;

class ClientUser extends Authenticatable implements CanResetPassword
{
    use HasApiTokens, HasFactory, Notifiable, CanResetPasswordTrait;

    protected $primaryKey = 'client_user_id';

    protected $fillable = [
        'name',
        'email',
        'locale',
        'password',
        'google_id',
        'avatar_path',
        'is_locked',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected $casts = [
        'email_verified_at' => 'datetime',
        'password' => 'hashed',
        'is_locked' => 'boolean',
    ];

    protected $appends = [
        'avatar_url',
        'full_name',
    ];

    /**
     * Accessor untuk full_name (agar seragam dengan User)
     */
    public function getFullNameAttribute()
    {
        return $this->name;
    }

    /**
     * Relasi: User bisa mengakses banyak perusahaan (Client).
     */
    public function clients(): BelongsToMany
    {
        return $this->belongsToMany(Client::class, 'client_user_access', 'client_user_id', 'client_id')
            ->withPivot('is_default', 'role')
            ->withTimestamps();
    }

    /**
     * Ambil perusahaan aktif berdasarkan session.
     */
    public function activeClient(): ?Client
    {
        $activeId = session('active_client_id');
        if (!$activeId) {
            return null;
        }
        return $this->clients()->where('clients.client_id', $activeId)->first();
    }

    /**
     * Cek apakah user punya akses ke client_id tertentu.
     */
    public function hasAccessTo(int $clientId): bool
    {
        return $this->clients()->where('clients.client_id', $clientId)->exists();
    }

    /**
     * Ambil perusahaan default user.
     */
    public function defaultClient(): ?Client
    {
        return $this->clients()->wherePivot('is_default', true)->first();
    }

    /**
     * Avatar URL accessor (menggunakan ui-avatars sebagai fallback).
     */
    public function getAvatarUrlAttribute()
    {
        if ($this->avatar_path && \Illuminate\Support\Facades\Storage::disk('public')->exists($this->avatar_path)) {
            return asset('storage/' . $this->avatar_path);
        }
        $name = urlencode($this->name);
        return "https://ui-avatars.com/api/?name={$name}&color=7F9CF5&background=EBF4FF";
    }

    /**
     * Kirim notifikasi reset password khusus klien.
     */
    public function sendPasswordResetNotification($token)
    {
        $this->notify(new ClientResetPasswordNotification($token));
    }
}
