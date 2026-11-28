<?php

namespace Modules\CompanyTasks\Entities;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class TicketTemplateStep extends Model
{
    protected $table = 'ct_ticket_template_steps';

    protected $fillable = [
        'template_id',
        'title',
        'description',
        'position',
    ];

    public function template(): BelongsTo
    {
        return $this->belongsTo(TicketTemplate::class, 'template_id');
    }
}

