<?php

namespace App\Policies;

use App\Models\User;
use App\Models\PresenceLog;

class PresenceLogPolicy
{
    public function viewAny(User $user): bool { return $user->can('view-presence-logs'); }
    public function view(User $user, PresenceLog $presenceLog): bool { return $user->can('view-presence-logs'); }
    public function create(User $user): bool { return $user->can('create-presence-logs'); }
    public function update(User $user, PresenceLog $presenceLog): bool { return $user->can('edit-presence-logs'); }
    public function delete(User $user, PresenceLog $presenceLog): bool { return $user->can('delete-presence-logs'); }
}
