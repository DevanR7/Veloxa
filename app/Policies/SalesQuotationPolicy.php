<?php

namespace App\Policies;

use App\Models\User;
use App\Models\SalesQuotation;

class SalesQuotationPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('view-sales-orders');
    }

    public function view(User $user, SalesQuotation $model): bool
    {
        return $user->can('view-sales-orders');
    }

    public function create(User $user): bool
    {
        return $user->can('create-sales-orders');
    }

    public function update(User $user, SalesQuotation $model): bool
    {
        return $user->can('edit-sales-orders');
    }

    public function delete(User $user, SalesQuotation $model): bool
    {
        return $user->can('delete-sales-orders');
    }

    public function approve(User $user, SalesQuotation $model): bool
    {
        return $user->can('approve-sales-orders');
    }

    public function reject(User $user, SalesQuotation $model): bool
    {
        return $user->can('reject-sales-orders') || $user->can('approve-sales-orders');
    }

    public function reorganize(User $user): bool
    {
        return $user->can('edit-sales-orders') || $user->can('create-sales-orders');
    }
}
