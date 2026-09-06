<?php

namespace App\Policies;

use App\Models\User;
use App\Models\PresenceSession;

class PresenceSessionPolicy
{
    public function viewAny(User $user): bool { return $user->can('view-presence-sessions'); }
    public function view(User $user, PresenceSession $presenceSession): bool { return $user->can('view-presence-sessions'); }
    public function create(User $user): bool { return $user->can('create-presence-sessions'); }
    public function update(User $user, PresenceSession $presenceSession): bool { return $user->can('edit-presence-sessions'); }
    public function delete(User $user, PresenceSession $presenceSession): bool { return $user->can('delete-presence-sessions'); }
}
