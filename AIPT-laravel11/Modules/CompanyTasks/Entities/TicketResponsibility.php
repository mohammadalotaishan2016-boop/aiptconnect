<?php

namespace Modules\CompanyTasks\Entities;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class TicketResponsibility extends Model
{
    protected $table = 'ct_ticket_responsibilities';

    protected $fillable = [
        'ticket_id',
        'user_id',
        'role',
        'responsibility_text',
    ];

    public function ticket(): BelongsTo
    {
        return $this->belongsTo(Ticket::class, 'ticket_id');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }
}

