<?php

namespace Modules\Tasks\Entities;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SavedView extends Model
{
    protected $table = 'tasks_saved_views';

    protected $fillable = [
        'workspace_id', 'user_id', 'name', 'view_type',
        'filters', 'sort', 'group_by', 'is_shared', 'is_default',
    ];

    protected $casts = [
        'filters' => 'array',
        'sort' => 'array',
        'is_shared' => 'boolean',
        'is_default' => 'boolean',
    ];

    public function workspace(): BelongsTo
    {
        return $this->belongsTo(Workspace::class, 'workspace_id');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }
}
