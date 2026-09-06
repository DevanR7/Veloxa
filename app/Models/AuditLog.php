<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;

class AuditLog extends Model
{
    protected $table = 'audit_logs';
    
    public $timestamps = true; 

    protected $fillable = [
        'user_type',
        'user_id',
        'action',
        'subject_type',
        'subject_id',
        'description',
        'properties', 
        'ip_address',
    ];

    protected $casts = [
        'properties' => 'array', 
    ];

    public function user()
    {
        if ($this->user_type === 'client') {
            return $this->belongsTo(ClientUser::class, 'user_id', 'client_user_id');
        }
        return $this->belongsTo(User::class, 'user_id', 'user_id');
    }

    public function subject()
    {
        return $this->morphTo();
    }

    /**
     * Helper to create an audit log entry.
     *
     * @param string $action
     * @param string|null $subjectType
     * @param mixed $subjectId
     * @param mixed $oldData
     * @param mixed $newData
     * @param string|null $description
     * @return static
     */
    public static function log(
        string $action,
        ?string $subjectType = null,
        mixed $subjectId = null,
        mixed $oldData = null,
        mixed $newData = null,
        ?string $description = null
    ): self {
        $user = Auth::user();
        $guard = null;
        
        if (Auth::guard('web')->check()) {
            $guard = 'admin';
        } elseif (Auth::guard('client')->check()) {
            $guard = 'client';
        }

        $properties = null;
        if (is_string($newData) && $description === null) {
            $description = $newData;
            $properties = is_array($oldData) ? $oldData : ['data' => $oldData];
        } elseif ($oldData !== null || $newData !== null) {
            $properties = array_filter([
                'old' => $oldData,
                'new' => $newData,
            ], fn($v) => $v !== null);
        }

        return static::create([
            'user_type'    => $guard,
            'user_id'      => $user ? $user->getKey() : null,
            'action'       => $action,
            'subject_type' => $subjectType,
            'subject_id'   => $subjectId !== null ? (string) $subjectId : null,
            'description'  => $description,
            'properties'   => $properties,
            'ip_address'   => request() ? request()->ip() : null,
        ]);
    }
}
