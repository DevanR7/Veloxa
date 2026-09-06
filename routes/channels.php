<?php

use App\Models\ChatThread;
use App\Models\ClientUser;
use App\Models\User;
use Illuminate\Support\Facades\Broadcast;

/*
|--------------------------------------------------------------------------
| Broadcast Channels
|--------------------------------------------------------------------------
|
| Here you may register all of the event broadcasting channels that your
| application supports. The given channel authorization callbacks are
| used to check if an authenticated user can listen to the channel.
|
*/

Broadcast::channel('chat.thread.{threadId}', function ($user = null, int $threadId = 0) {
    // Resolve user from client guard or web guard if default user is null
    $resolvedUser = $user ?? auth('client')->user() ?? auth('web')->user();

    if (!$resolvedUser) {
        return false;
    }

    $thread = ChatThread::find($threadId);
    if (!$thread) {
        return false;
    }

    // Admin user on web guard
    if ($resolvedUser instanceof User) {
        return true;
    }

    // Client user on client guard
    if ($resolvedUser instanceof ClientUser) {
        return $resolvedUser->hasAccessTo($thread->client_id);
    }

    return false;
});

Broadcast::channel('chat.admin', function ($user = null) {
    $resolvedUser = $user ?? auth('web')->user();
    return $resolvedUser instanceof User;
});
