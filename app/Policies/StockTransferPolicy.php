<?php

namespace App\Policies;

use App\Models\User;
use App\Models\StockTransfer;

class StockTransferPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('view-stock-transfers');
    }

    public function view(User $user, StockTransfer $model): bool
    {
        return $user->can('view-stock-transfers');
    }

    public function create(User $user): bool
    {
        return $user->can('create-stock-transfers');
    }

    public function update(User $user, StockTransfer $model): bool
    {
        return $user->can('edit-stock-transfers');
    }

    public function delete(User $user, StockTransfer $model): bool
    {
        return $user->can('delete-stock-transfers');
    }
}
