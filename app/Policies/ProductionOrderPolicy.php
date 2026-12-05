<?php

namespace App\Policies;

use App\Models\User;
use App\Models\ProductionOrder;

class ProductionOrderPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('view-production-orders');
    }

    public function view(User $user, ProductionOrder $model): bool
    {
        return $user->can('view-production-orders');
    }

    public function create(User $user): bool
    {
        return $user->can('create-production-orders');
    }

    public function update(User $user, ProductionOrder $model): bool
    {
        return $user->can('edit-production-orders');
    }

    public function delete(User $user, ProductionOrder $model): bool
    {
        return $user->can('delete-production-orders');
    }

    public function submit(User $user, ProductionOrder $model): bool
    {
        return $user->can('submit-production-orders') || $user->can('update-status-production-orders') || $user->can('edit-production-orders');
    }

    public function approve(User $user, ProductionOrder $model): bool
    {
        return $user->can('approve-production-orders') || $user->can('update-status-production-orders');
    }

    public function reject(User $user, ProductionOrder $model): bool
    {
        return $user->can('reject-production-orders') || $user->can('update-status-production-orders');
    }

    public function post(User $user, ProductionOrder $model): bool
    {
        return $user->can('post-production-orders') || $user->can('update-status-production-orders');
    }

    public function void(User $user, ProductionOrder $model): bool
    {
        return $user->can('void-production-orders') || $user->can('update-status-production-orders') || $user->can('edit-production-orders');
    }
}
