<?php

namespace App\Policies;

use App\Models\User;
use App\Models\EquityTransaction;

class EquityTransactionPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('view-equity-transactions');
    }

    public function view(User $user, EquityTransaction $model): bool
    {
        return $user->can('view-equity-transactions');
    }

    public function create(User $user): bool
    {
        return $user->can('create-equity-transactions');
    }

    public function update(User $user, EquityTransaction $model): bool
    {
        return $user->can('edit-equity-transactions');
    }

    public function delete(User $user, EquityTransaction $model): bool
    {
        return $user->can('delete-equity-transactions');
    }
}
