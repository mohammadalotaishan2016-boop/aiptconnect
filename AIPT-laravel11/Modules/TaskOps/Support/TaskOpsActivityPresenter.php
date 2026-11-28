<?php

namespace Modules\TaskOps\Support;

use Carbon\Carbon;
use Illuminate\Support\Collection;
use Modules\TaskOps\Entities\WorkItemActivity;

class TaskOpsActivityPresenter
{
    public static function icon(string $action): string
    {
        return match ($action) {
            'created' => 'fa-plus-circle',
            'updated' => 'fa-pen',
            'status_changed' => 'fa-right-left',
            'assigned' => 'fa-user-tag',
            'comment' => 'fa-comments',
            'review' => 'fa-star',
            default => 'fa-info-circle',
        };
    }

    public static function accentClass(string $action): string
    {
        return match ($action) {
            'created' => 'taskops-act-created',
            'updated' => 'taskops-act-updated',
            'status_changed' => 'taskops-act-status',
            'assigned' => 'taskops-act-assigned',
            'comment' => 'taskops-act-comment',
            'review' => 'taskops-act-review',
            default => 'taskops-act-default',
        };
    }

    public static function actionTitle(string $action): string
    {
        return match ($action) {
            'created' => 'Created',
            'updated' => 'Details updated',
            'status_changed' => 'Status',
            'assigned' => 'Assignment',
            'comment' => 'Discussion',
            'review' => 'Review',
            default => ucfirst(str_replace('_', ' ', $action)),
        };
    }

    /**
     * @param  Collection<int, string>|null  $assigneeNames  keyed by user id
     * @return array<int, array{label: string, text: string}>
     */
    public static function detailLines(WorkItemActivity $act, ?Collection $assigneeNames = null): array
    {
        $assigneeNames = $assigneeNames ?? collect();
        $old = $act->old_values ?? [];
        $new = $act->new_values ?? [];

        if ($act->action === 'status_changed' && isset($old['status'], $new['status'])) {
            return [[
                'label' => 'Status',
                'text' => self::humanizeStatus((string) $old['status']).' → '.self::humanizeStatus((string) $new['status']),
            ]];
        }

        if ($act->action === 'assigned') {
            $from = self::formatAssignee($old['assignee_id'] ?? null, $assigneeNames);
            $to = self::formatAssignee($new['assignee_id'] ?? null, $assigneeNames);

            return [[
                'label' => 'Assignee',
                'text' => $from.' → '.$to,
            ]];
        }

        if ($act->action === 'review' && is_array($new) && array_key_exists('score', $new)) {
            return [[
                'label' => 'Score',
                'text' => (string) ($new['score'] ?? '—'),
            ]];
        }

        if ($act->action === 'comment') {
            return [];
        }

        $lines = [];
        $keys = array_unique(array_merge(array_keys($old), array_keys($new)));
        sort($keys);

        foreach ($keys as $key) {
            if (in_array($key, ['old_values', 'new_values'], true)) {
                continue;
            }
            $o = $old[$key] ?? null;
            $n = $new[$key] ?? null;
            if ($o === null && $n === null) {
                continue;
            }
            $label = self::fieldLabel($key);
            if ($o !== null && $n !== null && $o !== $n) {
                $lines[] = [
                    'label' => $label,
                    'text' => self::formatFieldValue($key, $o, $assigneeNames).' → '.self::formatFieldValue($key, $n, $assigneeNames),
                ];
            } elseif ($n !== null && ($o === null || $o === $n)) {
                $lines[] = [
                    'label' => $label,
                    'text' => self::formatFieldValue($key, $n, $assigneeNames),
                ];
            }
        }

        return $lines;
    }

    public static function humanizeStatus(string $status): string
    {
        return str_replace('_', ' ', $status);
    }

    protected static function fieldLabel(string $key): string
    {
        return match ($key) {
            'title' => 'Title',
            'description' => 'Description',
            'priority' => 'Priority',
            'assignee_id' => 'Assignee',
            'due_at' => 'Due',
            'work_domain', 'work_domains' => 'Work domains',
            'expected_duration_minutes' => 'Expected time',
            'subject_type' => 'Subject type',
            'subject_id' => 'Subject ID',
            'reference' => 'Reference',
            'status' => 'Status',
            default => ucfirst(str_replace('_', ' ', $key)),
        };
    }

    /**
     * @param  mixed  $value
     */
    protected static function formatFieldValue(string $key, $value, Collection $assigneeNames): string
    {
        if ($value === null || $value === '') {
            return '—';
        }

        if ($key === 'assignee_id') {
            return self::formatAssignee(is_numeric($value) ? (int) $value : null, $assigneeNames);
        }

        if ($key === 'work_domains' && is_array($value)) {
            return self::formatDomainList($value);
        }

        if (($key === 'due_at' || str_ends_with($key, '_at')) && (is_string($value) || $value instanceof \DateTimeInterface)) {
            try {
                return Carbon::parse($value)->format('Y-m-d H:i');
            } catch (\Throwable) {
                return (string) $value;
            }
        }

        if ($key === 'description' && is_string($value)) {
            $t = trim($value);

            return strlen($t) > 220 ? substr($t, 0, 217).'…' : $t;
        }

        if ($key === 'expected_duration_minutes' && is_numeric($value)) {
            return (int) $value.' min';
        }

        if (is_array($value)) {
            return json_encode($value, JSON_UNESCAPED_UNICODE) ?: '—';
        }

        return is_scalar($value) ? (string) $value : '—';
    }

    /**
     * @param  array<int, string>  $keys
     */
    protected static function formatDomainList(array $keys): string
    {
        $labels = config('taskops.work_domains', []);
        $parts = [];
        foreach ($keys as $k) {
            if (! is_string($k)) {
                continue;
            }
            $parts[] = $labels[$k] ?? $k;
        }

        return $parts === [] ? '—' : implode(', ', $parts);
    }

    protected static function formatAssignee(?int $id, Collection $assigneeNames): string
    {
        if ($id === null || $id === 0) {
            return 'Unassigned';
        }

        return $assigneeNames->get($id) ?? 'User #'.$id;
    }
}
