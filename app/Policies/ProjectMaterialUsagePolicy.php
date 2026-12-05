<?php

namespace App\Policies;

use App\Models\User;
use App\Models\ProjectMaterialUsage;

class ProjectMaterialUsagePolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('view-projects') || $user->hasRole(['admin', 'super-admin']);
    }

    public function view(User $user, ProjectMaterialUsage $usage): bool
    {
        return $user->can('view-projects') || $user->hasRole(['admin', 'super-admin']);
    }

    public function create(User $user): bool
    {
        return $user->can('create-projects') || $user->hasRole(['admin', 'super-admin']);
    }

    public function update(User $user, ProjectMaterialUsage $usage): bool
    {
        return ($user->can('edit-projects') || $user->hasRole(['admin', 'super-admin'])) && $usage->status !== 'cancelled';
    }

    public function delete(User $user, ProjectMaterialUsage $usage): bool
    {
        return ($user->can('delete-projects') || $user->hasRole(['admin', 'super-admin'])) && $usage->status !== 'cancelled';
    }

    public function post(User $user, ProjectMaterialUsage $usage): bool
    {
        return ($user->can('create-projects') || $user->can('edit-projects') || $user->hasRole(['admin', 'super-admin'])) && $usage->status === 'draft';
    }

    public function cancel(User $user, ProjectMaterialUsage $usage): bool
    {
        return ($user->can('delete-projects') || $user->hasRole(['admin', 'super-admin'])) && $usage->status !== 'cancelled';
    }
}
