<?php

namespace Modules\CompanyTasks\Entities;

use App\Models\Department;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class RecurringRule extends Model
{
    use SoftDeletes;

    protected $table = 'ct_recurring_rules';

    protected $fillable = [
        'template_id',
        'title',
        'description',
        'schedule_type',
        'timezone',
        'cron',
        'every_n_days',
        'days_of_week',
        'day_of_month',
        'department_id',
        'team_id',
        'default_assignee_id',
        'start_at',
        'end_at',
        'last_generated_at',
    ];

    protected $casts = [
        'days_of_week' => 'array',
        'every_n_days' => 'integer',
        'day_of_month' => 'integer',
        'start_at' => 'datetime',
        'end_at' => 'datetime',
        'last_generated_at' => 'datetime',
    ];

    public function template(): BelongsTo
    {
        return $this->belongsTo(TicketTemplate::class, 'template_id');
    }

    public function department(): BelongsTo
    {
        return $this->belongsTo(Department::class, 'department_id');
    }

    public function team(): BelongsTo
    {
        return $this->belongsTo(Team::class, 'team_id');
    }

    public function defaultAssignee(): BelongsTo
    {
        return $this->belongsTo(User::class, 'default_assignee_id');
    }

    public function instances(): HasMany
    {
        return $this->hasMany(RecurringInstance::class, 'recurring_rule_id')->orderByDesc('run_at');
    }
}

