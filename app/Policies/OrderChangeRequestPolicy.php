<?php

namespace App\Policies;

use App\Models\User;
use App\Models\OrderChangeRequest;

class OrderChangeRequestPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('view-order-change-requests');
    }

    public function view(User $user, OrderChangeRequest $model): bool
    {
        return $user->can('view-order-change-requests');
    }

    public function process(User $user, OrderChangeRequest $model): bool
    {
        return $user->can('process-order-change-requests');
    }

    public function reconcile(User $user, OrderChangeRequest $model): bool
    {
        return $user->can('process-order-change-requests');
    }
}
