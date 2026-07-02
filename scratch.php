<?php
$account1 = \App\Models\ChartOfAccount::where('account_type', 'Beban')->first();
$account2 = \App\Models\ChartOfAccount::where('account_type', 'Aset')->first();

$rj = \App\Models\RecurringJournal::create([
    'branch_id' => 1,
    'name' => 'Biaya Sewa Kantor Bulanan',
    'frequency' => 'monthly',
    'start_date' => now()->subDay()->format('Y-m-d'),
    'next_run_date' => now()->subDay()->format('Y-m-d'),
    'end_date' => now()->addYear()->format('Y-m-d'),
    'status' => 'active',
    'created_by' => 1
]);

\App\Models\RecurringJournalItem::create(['recurring_journal_id' => $rj->recurring_journal_id, 'chart_of_account_id' => $account1->account_id, 'debit' => 5000000, 'credit' => 0, 'description' => 'Beban Sewa']);
\App\Models\RecurringJournalItem::create(['recurring_journal_id' => $rj->recurring_journal_id, 'chart_of_account_id' => $account2->account_id, 'debit' => 0, 'credit' => 5000000, 'description' => 'Bayar Sewa']);

echo 'Created recurring journal: ' . $rj->name . ' with next run date: ' . $rj->next_run_date;
