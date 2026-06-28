<?php

namespace App\Policies;

use App\Models\User;
use App\Models\Expense;

class ExpensePolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('view-expenses');
    }

    public function view(User $user, Expense $model): bool
    {
        return $user->can('view-expenses');
    }

    public function create(User $user): bool
    {
        return $user->can('create-expenses');
    }

    public function update(User $user, Expense $model): bool
    {
        return $user->can('edit-expenses');
    }

    public function delete(User $user, Expense $model): bool
    {
        return $user->can('delete-expenses');
    }
}
