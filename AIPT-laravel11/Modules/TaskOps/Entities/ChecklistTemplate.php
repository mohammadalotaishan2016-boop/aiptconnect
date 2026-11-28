<?php

namespace Modules\TaskOps\Entities;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ChecklistTemplate extends Model
{
    protected $table = 'task_ops_checklist_templates';

    protected $fillable = ['name', 'slug'];

    public function lines(): HasMany
    {
        return $this->hasMany(ChecklistTemplateLine::class, 'template_id')->orderBy('position');
    }
}
