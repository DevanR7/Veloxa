<?php

namespace App\Policies;

use App\Models\User;
use App\Models\Lead;

class LeadPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('view-leads');
    }

    public function view(User $user, Lead $lead): bool
    {
        return $user->can('view-leads');
    }

    public function create(User $user): bool
    {
        return $user->can('create-leads');
    }

    public function update(User $user, Lead $lead): bool
    {
        return $user->can('edit-leads');
    }

    public function delete(User $user, Lead $lead): bool
    {
        return $user->can('delete-leads');
    }

    public function updateStage(User $user, Lead $lead): bool
    {
        return $user->can('update-stage-leads');
    }

    public function convert(User $user, Lead $lead): bool
    {
        return $user->can('convert-leads');
    }
}
