<?php

namespace Modules\Tasks\Entities;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class TaskHistory extends Model
{
    public $timestamps = false;
    protected $table = 'tasks_task_history';

    protected $fillable = [
        'task_id', 'actor_id', 'action', 'field',
        'old_value', 'new_value', 'meta', 'ip', 'created_at',
    ];

    protected $casts = [
        'meta' => 'array',
        'created_at' => 'datetime',
    ];

    public function task(): BelongsTo
    {
        return $this->belongsTo(Task::class, 'task_id');
    }

    public function actor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'actor_id');
    }

    public function describe(): string
    {
        return match ($this->action) {
            'created'              => 'created the task',
            'updated'              => $this->field
                ? "changed {$this->field} from \"" . ($this->old_value ?? '—') . "\" to \"" . ($this->new_value ?? '—') . "\""
                : 'updated the task',
            'status_changed'       => 'moved to ' . ($this->new_value ?? '—'),
            'assigned'             => 'set primary assignee to ' . $this->resolveUserLabel($this->new_value),
            'unassigned'           => 'cleared primary assignee (was ' . $this->resolveUserLabel($this->old_value) . ')',
            'assignee_added'       => 'added assignee ' . $this->resolveUserLabel($this->new_value),
            'assignee_removed'     => 'removed assignee ' . $this->resolveUserLabel($this->old_value),
            'watcher_added'        => 'added watcher ' . $this->resolveUserLabel($this->new_value),
            'watcher_removed'      => 'removed watcher ' . $this->resolveUserLabel($this->old_value),
            'department_added'     => 'tagged department ' . $this->resolveDepartmentLabel($this->new_value),
            'department_removed'   => 'untagged department ' . $this->resolveDepartmentLabel($this->old_value),
            'tag_added'            => 'added tag #' . ($this->new_value ?? '—'),
            'tag_removed'          => 'removed tag #' . ($this->old_value ?? '—'),
            'commented'            => 'commented',
            'completed'            => 'completed the task',
            'reopened'             => 'reopened the task',
            'attachment_added'     => 'added an attachment',
            'time_logged'          => 'logged ' . ($this->new_value ?? '—') . ' min',
            'spawned'              => 'spawned record in ' . ($this->new_value ?? '—'),
            'linked'               => 'linked record from ' . ($this->new_value ?? '—'),
            'unlinked'             => 'removed link to ' . ($this->old_value ?? '—'),
            'dependency_added'     => 'added a dependency',
            'dependency_removed'   => 'removed a dependency',
            'department_approved'  => $this->describeDepartmentApproval(),
            'template_applied'     => 'applied template ' . ($this->new_value ?? '—'),
            'reordered'            => 'reordered card',
            'archived'             => 'archived the task',
            'unarchived'           => 'unarchived the task',
            'deleted'              => 'deleted the task',
            default                => $this->action,
        };
    }

    protected function describeDepartmentApproval(): string
    {
        $meta = is_array($this->meta) ? $this->meta : [];
        $note = trim((string) ($meta['note'] ?? ''));
        $base = array_key_exists('to_step_id', $meta) && $meta['to_step_id'] === null
            ? 'completed final department step'
            : 'approved and moved to next department';

        return $note !== '' ? $base . ' — "' . $note . '"' : $base;
    }

    protected function resolveUserLabel(?string $idStr): string
    {
        if ($idStr === null || $idStr === '') return 'someone';
        $id = (int) $idStr;
        $name = \DB::table('users')->where('id', $id)->value('name');
        return $name ? "{$name} (#{$id})" : "user #{$id}";
    }

    protected function resolveDepartmentLabel(?string $idStr): string
    {
        if ($idStr === null || $idStr === '') return '—';
        $id = (int) $idStr;
        if (! \Schema::hasTable('departments')) return "department #{$id}";
        foreach (['department_name', 'name', 'title', 'label'] as $col) {
            if (\Schema::hasColumn('departments', $col)) {
                $name = \DB::table('departments')->where('id', $id)->value($col);
                if ($name) return "{$name} (#{$id})";
            }
        }
        return "department #{$id}";
    }
}
