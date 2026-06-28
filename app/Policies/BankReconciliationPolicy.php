<?php

namespace App\Policies;

use App\Models\User;
use App\Models\BankReconciliation;

class BankReconciliationPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('view-bank-reconciliations');
    }

    public function view(User $user, BankReconciliation $model): bool
    {
        return $user->can('view-bank-reconciliations');
    }

    public function create(User $user): bool
    {
        return $user->can('create-bank-reconciliations');
    }

    public function update(User $user, BankReconciliation $model): bool
    {
        return $user->can('edit-bank-reconciliations');
    }

    public function delete(User $user, BankReconciliation $model): bool
    {
        return $user->can('delete-bank-reconciliations');
    }
}
