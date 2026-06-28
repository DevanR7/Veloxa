<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Models\RecurringJournal;
use App\Models\RecurringJournalLog;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Log;

class ProcessRecurringJournals extends Command
{
    protected $signature = 'journal:process-recurring';
    protected $description = 'Process recurring journals and create parked (draft) journal logs';

    public function handle()
    {
        $today = Carbon::today();
        
        $recurringJournals = RecurringJournal::where('is_active', true)
            ->where('next_run_date', '<=', $today)
            ->where(function ($query) use ($today) {
                $query->whereNull('end_date')
                      ->orWhere('end_date', '>=', $today);
            })
            ->get();

        $count = 0;

        foreach ($recurringJournals as $journal) {
            try {
                // Ensure we don't duplicate run for the same date
                $exists = RecurringJournalLog::where('recurring_journal_id', $journal->recurring_journal_id)
                    ->where('run_date', $journal->next_run_date)
                    ->exists();

                if (!$exists) {
                    RecurringJournalLog::create([
                        'recurring_journal_id' => $journal->recurring_journal_id,
                        'run_date' => $journal->next_run_date,
                        'status' => 'draft',
                    ]);
                    $count++;
                }

                // Calculate next run date
                $nextRun = Carbon::parse($journal->next_run_date);
                switch ($journal->frequency) {
                    case 'daily':
                        $nextRun->addDay();
                        break;
                    case 'weekly':
                        $nextRun->addWeek();
                        break;
                    case 'monthly':
                        $nextRun->addMonth();
                        break;
                    case 'yearly':
                        $nextRun->addYear();
                        break;
                }

                $journal->update([
                    'last_run_date' => $journal->next_run_date,
                    'next_run_date' => $nextRun,
                ]);

            } catch (\Exception $e) {
                Log::error("Failed to process recurring journal {$journal->recurring_journal_id}: " . $e->getMessage());
            }
        }

        $this->info("Processed {$count} recurring journals.");
    }
}
