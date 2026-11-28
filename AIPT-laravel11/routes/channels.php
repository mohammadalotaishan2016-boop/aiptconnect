<?php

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

Broadcast::channel('App.Models.User.{id}', function ($user, $id) {
    return (int) $user->id === (int) $id;
});

Broadcast::channel('task-ops', function ($user) {
    return $user !== null;
});

Broadcast::channel('companytasks.stream', function ($user) {
    return $user !== null;
});

Broadcast::channel('companytasks.user.{id}', function ($user, $id) {
    return (int) $user->id === (int) $id;
});

Broadcast::channel('companytasks.thread.{threadId}', function ($user, $threadId) {
    if ($user === null) return false;
    return \Illuminate\Support\Facades\DB::table('ct_chat_participants')
        ->where('thread_id', (int) $threadId)
        ->where('user_id', (int) $user->id)
        ->exists();
});

Broadcast::channel('taskops.thread.{threadId}', function ($user, $threadId) {
    if ($user === null) return false;

    // Admins can listen to all TaskOps threads
    $can = method_exists($user, 'canTransaction') ? $user->canTransaction('taskops-chat-admin') : $user->can('taskops-chat-admin');
    if ($can) {
        return true;
    }

    return \Modules\TaskOps\Entities\ChatParticipant::query()
        ->where('thread_id', (int) $threadId)
        ->where('user_id', (int) $user->id)
        ->exists();
});

/*
|--------------------------------------------------------------------------
| Tasks module channels (ClickUp/Jira-style)
|--------------------------------------------------------------------------
*/

Broadcast::channel('tasks.workspace.{workspaceId}', function ($user, $workspaceId) {
    if ($user === null) return false;

    if ((int) ($user->role_id ?? 0) === 1) {
        return true;
    }

    $ws = \Modules\Tasks\Entities\Workspace::find((int) $workspaceId);
    if (! $ws) return false;
    return $ws->isMember((int) $user->id);
});

Broadcast::channel('tasks.user.{userId}', function ($user, $userId) {
    return $user !== null && (int) $user->id === (int) $userId;
});

Broadcast::channel('tasks.thread.{threadId}', function ($user, $threadId) {
    if ($user === null) return false;
    return \Modules\Tasks\Entities\ChatThreadParticipant::query()
        ->where('thread_id', (int) $threadId)
        ->where('user_id', (int) $user->id)
        ->exists();
});
