<?php

namespace Modules\TradeMarks\Entities;

use Illuminate\Database\Eloquent\Model;

class TrademarkEmailActionRule extends Model
{
    protected $table = 'trademark_email_action_rules';

    protected $fillable = [
        'keyword',
        'match_type',
        'methode_id',
        'procedure_id',
        'priority',
        'is_active',
        'notes',
        'created_by',
    ];

    protected $casts = [
        'is_active' => 'boolean',
        'priority' => 'integer',
        'methode_id' => 'integer',
        'procedure_id' => 'integer',
    ];
}
