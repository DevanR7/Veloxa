<?php
$policies = [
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

foreach ($policies as $policy => $permission) {
    $modelName = str_replace('Policy', '', $policy);
    $content = "<?php\n\nnamespace App\Policies;\n\nuse App\Models\User;\nuse App\Models\\{$modelName};\n\nclass {$policy}\n{\n    public function viewAny(User \$user): bool\n    {\n        return \$user->can('view-{$permission}');\n    }\n\n    public function view(User \$user, {$modelName} \$model): bool\n    {\n        return \$user->can('view-{$permission}');\n    }\n\n    public function create(User \$user): bool\n    {\n        return \$user->can('create-{$permission}');\n    }\n\n    public function update(User \$user, {$modelName} \$model): bool\n    {\n        return \$user->can('edit-{$permission}');\n    }\n\n    public function delete(User \$user, {$modelName} \$model): bool\n    {\n        return \$user->can('delete-{$permission}');\n    }\n}\n";
    file_put_contents("d:/0_Project/Veloxa/app/Policies/{$policy}.php", $content);
}
echo "Policies generated successfully.\n";
