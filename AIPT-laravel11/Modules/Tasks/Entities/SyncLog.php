<?php

namespace Modules\Tasks\Entities;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SyncLog extends Model
{
    public $timestamps = false;
    protected $table = 'tasks_sync_logs';

    protected $fillable = [
        'task_id', 'target_module', 'action', 'status',
        'payload', 'response', 'error', 'duration_ms', 'attempted_by', 'created_at',
    ];

    protected $casts = [
        'payload' => 'array',
        'response' => 'array',
        'created_at' => 'datetime',
    ];

    public function task(): BelongsTo
    {
        return $this->belongsTo(Task::class, 'task_id');
    }

    public function attempter(): BelongsTo
    {
        return $this->belongsTo(User::class, 'attempted_by');
    }
}
