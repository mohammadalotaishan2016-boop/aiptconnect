<?php

namespace Modules\TaskOps\Support;

use App\Models\User;

/**
 * Resolve assignee + direct manager (users.manger_id) for TaskOps awareness notifications.
 */
class TaskOpsNotificationRecipients
{
    /**
     * @return list<int>
     */
    public static function assigneeAndManagerIds(?int $assigneeId): array
    {
        if (! $assigneeId) {
            return [];
        }

        $assignee = User::query()->find($assigneeId);
        if (! $assignee) {
            return [];
        }

        $ids = [(int) $assignee->id];
        if ($assignee->manger_id) {
            $ids[] = (int) $assignee->manger_id;
        }

        return array_values(array_unique(array_filter($ids)));
    }

    /**
     * @param  list<int>  $userIds
     * @return list<int>
     */
    public static function excludingActor(array $userIds, ?int $actorId): array
    {
        if ($actorId === null) {
            return $userIds;
        }

        return array_values(array_filter($userIds, fn ($id) => (int) $id !== (int) $actorId));
    }
}
