<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class RecurringJournalLog extends Model
{
    use HasFactory;

    protected $primaryKey = 'log_id';

    protected $fillable = [
        'recurring_journal_id',
        'run_date',
        'status',
        'manual_journal_id',
        'error_message',
        'posted_by',
    ];

    protected $casts = [
        'run_date' => 'date',
    ];

    public function recurringJournal(): BelongsTo
    {
        return $this->belongsTo(RecurringJournal::class, 'recurring_journal_id', 'recurring_journal_id');
    }

    public function manualJournal(): BelongsTo
    {
        return $this->belongsTo(ManualJournal::class, 'manual_journal_id', 'journal_id');
    }

    public function poster(): BelongsTo
    {
        return $this->belongsTo(User::class, 'posted_by', 'user_id');
    }
}
