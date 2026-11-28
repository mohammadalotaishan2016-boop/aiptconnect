<?php

namespace Modules\TradeMarks\Entities;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class TrademarkTicketFile extends Model
{
    use SoftDeletes;

    protected $table = 'trademark_ticket_files';

    protected $fillable = [
        'trademark_id',
        'original_name',
        'stored_path',
        'mime_type',
        'size_bytes',
        'uploaded_by',
        'visibility',
        'allowed_user_ids',
        'allowed_role_ids',
    ];

    protected $casts = [
        'size_bytes' => 'integer',
        'uploaded_by' => 'integer',
        'trademark_id' => 'integer',
        'allowed_user_ids' => 'array',
        'allowed_role_ids' => 'array',
    ];
}

