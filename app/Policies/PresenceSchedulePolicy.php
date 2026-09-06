<?php

namespace App\Policies;

use App\Models\User;
use App\Models\PresenceSchedule;

class PresenceSchedulePolicy
{
    public function viewAny(User $user): bool { return $user->can('view-presence-schedules'); }
    public function view(User $user, PresenceSchedule $presenceSchedule): bool { return $user->can('view-presence-schedules'); }
    public function create(User $user): bool { return $user->can('create-presence-schedules'); }
    public function update(User $user, PresenceSchedule $presenceSchedule): bool { return $user->can('edit-presence-schedules'); }
    public function delete(User $user, PresenceSchedule $presenceSchedule): bool { return $user->can('delete-presence-schedules'); }
}
