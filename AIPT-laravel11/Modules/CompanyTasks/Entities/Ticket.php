<?php

namespace Modules\CompanyTasks\Entities;

use App\Models\Department;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;

class Ticket extends Model
{
    use SoftDeletes;

    protected $table = 'ct_tickets';

    protected $fillable = [
        'parent_id',
        'template_id',
        'department_id',
        'team_id',
        'created_by',
        'current_assignee_id',
        'title',
        'description',
        'priority',
        'status',
        'due_at',
        'board_id',
        'column_id',
        'is_recurring',
        'recurring_rule_id',
    ];

    protected $casts = [
        'due_at' => 'datetime',
        'is_recurring' => 'boolean',
    ];

    public function parent(): BelongsTo
    {
        return $this->belongsTo(self::class, 'parent_id');
    }

    public function subtickets(): HasMany
    {
        return $this->hasMany(self::class, 'parent_id')->orderBy('created_at');
    }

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

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function assignee(): BelongsTo
    {
        return $this->belongsTo(User::class, 'current_assignee_id');
    }

    public function board(): BelongsTo
    {
        return $this->belongsTo(Board::class, 'board_id');
    }

    public function column(): BelongsTo
    {
        return $this->belongsTo(BoardColumn::class, 'column_id');
    }

    public function recurringRule(): BelongsTo
    {
        return $this->belongsTo(RecurringRule::class, 'recurring_rule_id');
    }

    public function assignments(): HasMany
    {
        return $this->hasMany(TicketAssignment::class, 'ticket_id')->orderByDesc('created_at');
    }

    public function responsibilities(): HasMany
    {
        return $this->hasMany(TicketResponsibility::class, 'ticket_id')->orderBy('created_at');
    }

    public function columnMoves(): HasMany
    {
        return $this->hasMany(TicketColumnState::class, 'ticket_id')->orderByDesc('created_at');
    }

    public function logs(): HasMany
    {
        return $this->hasMany(TicketLog::class, 'ticket_id')->orderByDesc('created_at');
    }

    public function reviews(): HasMany
    {
        return $this->hasMany(TicketReview::class, 'ticket_id')->orderByDesc('created_at');
    }

    public function chatThread(): HasOne
    {
        return $this->hasOne(ChatThread::class, 'ticket_id')->where('type', 'ticket');
    }
}

