<?php

namespace App\Policies;

use App\Models\User;

class MyPresencePolicy
{
    public function viewAny(User $user): bool { return $user->can('view-my-presences'); }
    public function create(User $user): bool { return $user->can('create-my-presences'); }
}
