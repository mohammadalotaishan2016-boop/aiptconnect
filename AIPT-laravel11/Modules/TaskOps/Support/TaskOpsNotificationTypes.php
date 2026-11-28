<?php

namespace Modules\TaskOps\Support;

use Modules\TaskOps\Notifications\RecurringTaskSpawnFailedNotification;
use Modules\TaskOps\Notifications\NewChatMessageNotification;
use Modules\TaskOps\Notifications\WeeklyResponsibilityEvaluationReminderNotification;
use Modules\TaskOps\Notifications\WorkItemActivityNotification;
use Modules\TaskOps\Notifications\WorkItemAssignedNotification;
use Modules\TaskOps\Notifications\WorkItemStatusNotification;

/**
 * Database notification class names used for TaskOps in-app alerts.
 */
final class TaskOpsNotificationTypes
{
    /**
     * @return array<int, class-string>
     */
    public static function databaseTypes(): array
    {
        return [
            WorkItemAssignedNotification::class,
            WorkItemStatusNotification::class,
            WorkItemActivityNotification::class,
            RecurringTaskSpawnFailedNotification::class,
            WeeklyResponsibilityEvaluationReminderNotification::class,
            NewChatMessageNotification::class,
        ];
    }
}
