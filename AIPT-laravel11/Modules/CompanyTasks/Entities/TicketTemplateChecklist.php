<?php

namespace Modules\CompanyTasks\Entities;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class TicketTemplateChecklist extends Model
{
    protected $table = 'ct_ticket_template_checklists';

    protected $fillable = [
        'template_id',
        'label',
        'position',
    ];

    public function template(): BelongsTo
    {
        return $this->belongsTo(TicketTemplate::class, 'template_id');
    }
}

