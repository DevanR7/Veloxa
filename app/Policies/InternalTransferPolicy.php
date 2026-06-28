<?php

namespace App\Policies;

use App\Models\User;
use App\Models\InternalTransfer;

class InternalTransferPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('view-internal-transfers');
    }

    public function view(User $user, InternalTransfer $model): bool
    {
        return $user->can('view-internal-transfers');
    }

    public function create(User $user): bool
    {
        return $user->can('create-internal-transfers');
    }

    public function update(User $user, InternalTransfer $model): bool
    {
        return $user->can('edit-internal-transfers');
    }

    public function delete(User $user, InternalTransfer $model): bool
    {
        return $user->can('delete-internal-transfers');
    }
}
