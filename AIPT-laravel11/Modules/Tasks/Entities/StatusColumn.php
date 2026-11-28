<?php

namespace Modules\Tasks\Entities;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class StatusColumn extends Model
{
    protected $table = 'tasks_status_columns';

    protected $fillable = ['workspace_id', 'key', 'label', 'color', 'category', 'position', 'wip_limit'];

    public function workspace(): BelongsTo
    {
        return $this->belongsTo(Workspace::class, 'workspace_id');
    }
}
