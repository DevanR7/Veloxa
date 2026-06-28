<?php

namespace App\Policies;

use App\Models\User;
use App\Models\ChartOfAccount;

class ChartOfAccountPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('view-chart-of-accounts');
    }

    public function view(User $user, ChartOfAccount $model): bool
    {
        return $user->can('view-chart-of-accounts');
    }

    public function create(User $user): bool
    {
        return $user->can('create-chart-of-accounts');
    }

    public function update(User $user, ChartOfAccount $model): bool
    {
        return $user->can('edit-chart-of-accounts');
    }

    public function delete(User $user, ChartOfAccount $model): bool
    {
        return $user->can('delete-chart-of-accounts');
    }
}
