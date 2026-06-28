<?php

namespace App\Policies;

use App\Models\User;
use App\Models\Loan;

class LoanPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('view-loans');
    }

    public function view(User $user, Loan $model): bool
    {
        return $user->can('view-loans');
    }

    public function create(User $user): bool
    {
        return $user->can('create-loans');
    }

    public function update(User $user, Loan $model): bool
    {
        return $user->can('edit-loans');
    }

    public function delete(User $user, Loan $model): bool
    {
        return $user->can('delete-loans');
    }
}
