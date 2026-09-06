<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\DB;
use App\Models\User;
use App\Models\ManualJournalEntry;
use App\Traits\LogsActivity;
use App\Traits\Tenantable;
use App\Traits\HasDocumentNumbering;

class ManualJournal extends Model
{
    use HasFactory, LogsActivity, Tenantable, HasDocumentNumbering;
    protected $primaryKey = 'journal_id';

    protected $fillable = [
        'branch_id',
        'journal_number',
        'entry_date',
        'description',
        'total_debit',
        'total_credit',
        'user_id',
    ];

    protected $casts = [
        'entry_date' => 'date',
        'total_debit' => 'float',
        'total_credit' => 'float',
    ];

    protected $appends = ['is_cancelled'];

    public function getIsCancelledAttribute(): bool
    {
        return str_contains($this->journal_number, '-CANC');
    }

    public function entries(): HasMany
    {
        return $this->hasMany(ManualJournalEntry::class, 'journal_id', 'journal_id');
    }

    public function cancellationLog(): \Illuminate\Database\Eloquent\Relations\MorphOne
    {
        return $this->morphOne(DocumentCancellationLog::class, 'document');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id', 'user_id');
    }

    public static function generateJournalNumber($date = null, $branchId = null): string
    {
        $d = $date ? \Carbon\Carbon::parse($date) : now();
        $user = \Illuminate\Support\Facades\Auth::user();
        
        if (!$branchId && $user && $user->branch_id) {
            $branchId = $user->branch_id;
        }

        $prefix = strtoupper(\App\Models\Setting::getValue('prefix_jum', 'JUM'));

        return self::generateStandardNumber(
            $d,
            $prefix,
            'manual_journals',
            'journal_number',
            'manual_journals',
            $branchId
        );
    }
}
