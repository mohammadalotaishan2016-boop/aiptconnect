<?php

namespace Modules\TaskOps\Entities;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ChecklistTemplateLine extends Model
{
    protected $table = 'task_ops_checklist_template_lines';

    protected $fillable = ['template_id', 'label', 'position'];

    public function template(): BelongsTo
    {
        return $this->belongsTo(ChecklistTemplate::class, 'template_id');
    }
}
