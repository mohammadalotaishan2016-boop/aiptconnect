<?php

namespace Modules\Tasks\Entities;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;

class TaskLink extends Model
{
    protected $table = 'tasks_task_links';

    protected $fillable = [
        'task_id', 'target_module', 'target_type', 'target_id',
        'target_label', 'was_spawned', 'spawn_meta', 'created_by',
    ];

    protected $casts = [
        'was_spawned' => 'boolean',
        'spawn_meta' => 'array',
    ];

    public function task(): BelongsTo
    {
        return $this->belongsTo(Task::class, 'task_id');
    }

    public function target(): MorphTo
    {
        return $this->morphTo();
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}
