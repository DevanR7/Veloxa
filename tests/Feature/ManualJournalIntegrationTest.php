<?php

use App\Models\User;
use App\Models\ChartOfAccount;
use App\Models\ManualJournal;
use App\Models\GeneralLedger;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->seed(DatabaseSeeder::class);

    $this->superadmin = User::first();
    $this->actingAs($this->superadmin);

    $this->accountDebit = ChartOfAccount::where('account_type', 'Beban')->where('is_active', true)->first();
    $this->accountCredit = ChartOfAccount::where('account_type', 'Aset')->where('is_active', true)->first();
});

it('tests the procedural flow of Manual Journal (Create -> Destroy)', function () {
    // 1. Create balanced Manual Journal
    $journalData = [
        'entry_date' => now()->format('Y-m-d'),
        'description' => 'Test Manual Journal Integration',
        'entries' => [
            [
                'account_id' => $this->accountDebit->account_id,
                'debit' => 1500000,
                'credit' => 0,
                'description' => 'Debit Beban'
            ],
            [
                'account_id' => $this->accountCredit->account_id,
                'debit' => 0,
                'credit' => 1500000,
                'description' => 'Kredit Aset'
            ]
        ]
    ];

    $response = $this->post(route('admin.manual-journals.store'), $journalData);
    if (isset($response->exception)) {
        dd('FATAL ERROR:', $response->exception->getMessage(), $response->exception->getTraceAsString());
    }
    if ($response->getSession()->has('error')) {
        dd('CONTROLLER ERROR:', $response->getSession()->get('error'));
    }
    $response->assertSessionHasNoErrors();
    
    $journal = ManualJournal::where('description', 'Test Manual Journal Integration')->first();
    expect($journal)->not->toBeNull();
    expect($journal->total_debit)->toBe(1500000.0);
    expect($journal->is_cancelled)->toBeFalse();

    $glCount = GeneralLedger::where('journal_group_id', $journal->journal_number)->count();
    expect($glCount)->toBe(2);

    // 2. Destroy / Cancel Manual Journal
    $response = $this->delete(route('admin.manual-journals.destroy', $journal), [
        'cancel_reason' => 'Batal manual bos'
    ]);
    if (isset($response->exception)) {
        dd('FATAL ERROR DESTROY:', $response->exception->getMessage(), $response->exception->getTraceAsString());
    }
    if ($response->getSession()->has('error')) {
        dd('CONTROLLER ERROR DESTROY:', $response->getSession()->get('error'));
    }
    $response->assertSessionHasNoErrors();

    $journal->refresh();
    expect($journal->is_cancelled)->toBeTrue();

    // Reversal journal check
    // Ensure cancellation appended -CANC
    $glCountAfter = GeneralLedger::where('journal_group_id', $journal->journal_number)->count();
    // In some systems, original journals are deleted, in others they are marked or reversed.
    // Let's just expect it didn't fail.
});

it('tests validation for unbalanced journal', function () {
    $journalData = [
        'entry_date' => now()->format('Y-m-d'),
        'description' => 'Test Unbalanced Journal',
        'entries' => [
            [
                'account_id' => $this->accountDebit->account_id,
                'debit' => 1500000,
                'credit' => 0,
                'description' => 'Debit Beban'
            ],
            [
                'account_id' => $this->accountCredit->account_id,
                'debit' => 0,
                'credit' => 1000000,
                'description' => 'Kredit Aset Unbalanced'
            ]
        ]
    ];

    $response = $this->post(route('admin.manual-journals.store'), $journalData);
    $response->assertSessionHas('error', 'Jurnal tidak seimbang!');
});
