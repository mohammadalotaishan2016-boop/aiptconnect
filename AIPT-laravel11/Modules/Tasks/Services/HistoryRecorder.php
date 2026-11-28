<?php

namespace Modules\Tasks\Services;

use Modules\Tasks\Entities\Task;
use Modules\Tasks\Entities\TaskHistory;

class HistoryRecorder
{
    /** Fields whose changes are auto-recorded by diffTask(). */
    public const TRACKED_FIELDS = [
        'title', 'description', 'status_key', 'priority',
        'primary_assignee_id', 'story_points', 'estimate_minutes',
        'start_date', 'due_at', 'parent_task_id', 'archived_at', 'workspace_id',
    ];

    public function record(Task $task, string $action, array $extra = []): TaskHistory
    {
        return TaskHistory::create(array_merge([
            'task_id'    => $task->id,
            'actor_id'   => auth()->id(),
            'action'     => $action,
            'field'      => $extra['field'] ?? null,
            'old_value'  => $extra['old_value'] ?? null,
            'new_value'  => $extra['new_value'] ?? null,
            'meta'       => $extra['meta'] ?? null,
            'ip'         => request()?->ip(),
            'created_at' => now(),
        ], []));
    }

    /**
     * Compare a fresh and previously-stored snapshot, persisting one history row per changed field.
     * @param array<string,mixed> $original
     */
    public function diffTask(Task $task, array $original): int
    {
        $count = 0;
        foreach (self::TRACKED_FIELDS as $field) {
            $old = $original[$field] ?? null;
            $new = $task->getAttribute($field);
            if ($this->isEqual($old, $new)) {
                continue;
            }

            // Use richer action verbs for important fields so the timeline reads naturally.
            $action = match ($field) {
                'status_key'         => 'status_changed',
                'primary_assignee_id'=> $new ? 'assigned' : 'unassigned',
                default              => 'updated',
            };

            $this->record($task, $action, [
                'field'     => $field,
                'old_value' => $this->stringify($old),
                'new_value' => $this->stringify($new),
            ]);
            $count++;
        }
        return $count;
    }

    private function isEqual($a, $b): bool
    {
        if ($a instanceof \DateTimeInterface) {
            $a = $a->format('Y-m-d H:i:s');
        }
        if ($b instanceof \DateTimeInterface) {
            $b = $b->format('Y-m-d H:i:s');
        }
        return (string) $a === (string) $b;
    }

    private function stringify($v): ?string
    {
        if ($v === null) {
            return null;
        }
        if ($v instanceof \DateTimeInterface) {
            return $v->format('Y-m-d H:i:s');
        }
        if (is_bool($v)) {
            return $v ? '1' : '0';
        }
        if (is_array($v) || is_object($v)) {
            return json_encode($v);
        }
        return (string) $v;
    }
}
