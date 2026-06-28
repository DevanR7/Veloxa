<?php

namespace App\Policies;

use App\Models\User;
use App\Models\CostCenter;

class CostCenterPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('view-cost-centers');
    }

    public function view(User $user, CostCenter $model): bool
    {
        return $user->can('view-cost-centers');
    }

    public function create(User $user): bool
    {
        return $user->can('create-cost-centers');
    }

    public function update(User $user, CostCenter $model): bool
    {
        return $user->can('edit-cost-centers');
    }

    public function delete(User $user, CostCenter $model): bool
    {
        return $user->can('delete-cost-centers');
    }
}
