<?php

namespace App\Policies;

use App\Models\User;
use App\Models\RecurringJournal;

class RecurringJournalPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('view-recurring-journals');
    }

    public function view(User $user, RecurringJournal $model): bool
    {
        return $user->can('view-recurring-journals');
    }

    public function create(User $user): bool
    {
        return $user->can('create-recurring-journals');
    }

    public function update(User $user, RecurringJournal $model): bool
    {
        return $user->can('edit-recurring-journals');
    }

    public function delete(User $user, RecurringJournal $model): bool
    {
        return $user->can('delete-recurring-journals');
    }
}
