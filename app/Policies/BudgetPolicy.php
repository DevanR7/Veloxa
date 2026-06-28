<?php

namespace App\Policies;

use App\Models\User;
use App\Models\Budget;

class BudgetPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('view-budgets');
    }

    public function view(User $user, Budget $model): bool
    {
        return $user->can('view-budgets');
    }

    public function create(User $user): bool
    {
        return $user->can('create-budgets');
    }

    public function update(User $user, Budget $model): bool
    {
        return $user->can('edit-budgets');
    }

    public function delete(User $user, Budget $model): bool
    {
        return $user->can('delete-budgets');
    }
}
