<?php

namespace App\Policies;

use App\Models\User;
use App\Models\BillOfMaterial;

class BillOfMaterialPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('view-boms');
    }

    public function view(User $user, BillOfMaterial $model): bool
    {
        return $user->can('view-boms');
    }

    public function create(User $user): bool
    {
        return $user->can('create-boms');
    }

    public function update(User $user, BillOfMaterial $model): bool
    {
        return $user->can('edit-boms');
    }

    public function delete(User $user, BillOfMaterial $model): bool
    {
        return $user->can('delete-boms');
    }

    public function approve(User $user, BillOfMaterial $model): bool
    {
        return $user->can('approve-boms');
    }

    public function reject(User $user, BillOfMaterial $model): bool
    {
        return $user->can('reject-boms');
    }
}
