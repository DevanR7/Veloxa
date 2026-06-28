<?php

namespace App\Policies;

use App\Models\User;
use App\Models\FixedAsset;

class FixedAssetPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('view-fixed-assets');
    }

    public function view(User $user, FixedAsset $model): bool
    {
        return $user->can('view-fixed-assets');
    }

    public function create(User $user): bool
    {
        return $user->can('create-fixed-assets');
    }

    public function update(User $user, FixedAsset $model): bool
    {
        return $user->can('edit-fixed-assets');
    }

    public function delete(User $user, FixedAsset $model): bool
    {
        return $user->can('delete-fixed-assets');
    }
}
