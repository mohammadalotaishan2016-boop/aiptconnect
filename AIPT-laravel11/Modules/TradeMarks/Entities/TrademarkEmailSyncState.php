<?php

namespace Modules\TradeMarks\Entities;

use Illuminate\Database\Eloquent\Model;

class TrademarkEmailSyncState extends Model
{
    protected $table = 'trademark_email_sync_state';

    protected $fillable = [
        'mailbox',
        'delta_link',
        'last_synced_at',
        'last_sync_count',
        'last_error',
    ];

    protected $casts = [
        'last_synced_at' => 'datetime',
        'last_sync_count' => 'integer',
    ];
}
