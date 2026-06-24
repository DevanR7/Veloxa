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

    public static function generateJournalNumber($date = null): string
    {
        $dateObj = $date ? \Carbon\Carbon::parse($date) : now();
        $prefix = "JUM";
        
        return self::generateGaplessNumber(
            $dateObj,
            $prefix,
            'manual_journals',
            'journal_number',
            function($sequence) use ($prefix, $dateObj) {
                $yearMonth = $dateObj->format('Ym');
                $sequencePadded = str_pad($sequence, 4, '0', STR_PAD_LEFT);
                return "{$prefix}-{$yearMonth}-{$sequencePadded}";
            }
        );
    }
}
