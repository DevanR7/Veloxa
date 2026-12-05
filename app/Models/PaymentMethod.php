<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\Auth;
use App\Traits\LogsActivity;

class PaymentMethod extends Model
{
    use HasFactory, SoftDeletes, LogsActivity;
    protected $primaryKey = 'payment_method_id';

    protected $fillable = [
        'name',
        'type',
        'gateway_provider', // TAMBAHAN
        'client_input_config',
        'client_status_default',
        'internal_input_config',
        'internal_status_default',
        'web_input_config',
        'web_status_default',
        'is_active',
        'is_available_for_client', // TAMBAHAN
        'is_available_for_admin',  // TAMBAHAN
        'is_available_for_web',    // Kanal Publik / Marketplace
    ];

    protected $casts = [
        'is_active' => 'boolean',
        'is_available_for_client' => 'boolean', // TAMBAHAN
        'is_available_for_admin' => 'boolean',  // TAMBAHAN
        'is_available_for_web' => 'boolean',    // Kanal Publik / Marketplace
    ];

    public function getCurrentInputConfigAttribute(): string
    {
        if (Auth::guard('client')->check()) {
            return $this->client_input_config;
        }
        return $this->internal_input_config;
    }

    public function getCurrentStatusAttribute(): string
    {
        if (Auth::guard('client')->check()) {
            return $this->client_status_default;
        }
        return $this->internal_status_default;
    }
}
