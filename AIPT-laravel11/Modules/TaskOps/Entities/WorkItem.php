<?php

namespace Modules\TaskOps\Entities;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class WorkItem extends Model
{
    use SoftDeletes;

    protected $table = 'task_ops_work_items';

    protected $fillable = [
        'reference',
        'title',
        'description',
        'status',
        'priority',
        'assignee_id',
        'created_by',
        'due_at',
        'started_at',
        'completed_at',
        'subject_type',
        'subject_id',
        'checklist_template_id',
        'task_template_id',
        'recurring_series_id',
        'expected_duration_minutes',
    ];

    protected $casts = [
        'due_at' => 'datetime',
        'started_at' => 'datetime',
        'completed_at' => 'datetime',
        'expected_duration_minutes' => 'integer',
    ];

    public function assignee(): BelongsTo
    {
        return $this->belongsTo(User::class, 'assignee_id');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function checklistTemplate(): BelongsTo
    {
        return $this->belongsTo(ChecklistTemplate::class, 'checklist_template_id');
    }

    public function taskTemplate(): BelongsTo
    {
        return $this->belongsTo(TaskTemplate::class, 'task_template_id');
    }

    public function recurringSeries(): BelongsTo
    {
        return $this->belongsTo(RecurringTaskSeries::class, 'recurring_series_id');
    }

    public function subject(): MorphTo
    {
        return $this->morphTo();
    }

    public function activities(): HasMany
    {
        return $this->hasMany(WorkItemActivity::class, 'work_item_id')->orderBy('created_at');
    }

    public function checklistItems(): HasMany
    {
        return $this->hasMany(WorkItemChecklistItem::class, 'work_item_id')->orderBy('position');
    }

    public function reviews(): HasMany
    {
        return $this->hasMany(WorkItemReview::class, 'work_item_id')->orderByDesc('created_at');
    }

    public function comments(): HasMany
    {
        return $this->hasMany(WorkItemComment::class, 'work_item_id')->orderBy('created_at');
    }

    public function timeEntries(): HasMany
    {
        return $this->hasMany(WorkItemTimeEntry::class, 'work_item_id');
    }

    public function workDomains(): HasMany
    {
        return $this->hasMany(WorkItemDomain::class, 'work_item_id')
            ->orderByRaw('CASE WHEN done_at IS NULL THEN 0 ELSE 1 END')
            ->orderBy('domain');
    }

    public function totalTimeSpentSeconds(): int
    {
        return (int) $this->timeEntries()->whereNotNull('ended_at')->sum('duration_seconds');
    }

    public function scopeForUser($query, int $userId)
    {
        return $query->where('assignee_id', $userId);
    }

    public function scopeOpen($query)
    {
        return $query->whereNotIn('status', ['done', 'cancelled']);
    }

    public function scopeOverdue($query)
    {
        return $query->whereNotNull('due_at')
            ->where('due_at', '<', now())
            ->whereNotIn('status', ['done', 'cancelled']);
    }

    public function scopeForDomain($query, ?string $domain)
    {
        if ($domain === null || $domain === '' || $domain === 'all') {
            return $query;
        }

        return $query->whereHas('workDomains', function ($q) use ($domain) {
            $q->where('domain', $domain);
        });
    }
}
