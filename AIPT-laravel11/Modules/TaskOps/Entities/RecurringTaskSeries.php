<?php

namespace Modules\TaskOps\Entities;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class RecurringTaskSeries extends Model
{
    protected $table = 'task_ops_recurring_series';

    protected $fillable = [
        'task_template_id',
        'is_active',
        'frequency',
        'run_at_time',
        'day_of_week',
        'day_of_month',
        'default_assignee_id',
        'configured_by',
        'next_run_at',
        'last_run_at',
    ];

    protected $casts = [
        'is_active' => 'boolean',
        'day_of_week' => 'integer',
        'day_of_month' => 'integer',
        'next_run_at' => 'datetime',
        'last_run_at' => 'datetime',
    ];

    public function taskTemplate(): BelongsTo
    {
        return $this->belongsTo(TaskTemplate::class, 'task_template_id');
    }

    public function defaultAssignee(): BelongsTo
    {
        return $this->belongsTo(User::class, 'default_assignee_id');
    }

    public function configuredByUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'configured_by');
    }

    public function workItems(): HasMany
    {
        return $this->hasMany(WorkItem::class, 'recurring_series_id');
    }
}
