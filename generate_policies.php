<?php
\ = [
    'ExpensePolicy' => 'expenses',
    'EquityTransactionPolicy' => 'equity-transactions',
    'LoanPolicy' => 'loans',
    'FixedAssetPolicy' => 'fixed-assets',
    'ManualJournalPolicy' => 'manual-journals',
    'BankReconciliationPolicy' => 'bank-reconciliations',
    'InternalTransferPolicy' => 'internal-transfers',
    'StockTransferPolicy' => 'stock-transfers',
    'ChartOfAccountPolicy' => 'chart-of-accounts',
    'BudgetPolicy' => 'budgets',
    'CostCenterPolicy' => 'cost-centers',
    'RecurringJournalPolicy' => 'recurring-journals'
];

foreach (\ as \ => \) {
    \ = str_replace('Policy', '', \);
    \ = \"<?php

namespace App\Policies;

use App\Models\User;
use App\Models\\\\\;

class \
{
    public function viewAny(User \\\): bool
    {
        return \\\->can('view-\');
    }

    public function view(User \\\, \ \\\): bool
    {
        return \\\->can('view-\');
    }

    public function create(User \\\): bool
    {
        return \\\->can('create-\');
    }

    public function update(User \\\, \ \\\): bool
    {
        return \\\->can('edit-\');
    }

    public function delete(User \\\, \ \\\): bool
    {
        return \\\->can('delete-\');
    }
}
\";
    file_put_contents(\"d:/0_Project/Veloxa/app/Policies/\.php\", \);
}
echo 'Policies generated successfully.';
