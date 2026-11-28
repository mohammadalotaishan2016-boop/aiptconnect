<?php

namespace Modules\Tasks\Entities;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class TaskTemplate extends Model
{
    protected $table = 'tasks_task_templates';

    protected $fillable = [
        'workspace_id', 'name', 'slug', 'definition', 'sort_order', 'is_active',
    ];

    protected $casts = [
        'definition' => 'array',
        'is_active' => 'boolean',
    ];

    public function workspace(): BelongsTo
    {
        return $this->belongsTo(Workspace::class, 'workspace_id');
    }

    /**
     * Global templates (workspace_id null) plus templates owned by the given workspace.
     *
     * @return Builder<TaskTemplate>
     */
    public function scopeForWorkspace(Builder $query, Workspace $workspace): Builder
    {
        return $query->where(function (Builder $q) use ($workspace) {
            $q->whereNull('workspace_id')
                ->orWhere('workspace_id', $workspace->id);
        });
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }

    /** @return list<array{title: string, items: list<array{label: string}>}> */
    public function checklistGroups(): array
    {
        $raw = $this->definition['checklists'] ?? [];
        if (! is_array($raw)) {
            return [];
        }
        $out = [];
        foreach ($raw as $group) {
            if (! is_array($group)) {
                continue;
            }
            $title = isset($group['title']) ? trim((string) $group['title']) : '';
            if ($title === '') {
                continue;
            }
            $items = [];
            foreach ((array) ($group['items'] ?? []) as $row) {
                if (is_string($row)) {
                    $label = trim($row);
                } elseif (is_array($row) && isset($row['label'])) {
                    $label = trim((string) $row['label']);
                } else {
                    continue;
                }
                if ($label !== '') {
                    $items[] = ['label' => $label];
                }
            }
            $out[] = ['title' => $title, 'items' => $items];
        }

        return $out;
    }

    public function defaultTitle(): ?string
    {
        $t = $this->definition['default_title'] ?? null;

        return is_string($t) && trim($t) !== '' ? trim($t) : null;
    }

    public function defaultDescription(): ?string
    {
        $t = $this->definition['default_description'] ?? null;

        return is_string($t) && trim($t) !== '' ? trim($t) : null;
    }

    public function defaultPriority(): ?string
    {
        $p = $this->definition['default_priority'] ?? null;

        return is_string($p) && in_array($p, ['low', 'normal', 'high', 'urgent', 'critical'], true) ? $p : null;
    }

    public function requireAssignee(): bool
    {
        return (bool) ($this->definition['require_assignee'] ?? false);
    }

    public function dueRelativeMinutes(): ?int
    {
        $n = $this->definition['due_relative_minutes'] ?? null;
        if ($n === null || $n === '') {
            return null;
        }
        $v = (int) $n;

        return $v > 0 ? $v : null;
    }

    public function estimateMinutesDefault(): ?int
    {
        $n = $this->definition['estimate_minutes'] ?? null;
        if ($n === null || $n === '') {
            return null;
        }
        $v = (int) $n;

        return $v > 0 ? $v : null;
    }

    /** Flatten checklist item labels for admin form (all groups, in order). */
    public function checklistLinesForForm(): array
    {
        $groups = $this->checklistGroups();
        if ($groups === []) {
            return [''];
        }
        $lines = [];
        foreach ($groups as $g) {
            foreach ($g['items'] as $it) {
                $lines[] = $it['label'];
            }
        }

        return $lines !== [] ? $lines : [''];
    }

    public function checklistSectionTitleForForm(): string
    {
        $groups = $this->checklistGroups();

        return $groups[0]['title'] ?? 'Checklist';
    }

    public function checklistStepCount(): int
    {
        return collect($this->checklistGroups())->sum(fn ($g) => count($g['items']));
    }
}
