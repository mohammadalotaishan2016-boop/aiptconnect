<?php

namespace Modules\CompanyTasks\Entities;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class RecurringInstance extends Model
{
    protected $table = 'ct_recurring_instances';

    protected $fillable = [
        'recurring_rule_id',
        'ticket_id',
        'run_at',
    ];

    protected $casts = [
        'run_at' => 'datetime',
    ];

    public function rule(): BelongsTo
    {
        return $this->belongsTo(RecurringRule::class, 'recurring_rule_id');
    }

    public function ticket(): BelongsTo
    {
        return $this->belongsTo(Ticket::class, 'ticket_id');
    }
}

