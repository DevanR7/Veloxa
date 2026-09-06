<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SalesQuotationLog extends Model
{
    use HasFactory;

    protected $primaryKey = 'log_id';

    protected $fillable = [
        'quotation_id',
        'actor_type',
        'actor_id',
        'action',
        'notes',
        'payload'
    ];

    protected $casts = [
        'payload' => 'array',
    ];

    protected $appends = [
        'actor_name'
    ];

    public function quotation(): BelongsTo
    {
        return $this->belongsTo(SalesQuotation::class, 'quotation_id');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'actor_id', 'user_id');
    }

    public function client(): BelongsTo
    {
        return $this->belongsTo(Client::class, 'actor_id', 'client_id');
    }

    public function getActorNameAttribute(): string
    {
        if ($this->actor_type === 'client') {
            return $this->client?->client_name ?? 'Klien / Pelanggan';
        }
        return $this->user?->name ?? $this->user?->full_name ?? 'Internal / Sistem';
    }
}
