<?php

namespace Modules\CompanyTasks\Entities;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class BoardColumn extends Model
{
    protected $table = 'ct_board_columns';

    protected $fillable = [
        'board_id',
        'name',
        'position',
        'wip_limit',
    ];

    protected $casts = [
        'position' => 'integer',
        'wip_limit' => 'integer',
    ];

    public function board(): BelongsTo
    {
        return $this->belongsTo(Board::class, 'board_id');
    }

    public function tickets(): HasMany
    {
        return $this->hasMany(Ticket::class, 'column_id');
    }
}

