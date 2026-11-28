<?php

namespace Modules\TaskOps\Entities;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class TaskTemplateChecklistLine extends Model
{
    protected $table = 'task_ops_task_template_checklist_lines';

    protected $fillable = [
        'task_template_id',
        'label',
        'position',
    ];

    protected $casts = [
        'position' => 'integer',
    ];

    public function taskTemplate(): BelongsTo
    {
        return $this->belongsTo(TaskTemplate::class, 'task_template_id');
    }
}
