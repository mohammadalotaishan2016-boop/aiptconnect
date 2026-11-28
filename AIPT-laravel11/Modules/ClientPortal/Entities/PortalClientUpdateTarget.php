<?php

namespace Modules\ClientPortal\Entities;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PortalClientUpdateTarget extends Model
{
    protected $fillable = [
        'portal_client_update_id',
        'portal_client_id',
    ];

    public function updateItem(): BelongsTo
    {
        return $this->belongsTo(PortalClientUpdate::class, 'portal_client_update_id');
    }

    public function client(): BelongsTo
    {
        return $this->belongsTo(PortalClient::class, 'portal_client_id');
    }
}
