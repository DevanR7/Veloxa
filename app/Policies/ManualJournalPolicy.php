<?php

namespace App\Policies;

use App\Models\User;
use App\Models\ManualJournal;

class ManualJournalPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('view-manual-journals');
    }

    public function view(User $user, ManualJournal $model): bool
    {
        return $user->can('view-manual-journals');
    }

    public function create(User $user): bool
    {
        return $user->can('create-manual-journals');
    }

    public function update(User $user, ManualJournal $model): bool
    {
        return $user->can('edit-manual-journals');
    }

    public function delete(User $user, ManualJournal $model): bool
    {
        return $user->can('delete-manual-journals');
    }
}
